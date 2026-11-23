<?php
require_role('admin');

$error = '';
$isDashboardRequest = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'dashboard.php';
if ($isDashboardRequest && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = input_string($_POST, 'action') ?? '';
    try {
        if ($action === 'update_booking_status') {
            $bookingId = filter_var(input_string($_POST, 'booking_id') ?? '', FILTER_VALIDATE_INT);
            $status = input_string($_POST, 'status') ?? '';
            $allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
            if ($bookingId === false || $bookingId < 1 || !in_array($status, $allowedStatuses, true)) {
                $error = 'Choose a valid booking status.';
            } else {
                $currentQuery = db()->prepare('SELECT status FROM bookings WHERE booking_id = :id');
                $currentQuery->execute(['id' => $bookingId]);
                $currentStatus = $currentQuery->fetchColumn();
                if ($currentStatus === false) {
                    $error = 'The booking no longer exists.';
                } elseif ($currentStatus === $status) {
                    set_flash('Booking status is unchanged.');
                    redirect(app_base_path() . 'admin/dashboard.php');
                } else {
                    $stmt = db()->prepare('UPDATE bookings SET status = :status WHERE booking_id = :id');
                    $stmt->execute(['status' => $status, 'id' => $bookingId]);
                    if ($stmt->rowCount() !== 1) {
                        $error = 'The booking status changed before it could be saved. Refresh and try again.';
                    } else {
                        set_flash('Booking status updated.');
                        redirect(app_base_path() . 'admin/dashboard.php');
                    }
                }
            }
        } elseif ($action === 'update_booking') {
            $bookingId = filter_var(input_string($_POST, 'booking_id') ?? '', FILTER_VALIDATE_INT);
            $status = input_string($_POST, 'status') ?? '';
            $timeInput = trim(input_string($_POST, 'booking_time') ?? '');
            $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $timeInput);
            $allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
            if (
                $bookingId === false || $bookingId < 1 || !in_array($status, $allowedStatuses, true) ||
                !$time || $time->format('Y-m-d\TH:i') !== $timeInput
            ) {
                $error = 'Choose a valid booking status and appointment time.';
            } else {
                $currentQuery = db()->prepare('SELECT booking_time FROM bookings WHERE booking_id = :id');
                $currentQuery->execute(['id' => $bookingId]);
                $currentTime = $currentQuery->fetchColumn();
                if ($currentTime === false) {
                    $error = 'The booking no longer exists.';
                } else {
                    $currentTimeInput = (new DateTimeImmutable((string) $currentTime))->format('Y-m-d\TH:i');
                    if ($timeInput !== $currentTimeInput && $time <= new DateTimeImmutable()) {
                        $error = 'A changed appointment time must be in the future.';
                    } else {
                        $bookingTime = $timeInput === $currentTimeInput
                            ? (string) $currentTime
                            : $time->format('Y-m-d H:i:s');
                        $stmt = db()->prepare(
                            'UPDATE bookings SET status = :status, booking_time = :booking_time WHERE booking_id = :id'
                        );
                        $stmt->execute([
                            'status' => $status,
                            'booking_time' => $bookingTime,
                            'id' => $bookingId,
                        ]);
                        set_flash('Booking updated.');
                        redirect(app_base_path() . 'admin/dashboard.php');
                    }
                }
            }
        } elseif ($action === 'delete_booking') {
            $bookingId = filter_var(input_string($_POST, 'booking_id') ?? '', FILTER_VALIDATE_INT);
            if ($bookingId === false || $bookingId < 1) {
                $error = 'Select a valid booking.';
            } else {
                $stmt = db()->prepare('DELETE FROM bookings WHERE booking_id = :id');
                $stmt->execute(['id' => $bookingId]);
                set_flash($stmt->rowCount() === 1 ? 'Booking deleted.' : 'The booking no longer exists.');
                redirect(app_base_path() . 'admin/dashboard.php');
            }
        } else {
            http_response_code(400);
            $error = 'Unknown action.';
        }
    } catch (PDOException $exception) {
        error_log('Admin dashboard operation failed: ' . $exception->getMessage());
        http_response_code(500);
        $error = 'We could not complete that request. Please try again later.';
    }
}

$stats = db()->query(
    'SELECT
        (SELECT COUNT(*) FROM users WHERE role = \'customer\') AS customers,
        (SELECT COUNT(*) FROM vehicles) AS vehicles,
        (SELECT COUNT(*) FROM bookings) AS bookings,
        (SELECT COUNT(*) FROM bookings WHERE status = \'pending\') AS pending_bookings'
)->fetch();
$bookings = db()->query(
    'SELECT b.booking_id, b.booking_time, b.status, b.amount,
            v.plate_no, v.type AS vehicle_type, u.username, s.name AS service_name
     FROM bookings AS b
     INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
     INNER JOIN users AS u ON u.user_id = v.user_id
     INNER JOIN services AS s ON s.service_id = b.service_id
     ORDER BY b.booking_time DESC
     LIMIT 10'
)->fetchAll();
$flash = take_flash();
?>
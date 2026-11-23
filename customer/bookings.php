<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/queries.php';
require_role('customer');

$userId = (int) $_SESSION['user_id'];
$allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
$bookingCounts = array_fill_keys($allowedStatuses, 0);
$countQuery = db()->prepare(
    'SELECT b.status, COUNT(*) AS booking_count
     FROM bookings AS b
     INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
     WHERE v.user_id = :user_id
     GROUP BY b.status'
);
$countQuery->execute(['user_id' => $userId]);
foreach ($countQuery->fetchAll() as $bookingCount) {
    if (isset($bookingCounts[$bookingCount['status']])) {
        $bookingCounts[$bookingCount['status']] = (int) $bookingCount['booking_count'];
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = input_string($_POST, 'action') ?? '';
    if ($action === 'request_booking') {
        $vehicleId = filter_var(input_string($_POST, 'vehicle_id') ?? '', FILTER_VALIDATE_INT);
        $serviceId = filter_var(input_string($_POST, 'service_id') ?? '', FILTER_VALIDATE_INT);
        $timeInput = trim(input_string($_POST, 'booking_time') ?? '');
        $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $timeInput);
        if (
            $vehicleId === false || $vehicleId < 1 || $serviceId === false || $serviceId < 1 ||
            !$time || $time->format('Y-m-d\TH:i') !== $timeInput ||
            $time <= new DateTimeImmutable()
        ) {
            $error = 'Choose one of your vehicles, an available service, and a future appointment time.';
        } else {
            try {
                $vehicleQuery = db()->prepare(
                    'SELECT vehicle_id FROM vehicles WHERE vehicle_id = :vehicle_id AND user_id = :user_id'
                );
                $vehicleQuery->execute(['vehicle_id' => $vehicleId, 'user_id' => $userId]);
                $serviceQuery = db()->prepare('SELECT service_id, price FROM services WHERE service_id = :service_id');
                $serviceQuery->execute(['service_id' => $serviceId]);
                $service = $serviceQuery->fetch();
                if (!$vehicleQuery->fetch() || !$service) {
                    $error = 'The selected vehicle or service is no longer available.';
                } else {
                    $insert = db()->prepare(
                        'INSERT INTO bookings (vehicle_id, service_id, booking_time, amount)
                         VALUES (:vehicle_id, :service_id, :booking_time, :amount)'
                    );
                    $insert->execute([
                        'vehicle_id' => $vehicleId,
                        'service_id' => $serviceId,
                        'booking_time' => $time->format('Y-m-d H:i:s'),
                        'amount' => $service['price'],
                    ]);
                    set_flash('Your booking has been submitted.');
                    redirect(app_base_path() . 'customer/bookings.php?status=pending#bookings');
                }
            } catch (PDOException $exception) {
                error_log('Customer booking creation failed: ' . $exception->getMessage());
                http_response_code(500);
                $error = 'We could not submit that booking. Please try again later.';
            }
        }
    } elseif ($action === 'reschedule_booking') {
        $bookingId = filter_var(input_string($_POST, 'booking_id') ?? '', FILTER_VALIDATE_INT);
        $timeInput = trim(input_string($_POST, 'booking_time') ?? '');
        $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $timeInput);
        if (
            $bookingId === false || $bookingId < 1 || !$time ||
            $time->format('Y-m-d\TH:i') !== $timeInput || $time <= new DateTimeImmutable()
        ) {
            $error = 'Choose a valid future appointment time.';
        } else {
            try {
                $currentQuery = db()->prepare(
                    'SELECT b.status, b.booking_time
                     FROM bookings AS b
                     INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
                     WHERE b.booking_id = :booking_id AND v.user_id = :user_id'
                );
                $currentQuery->execute(['booking_id' => $bookingId, 'user_id' => $userId]);
                $currentBooking = $currentQuery->fetch();
                if (!$currentBooking || $currentBooking['status'] !== 'pending') {
                    $error = 'Only your pending bookings can be rescheduled.';
                } else {
                    $currentTimeInput = (new DateTimeImmutable($currentBooking['booking_time']))->format('Y-m-d\TH:i');
                    if ($currentTimeInput !== $timeInput) {
                        $updateQuery = db()->prepare(
                            'UPDATE bookings AS b
                             INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
                             SET b.booking_time = :booking_time
                             WHERE b.booking_id = :booking_id AND v.user_id = :user_id AND b.status = \'pending\''
                        );
                        $updateQuery->execute([
                            'booking_time' => $time->format('Y-m-d H:i:s'),
                            'booking_id' => $bookingId,
                            'user_id' => $userId,
                        ]);
                        if ($updateQuery->rowCount() !== 1) {
                            $error = 'The booking changed before it could be rescheduled. Refresh and try again.';
                        }
                    }
                    if ($error === '') {
                        $statusAfterUpdate = input_string($_POST, 'status_filter') ?? '';
                        if (!in_array($statusAfterUpdate, $allowedStatuses, true)) {
                            $statusAfterUpdate = '';
                        }
                        $searchAfterUpdate = trim(input_string($_POST, 'search') ?? '');
                        if ($searchAfterUpdate !== '' && !valid_text_length($searchAfterUpdate, 3, 254)) {
                            $searchAfterUpdate = '';
                        }
                        $sortAfterUpdate = input_string($_POST, 'sort') ?? 'schedule_desc';
                        if (!in_array($sortAfterUpdate, [
                            'schedule_desc', 'schedule_asc', 'amount_asc', 'amount_desc', 'status',
                        ], true)) {
                            $sortAfterUpdate = 'schedule_desc';
                        }
                        $query = http_build_query([
                            'status' => $statusAfterUpdate,
                            'search' => $searchAfterUpdate,
                            'sort' => $sortAfterUpdate,
                        ]);
                        set_flash($currentTimeInput === $timeInput ? 'No schedule changes were made.' : 'Booking rescheduled.');
                        redirect(app_base_path() . 'customer/bookings.php?' . $query . '#bookings');
                    }
                }
            } catch (PDOException $exception) {
                error_log('Customer booking reschedule failed: ' . $exception->getMessage());
                http_response_code(500);
                $error = 'We could not reschedule that booking. Please try again later.';
            }
        }
    } elseif ($action === 'cancel_booking') {
        $bookingId = filter_var(input_string($_POST, 'booking_id') ?? '', FILTER_VALIDATE_INT);
        if ($bookingId === false || $bookingId < 1) {
            $error = 'Select a valid booking.';
        } else {
            try {
                $cancelQuery = db()->prepare(
                    'UPDATE bookings AS b
                     INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
                     SET b.status = \'cancelled\'
                     WHERE b.booking_id = :booking_id AND v.user_id = :user_id AND b.status = \'pending\''
                );
                $cancelQuery->execute(['booking_id' => $bookingId, 'user_id' => $userId]);
                if ($cancelQuery->rowCount() !== 1) {
                    $error = 'Only your pending bookings can be cancelled.';
                } else {
                    $searchAfterCancel = trim(input_string($_POST, 'search') ?? '');
                    $sortAfterCancel = input_string($_POST, 'sort') ?? 'schedule_desc';
                    $query = http_build_query([
                        'status' => 'cancelled',
                        'search' => $searchAfterCancel,
                        'sort' => $sortAfterCancel,
                    ]);
                    set_flash('Booking cancelled.');
                    redirect(app_base_path() . 'customer/bookings.php?' . $query . '#bookings');
                }
            } catch (PDOException $exception) {
                error_log('Customer booking cancellation failed: ' . $exception->getMessage());
                http_response_code(500);
                $error = 'We could not cancel that booking. Please try again later.';
            }
        }
    } else {
        http_response_code(400);
        $error = 'Unknown action.';
    }
}

$status = input_string($_GET, 'status') ?? '';
if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}
$search = trim(input_string($_GET, 'search') ?? '');
if ($search !== '' && !valid_text_length($search, 3, 254)) {
    $search = '';
}
$sort = input_string($_GET, 'sort') ?? 'schedule_desc';
$sortOptions = [
    'schedule_desc' => 'b.booking_time DESC',
    'schedule_asc' => 'b.booking_time ASC',
    'amount_asc' => 'b.amount ASC, b.booking_time DESC',
    'amount_desc' => 'b.amount DESC, b.booking_time DESC',
    'status' => 'b.status ASC, b.booking_time DESC',
];
if (!isset($sortOptions[$sort])) {
    $sort = 'schedule_desc';
}

$sql = 'SELECT b.booking_id, b.booking_time, b.status, b.amount, v.plate_no, s.name AS service_name
        FROM bookings AS b
        INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
        INNER JOIN services AS s ON s.service_id = b.service_id
        WHERE v.user_id = :user_id';
$parameters = ['user_id' => $userId];
if ($status !== '') {
    $sql .= ' AND b.status = :status';
    $parameters['status'] = $status;
}
if ($search !== '') {
    $sql .= ' AND (v.plate_no LIKE :plate_search OR s.name LIKE :service_search)';
    $like = '%' . $search . '%';
    $parameters['plate_search'] = $like;
    $parameters['service_search'] = $like;
}
$sql .= ' ORDER BY ' . $sortOptions[$sort];
$bookingQuery = db()->prepare($sql);
$bookingQuery->execute($parameters);
$bookings = $bookingQuery->fetchAll();
$vehicleQuery = db()->prepare(
    'SELECT vehicle_id, plate_no, type FROM vehicles WHERE user_id = :user_id ORDER BY plate_no'
);
$vehicleQuery->execute(['user_id' => $userId]);
$vehicles = $vehicleQuery->fetchAll();
$services = getServices();
$selectedServiceId = filter_var(input_string($_GET, 'service_id') ?? '', FILTER_VALIDATE_INT);
if ($selectedServiceId === false) {
    $selectedServiceId = null;
}
$minimumBookingTime = new DateTimeImmutable();
$flash = take_flash();
$title = 'My bookings';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard customer-page">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Customer workspace</span><h1>My bookings</h1></div>
        <a class="button" href="dashboard.php">Back to dashboard</a>
    </div>
    <?php if ($flash): ?><p class="notice notice-<?php echo e($flash['type']); ?>" role="status"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <section class="panel">
        <h2>Request a booking</h2>
        <?php if (!$vehicles || !$services): ?>
            <p>Add a vehicle and make sure services are available before booking.</p>
        <?php else: ?>
            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="action" value="request_booking">
                <label for="booking-vehicle-id">Vehicle</label>
                <select id="booking-vehicle-id" name="vehicle_id" required>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <option value="<?php echo e($vehicle['vehicle_id']); ?>">
                            <?php echo e($vehicle['plate_no'] . ' — ' . $vehicle['type']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label for="booking-service-id">Service</label>
                <select id="booking-service-id" name="service_id" required>
                    <?php foreach ($services as $service): ?>
                        <option value="<?php echo e($service['service_id']); ?>" <?php echo $selectedServiceId === (int) $service['service_id'] ? 'selected' : ''; ?>>
                            <?php echo e($service['name'] . ' — RWF' . number_format((float) $service['price'], 0)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label for="booking-time">Appointment time</label>
                <input id="booking-time" name="booking_time" type="datetime-local"
                    min="<?php echo e($minimumBookingTime->format('Y-m-d\TH:i')); ?>" required>
                <button class="button" type="submit">Request booking</button>
            </form>
        <?php endif; ?>
    </section>
    <section class="panel table-panel" id="bookings">
        <h2>Booking history</h2>
        <form class="customer-search-sort" method="get" action="" data-live-search data-live-target="customer-bookings-results">
            <div class="search-sort-field">
                <label for="customer-booking-search">Search plate or service</label>
                <input id="customer-booking-search" type="search" name="search"
                    value="<?php echo e($search); ?>" minlength="3" maxlength="254" autocomplete="off">
            </div>
            <div class="search-sort-field">
                <label for="customer-booking-status">Status</label>
                <select id="customer-booking-status" name="status">
                    <option value="" <?php echo $status === '' ? 'selected' : ''; ?>>
                        All statuses (<?php echo e(array_sum($bookingCounts)); ?>)
                    </option>
                    <?php foreach ($allowedStatuses as $bookingStatus): ?>
                        <option value="<?php echo e($bookingStatus); ?>" <?php echo $status === $bookingStatus ? 'selected' : ''; ?>>
                            <?php echo e(ucfirst($bookingStatus) . ' (' . $bookingCounts[$bookingStatus] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="search-sort-field">
                <label for="customer-booking-sort">Sort by</label>
                <select id="customer-booking-sort" name="sort">
                    <option value="schedule_desc" <?php echo $sort === 'schedule_desc' ? 'selected' : ''; ?>>Newest schedule first</option>
                    <option value="schedule_asc" <?php echo $sort === 'schedule_asc' ? 'selected' : ''; ?>>Earliest schedule first</option>
                    <option value="amount_asc" <?php echo $sort === 'amount_asc' ? 'selected' : ''; ?>>Amount: low to high</option>
                    <option value="amount_desc" <?php echo $sort === 'amount_desc' ? 'selected' : ''; ?>>Amount: high to low</option>
                    <option value="status" <?php echo $sort === 'status' ? 'selected' : ''; ?>>Status</option>
                </select>
            </div>
            <button class="button" type="submit">Update results</button>
        </form>
        <div class="live-search-results" id="customer-bookings-results" data-live-results aria-live="polite">
            <?php if (!$bookings): ?>
                <p><?php echo $status !== '' || $search !== '' ? 'No bookings match these filters.' : 'No bookings yet.'; ?></p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Vehicle</th><th>Service</th><th>Amount</th><th>Status</th><th>Schedule</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): $bookingDate = new DateTimeImmutable($booking['booking_time']); ?>
                                <tr>
                                    <td><?php echo e($booking['plate_no']); ?></td>
                                    <td><?php echo e($booking['service_name']); ?></td>
                                    <td>RWF<?php echo e(number_format((float) $booking['amount'], 0)); ?></td>
                                    <td><span class="status status-<?php echo e($booking['status']); ?>"><?php echo e(ucfirst($booking['status'])); ?></span></td>
                                    <td><?php echo e($bookingDate->format('M j, Y H:i')); ?></td>
                                    <td class="booking-actions">
                                        <?php if ($booking['status'] === 'pending'): ?>
                                            <button class="button" type="button" aria-controls="customer-update-booking-modal"
                                                aria-haspopup="dialog" data-open-modal="customer-update-booking-modal"
                                                data-booking-id="<?php echo e($booking['booking_id']); ?>"
                                                data-booking-time="<?php echo e($bookingDate->format('Y-m-d\TH:i')); ?>"
                                                data-status-filter="<?php echo e($status); ?>"
                                                data-search="<?php echo e($search); ?>"
                                                data-sort="<?php echo e($sort); ?>">
                                                Update
                                            </button>
                                            <form class="inline-form" method="post" action="" data-confirm="Cancel this pending booking?">
                                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                                <input type="hidden" name="action" value="cancel_booking">
                                                <input type="hidden" name="booking_id" value="<?php echo e($booking['booking_id']); ?>">
                                                <input type="hidden" name="search" value="<?php echo e($search); ?>">
                                                <input type="hidden" name="sort" value="<?php echo e($sort); ?>">
                                                <button class="button button-danger" type="submit">Cancel</button>
                                            </form>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <section class="auth-modal" id="customer-update-booking-modal" role="dialog" aria-modal="true"
        aria-labelledby="customer-update-booking-modal-title" aria-hidden="true" tabindex="-1">
        <div class="auth-modal-content">
            <button class="modal-close" type="button" aria-label="Close reschedule booking dialog"
                data-close-modal>&times;</button>
            <p class="hero-eyebrow">Customer workspace</p>
            <h2 id="customer-update-booking-modal-title">Reschedule booking</h2>
            <p>Pending bookings can be rescheduled. Booking status is managed by the car wash team.</p>
            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="action" value="reschedule_booking">
                <input type="hidden" name="booking_id" data-modal-field="bookingId">
                <input type="hidden" name="status_filter" data-modal-field="statusFilter">
                <input type="hidden" name="search" data-modal-field="search">
                <input type="hidden" name="sort" data-modal-field="sort">
                <label for="customer-booking-update-time">Appointment time</label>
                <input id="customer-booking-update-time" name="booking_time" type="datetime-local"
                    min="<?php echo e($minimumBookingTime->format('Y-m-d\TH:i')); ?>"
                    data-modal-field="bookingTime" required>
                <button class="button" type="submit">Save changes</button>
            </form>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>

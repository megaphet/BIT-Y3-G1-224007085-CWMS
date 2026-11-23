<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/config/queries.php';
require_role('admin');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = input_string($_POST, 'action') ?? '';
    try {
        if ($action === 'add_booking') {
            $vehicleId = filter_var(input_string($_POST, 'vehicle_id') ?? '', FILTER_VALIDATE_INT);
            $serviceId = filter_var(input_string($_POST, 'service_id') ?? '', FILTER_VALIDATE_INT);
            $timeInput = trim(input_string($_POST, 'booking_time') ?? '');
            $time = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $timeInput);
            if (
                $vehicleId === false || $vehicleId < 1 || $serviceId === false || $serviceId < 1 ||
                !$time || $time->format('Y-m-d\TH:i') !== $timeInput ||
                $time <= new DateTimeImmutable()
            ) {
                $error = 'Choose a vehicle, a service, and a future appointment time.';
            } else {
                $selection = db()->prepare(
                    'SELECT v.vehicle_id, s.service_id, s.price
                     FROM vehicles AS v CROSS JOIN services AS s
                     WHERE v.vehicle_id = :vehicle_id AND s.service_id = :service_id'
                );
                $selection->execute(['vehicle_id' => $vehicleId, 'service_id' => $serviceId]);
                $selected = $selection->fetch();
                if (!$selected) {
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
                        'amount' => $selected['price'],
                    ]);
                    set_flash('Booking created.');
                    redirect(app_base_path() . 'admin/bookings.php');
                }
            }
        } elseif ($action === 'update_booking_status') {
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
                } else {
                    $returnStatus = input_string($_POST, 'filter_status') ?? '';
                    if (!in_array($returnStatus, $allowedStatuses, true)) {
                        $returnStatus = '';
                    }
                    $returnSearch = trim(input_string($_POST, 'search') ?? '');
                    if ($returnSearch !== '' && !valid_text_length($returnSearch, 3, 254)) {
                        $returnSearch = '';
                    }
                    $returnSort = input_string($_POST, 'sort') ?? 'schedule_desc';
                    if (!in_array($returnSort, ['schedule_asc', 'schedule_desc', 'status'], true)) {
                        $returnSort = 'schedule_desc';
                    }
                    $returnUrl = app_base_path() . 'admin/bookings.php?' . http_build_query([
                        'status' => $returnStatus,
                        'search' => $returnSearch,
                        'sort' => $returnSort,
                    ]) . '#bookings';
                    if ($currentStatus === $status) {
                        set_flash('Booking status is unchanged.');
                        redirect($returnUrl);
                    }
                    $stmt = db()->prepare('UPDATE bookings SET status = :status WHERE booking_id = :id');
                    $stmt->execute(['status' => $status, 'id' => $bookingId]);
                    if ($stmt->rowCount() !== 1) {
                        $error = 'The booking status changed before it could be saved. Refresh and try again.';
                    } else {
                        set_flash('Booking status updated.');
                        redirect($returnUrl);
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
                $error = 'Choose a valid booking status and a future appointment time.';
            } else {
                $currentQuery = db()->prepare('SELECT booking_time FROM bookings WHERE booking_id = :id');
                $currentQuery->execute(['id' => $bookingId]);
                $currentTime = $currentQuery->fetchColumn();
                if ($currentTime === false) {
                    $error = 'The booking no longer exists.';
                } else {
                    $currentDate = new DateTimeImmutable((string) $currentTime);
                    $currentTimeInput = $currentDate->format('Y-m-d\TH:i');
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
                        redirect(app_base_path() . 'admin/bookings.php');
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
                redirect(app_base_path() . 'admin/bookings.php');
            }
        } else {
            http_response_code(400);
            $error = 'Unknown action.';
        }
    } catch (PDOException $exception) {
        error_log('Admin bookings operation failed: ' . $exception->getMessage());
        http_response_code(500);
        $error = 'We could not complete that request. Please try again later.';
    }
}

$status = input_string($_GET, 'status') ?? '';
$allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
$statusCounts = array_fill_keys($allowedStatuses, 0);
foreach (db()->query('SELECT status, COUNT(*) AS booking_count FROM bookings GROUP BY status')->fetchAll() as $statusCount) {
    $statusCounts[$statusCount['status']] = (int) $statusCount['booking_count'];
}
$statusOptions = ['' => 'All statuses (' . array_sum($statusCounts) . ')'];
foreach ($allowedStatuses as $bookingStatus) {
    $statusOptions[$bookingStatus] = ucfirst($bookingStatus) . ' (' . $statusCounts[$bookingStatus] . ')';
}
if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}
$search = trim(input_string($_GET, 'search') ?? '');
if ($search !== '' && !valid_text_length($search, 3, 254)) {
    $search = '';
}
$sort = input_string($_GET, 'sort') ?? 'schedule_desc';
$sortOptions = [
    'schedule_asc' => 'b.booking_time ASC',
    'schedule_desc' => 'b.booking_time DESC',
    'status' => 'b.status ASC, b.booking_time DESC',
];
if (!isset($sortOptions[$sort])) {
    $sort = 'schedule_desc';
}
$sql = 'SELECT b.booking_id, b.booking_time, b.status, b.amount,
               v.plate_no, v.type AS vehicle_type, u.username, s.name AS service_name
        FROM bookings AS b
        INNER JOIN vehicles AS v ON v.vehicle_id = b.vehicle_id
        INNER JOIN users AS u ON u.user_id = v.user_id
        INNER JOIN services AS s ON s.service_id = b.service_id
        WHERE 1 = 1';
$parameters = [];
if ($status !== '') {
    $sql .= ' AND b.status = :status';
    $parameters['status'] = $status;
}
if ($search !== '') {
    $sql .= ' AND (u.username LIKE :username_search OR v.plate_no LIKE :plate_search OR s.name LIKE :service_search)';
    $like = '%' . $search . '%';
    $parameters['username_search'] = $like;
    $parameters['plate_search'] = $like;
    $parameters['service_search'] = $like;
}
$sql .= ' ORDER BY ' . $sortOptions[$sort];
$bookingQuery = db()->prepare($sql);
$bookingQuery->execute($parameters);
$bookings = $bookingQuery->fetchAll();
$searchSortConfig = [
    'search_id' => 'booking-search',
    'search_label' => 'Search customer, plate, or service',
    'sort_id' => 'booking-sort',
    'sort_options' => [
        'schedule_desc' => 'Newest schedule first',
        'schedule_asc' => 'Earliest schedule first',
        'status' => 'Status',
    ],
    'filters' => [[
        'id' => 'booking-status',
        'name' => 'status',
        'label' => 'Status',
        'value' => $status,
        'options' => $statusOptions,
    ]],
];
$vehicles = db()->query(
    'SELECT v.vehicle_id, v.plate_no, u.username FROM vehicles AS v
     INNER JOIN users AS u ON u.user_id = v.user_id ORDER BY v.plate_no'
)->fetchAll();
$services = db()->query('SELECT service_id, name, price FROM services ORDER BY name')->fetchAll();
$minimumBookingTime = new DateTimeImmutable();
$flash = take_flash();
$title = 'Manage bookings';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard admin-page">
    <?php require_once __DIR__ . '/stats-grid.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Admin workspace</span><h1>Manage bookings</h1></div>
        <a class="button" href="<?php echo e(app_base_path()); ?>admin/dashboard.php">Back to dashboard</a>
    </div>
    <?php if ($flash): ?>
        <p class="notice notice-success"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <section>
        <?php if (!$vehicles || !$services): ?>
            <p>Add a vehicle and service before creating a booking.</p>
        <?php else: ?>
            <!--<button class="button" type="button" aria-controls="add-booking-modal" aria-haspopup="dialog"
                data-open-modal="add-booking-modal">Add booking</button>-->
            <section class="auth-modal" id="add-booking-modal" role="dialog" aria-modal="true"
                aria-labelledby="add-booking-modal-title" aria-hidden="true" tabindex="-1">
                <div class="auth-modal-content">
                    <button class="modal-close" type="button" aria-label="Close add booking dialog"
                        data-close-modal>&times;</button>
                    <p class="hero-eyebrow">Admin workspace</p>
                    <h2 id="add-booking-modal-title">Add a booking</h2>
                    <form method="post" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                        <input type="hidden" name="action" value="add_booking">
                        <label for="vehicle-id">Vehicle</label>
                        <select id="vehicle-id" name="vehicle_id" required>
                            <?php foreach ($vehicles as $vehicle): ?>
                                <option value="<?php echo e($vehicle['vehicle_id']); ?>">
                                    <?php echo e($vehicle['plate_no'] . ' — ' . $vehicle['username']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label for="service-id">Service</label>
                        <select id="service-id" name="service_id" required>
                            <?php foreach ($services as $service): ?>
                                <option value="<?php echo e($service['service_id']); ?>">
                                    <?php echo e($service['name'] . ' — RWF' . number_format((float) $service['price'], 0)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label for="booking-time">Appointment time</label>
                        <input id="booking-time" name="booking_time" type="datetime-local"
                            min="<?php echo e($minimumBookingTime->format('Y-m-d\TH:i')); ?>" required>
                        <button class="button" type="submit">Create booking</button>
                    </form>
                </div>
            </section>
        <?php endif; ?>
    </section>
    <section class="panel table-panel" id="bookings">
        <h2>Bookings</h2>
        <?php require __DIR__ . '/includes/search-sort.php'; ?>
        <div class="live-search-results" data-live-results aria-live="polite">
        <?php if (!$bookings): ?>
            <p>No bookings match these filters.</p><?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Vehicle</th>
                            <th>Service</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Schedule</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking):
                            $bookingDate = new DateTimeImmutable($booking['booking_time']); ?>
                            <tr>
                                <td><?php echo e($booking['username']); ?></td>
                                <td><?php echo e($booking['plate_no'] . ' (' . $booking['vehicle_type'] . ')'); ?></td>
                                <td><?php echo e($booking['service_name']); ?></td>
                                <td>RWF<?php echo e(number_format((float) $booking['amount'], 0)); ?></td>
                                <td>
                                    <form class="inline-form" method="post" action="">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                        <input type="hidden" name="action" value="update_booking_status">
                                        <input type="hidden" name="booking_id"
                                            value="<?php echo e($booking['booking_id']); ?>">
                                        <input type="hidden" name="filter_status" value="<?php echo e($status); ?>">
                                        <input type="hidden" name="search" value="<?php echo e($search); ?>">
                                        <input type="hidden" name="sort" value="<?php echo e($sort); ?>">
                                        <select id="booking-status-<?php echo e($booking['booking_id']); ?>"
                                            name="status" aria-label="Status for booking <?php echo e($booking['booking_id']); ?>"
                                            data-submit-on-change required>
                                            <?php foreach ($allowedStatuses as $bookingStatus): ?>
                                                <option value="<?php echo e($bookingStatus); ?>"
                                                    <?php echo $booking['status'] === $bookingStatus ? 'selected' : ''; ?>>
                                                    <?php echo e(ucfirst($bookingStatus)); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                                <td><?php echo e($bookingDate->format('M j, Y H:i')); ?></td>
                                <td>
                                    <div class="booking-actions">
                                        <button class="button" type="button" aria-controls="update-booking-modal"
                                            aria-haspopup="dialog" data-open-modal="update-booking-modal"
                                            data-booking-id="<?php echo e($booking['booking_id']); ?>"
                                            data-booking-status="<?php echo e($booking['status']); ?>"
                                            data-booking-time="<?php echo e($bookingDate->format('Y-m-d\TH:i')); ?>">
                                            Update
                                        </button>
                                        <form class="inline-form" method="post" action="" data-confirm="Delete this booking permanently?">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                            <input type="hidden" name="action" value="delete_booking">
                                            <input type="hidden" name="booking_id" value="<?php echo e($booking['booking_id']); ?>">
                                            <button class="button button-danger" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        </div>
    </section>
    <section class="auth-modal" id="update-booking-modal" role="dialog" aria-modal="true"
        aria-labelledby="update-booking-modal-title" aria-hidden="true" tabindex="-1">
        <div class="auth-modal-content">
            <button class="modal-close" type="button" aria-label="Close update booking dialog"
                data-close-modal>&times;</button>
            <p class="hero-eyebrow">Admin workspace</p>
            <h2 id="update-booking-modal-title">Update booking</h2>
            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="action" value="update_booking">
                <input type="hidden" name="booking_id" data-modal-field="bookingId">
                <label for="update-booking-status">Status</label>
                <select id="update-booking-status" name="status" data-modal-field="bookingStatus" required>
                    <?php foreach ($allowedStatuses as $bookingStatus): ?>
                        <option value="<?php echo e($bookingStatus); ?>"><?php echo e(ucfirst($bookingStatus)); ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="update-booking-time">Appointment time</label>
                <input id="update-booking-time" name="booking_time" type="datetime-local"
                    data-modal-field="bookingTime" required>
                <button class="button" type="submit">Save changes</button>
            </form>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
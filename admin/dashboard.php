<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/config/queries.php';
$recentCustomers = db()->query(
    'SELECT user_id, username, email, created_at
     FROM users
     WHERE role = \'customer\'
     ORDER BY created_at DESC, user_id DESC
     LIMIT 5'
)->fetchAll();
$recentVehicles = db()->query(
    'SELECT v.vehicle_id, v.plate_no, v.owner_name, v.type, u.username
     FROM vehicles AS v
     INNER JOIN users AS u ON u.user_id = v.user_id
     ORDER BY v.vehicle_id DESC
     LIMIT 5'
)->fetchAll();
$title = 'Admin dashboard';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard admin-page">
    <?php require_once __DIR__ . '/stats-grid.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Admin workspace</span>
            <h1>Welcome, <?php echo e($_SESSION['username']); ?></h1>
        </div>
        <p>Manage wash services, customers, vehicles, and bookings.</p>
    </div>
    <p class="dashboard-actions">
        <a class="button" href="<?php echo e(app_base_path()); ?>admin/services.php">Manage services</a>
        <a class="button" href="<?php echo e(app_base_path()); ?>admin/bookings.php">Manage bookings</a>
    </p>
    <?php if ($flash): ?>
        <p class="notice notice-success"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <section class="panel table-panel">
        <h2>Recent bookings</h2>
        <p><a href="<?php echo e(app_base_path()); ?>admin/bookings.php">View and manage all bookings</a></p>
        <?php if (!$bookings): ?>
            <p>No bookings have been submitted.</p>
        <?php else: ?>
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
                                        <select id="dashboard-booking-status-<?php echo e($booking['booking_id']); ?>"
                                            name="status" aria-label="Status for booking <?php echo e($booking['booking_id']); ?>"
                                            data-submit-on-change required>
                                            <?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $status): ?>
                                                <option value="<?php echo e($status); ?>"
                                                    <?php echo $booking['status'] === $status ? 'selected' : ''; ?>>
                                                    <?php echo e(ucfirst($status)); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                                <td><?php echo e($bookingDate->format('M j, Y H:i')); ?></td>
                                <td>
                                    <div class="booking-actions">
                                        <button class="button" type="button" aria-controls="dashboard-update-booking-modal"
                                            aria-haspopup="dialog" data-open-modal="dashboard-update-booking-modal"
                                            data-booking-id="<?php echo e($booking['booking_id']); ?>"
                                            data-booking-status="<?php echo e($booking['status']); ?>"
                                            data-booking-time="<?php echo e($bookingDate->format('Y-m-d\TH:i')); ?>">
                                            Update
                                        </button>
                                        <form class="inline-form" method="post" action=""
                                            data-confirm="Delete this booking permanently?">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                            <input type="hidden" name="action" value="delete_booking">
                                            <input type="hidden" name="booking_id"
                                                value="<?php echo e($booking['booking_id']); ?>">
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
    </section>
    <section class="auth-modal" id="dashboard-update-booking-modal" role="dialog" aria-modal="true"
        aria-labelledby="dashboard-update-booking-modal-title" aria-hidden="true" tabindex="-1">
        <div class="auth-modal-content">
            <button class="modal-close" type="button" aria-label="Close update booking dialog"
                data-close-modal>&times;</button>
            <p class="hero-eyebrow">Admin workspace</p>
            <h2 id="dashboard-update-booking-modal-title">Update booking</h2>
            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="action" value="update_booking">
                <input type="hidden" name="booking_id" data-modal-field="bookingId">
                <label for="dashboard-update-booking-status">Status</label>
                <select id="dashboard-update-booking-status" name="status" data-modal-field="bookingStatus" required>
                    <?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $status): ?>
                        <option value="<?php echo e($status); ?>"><?php echo e(ucfirst($status)); ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="dashboard-update-booking-time">Appointment time</label>
                <input id="dashboard-update-booking-time" name="booking_time" type="datetime-local"
                    data-modal-field="bookingTime" required>
                <button class="button" type="submit">Save changes</button>
            </form>
        </div>
    </section>
    <section class="panel table-panel">
        <h2>Recent customers</h2>
        <p><a href="<?php echo e(app_base_path()); ?>admin/customers.php">View and manage all customers</a></p>
        <?php if (!$recentCustomers): ?>
            <p>No customer accounts have been created.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentCustomers as $customer): ?>
                            <tr>
                                <td><?php echo e($customer['username']); ?></td>
                                <td><?php echo e($customer['email']); ?></td>
                                <td><?php echo e((new DateTimeImmutable($customer['created_at']))->format('M j, Y')); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <section class="panel table-panel">
        <h2>Recent vehicles</h2>
        <p><a href="<?php echo e(app_base_path()); ?>admin/vehicles.php">View and manage all vehicles</a></p>
        <?php if (!$recentVehicles): ?>
            <p>No vehicles have been registered.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Plate</th>
                            <th>Owner</th>
                            <th>Type</th>
                            <th>Customer</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentVehicles as $vehicle): ?>
                            <tr>
                                <td><?php echo e($vehicle['plate_no']); ?></td>
                                <td><?php echo e($vehicle['owner_name']); ?></td>
                                <td><?php echo e($vehicle['type']); ?></td>
                                <td><?php echo e($vehicle['username']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
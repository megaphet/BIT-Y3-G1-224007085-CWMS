<?php require APP_ROOT . '/includes/header.php'; ?>
<main class="dashboard customer-page">
    <?php require APP_ROOT . '/src/Views/components/modern-side-nav.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Customer workspace</span><h1>Hello, <?php echo e($_SESSION['username']); ?></h1></div>
        <p>Manage your vehicles and wash appointments.</p>
    </div>
    <nav class="stats-grid customer-stats" aria-label="Vehicle type and booking status summary">
        <?php foreach ($allowedVehicleType as $type): ?>
            <a class="stat-card" href="<?php echo e('vehicles.php?' . http_build_query(['type' => $type]) . '#vehicles'); ?>">
                <span><?php echo e(ucfirst($type) . ' vehicles'); ?></span>
                <strong><?php echo e($vehicleCounts[$type]); ?></strong>
            </a>
        <?php endforeach; ?>
        <?php foreach ($allowedBookingStatuses as $status): ?>
            <a class="stat-card" href="bookings.php?status=<?php echo e($status); ?>#bookings">
                <span><?php echo e(ucfirst($status)); ?> bookings</span>
                <strong><?php echo e($bookingCounts[$status]); ?></strong>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php if ($flash): ?><p class="notice notice-success"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <section class="panel table-panel">
        <h2>Recent vehicles</h2>
        <?php if (!$vehicles): ?>
            <p>No vehicles yet. Add one from the vehicles page.</p>
        <?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Plate</th><th>Owner</th><th>Phone</th><th>Type</th></tr></thead><tbody>
                <?php foreach ($vehicles as $vehicle): ?><tr>
                    <td><?php echo e($vehicle['plate_no']); ?></td><td><?php echo e($vehicle['owner_name']); ?></td>
                    <td><?php echo e($vehicle['phone']); ?></td><td><?php echo e($vehicle['type']); ?></td>
                </tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
        <p><a href="vehicles.php">View all vehicles</a></p>
    </section>
    <section class="panel table-panel" id="bookings">
        <h2>Recent bookings</h2>
        <?php if (!$bookings): ?>
            <p>No bookings yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Vehicle</th><th>Service</th><th>Amount</th><th>Status</th><th>Schedule</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking):
                            $bookingDate = new DateTimeImmutable($booking['booking_time']); ?>
                            <tr>
                                <td><?php echo e($booking['plate_no']); ?></td>
                                <td><?php echo e($booking['service_name']); ?></td>
                                <td>RWF<?php echo e(number_format((float) $booking['amount'], 0)); ?></td>
                                <td><span class="status status-<?php echo e($booking['status']); ?>"><?php echo e(ucfirst($booking['status'])); ?></span></td>
                                <td><?php echo e($bookingDate->format('M j, Y H:i')); ?></td>
                                <td>
                                    <?php if ($booking['status'] === 'pending'): ?>
                                        <div class="booking-actions">
                                            <button class="button" type="button" aria-controls="customer-update-booking-modal"
                                                aria-haspopup="dialog" data-open-modal="customer-update-booking-modal"
                                                data-booking-id="<?php echo e($booking['booking_id']); ?>"
                                                data-booking-time="<?php echo e($bookingDate->format('Y-m-d\TH:i')); ?>">
                                                Update
                                            </button>
                                            <form class="inline-form" method="post" action=""
                                                data-confirm="Cancel this pending booking?">
                                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                                <input type="hidden" name="action" value="cancel_booking">
                                                <input type="hidden" name="booking_id" value="<?php echo e($booking['booking_id']); ?>">
                                                <button class="button button-danger" type="submit">Cancel</button>
                                            </form>
                                        </div>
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
        <p><a href="bookings.php">View all bookings</a></p>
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
                <label for="customer-update-booking-time">Appointment time</label>
                <input id="customer-update-booking-time" name="booking_time" type="datetime-local"
                    min="<?php echo e($minimumBookingTime->format('Y-m-d\TH:i')); ?>"
                    data-modal-field="bookingTime" required>
                <button class="button" type="submit">Save changes</button>
            </form>
        </div>
    </section>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>

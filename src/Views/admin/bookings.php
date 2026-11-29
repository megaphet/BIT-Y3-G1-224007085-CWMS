<?php require APP_ROOT . '/includes/header.php'; ?>
<main class="dashboard admin-page">
    <?php require_once APP_ROOT . '/src/Views/components/modern-side-nav.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Admin workspace</span><h1>Manage bookings</h1></div>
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
    <section class="panel table-panel">
    <?php require APP_ROOT . '/src/Views/admin/search-sort.php'; ?>
    </section>
    <section class="panel table-panel" id="bookings">
        <h2>Bookings</h2>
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
<?php require APP_ROOT . '/includes/footer.php'; ?>
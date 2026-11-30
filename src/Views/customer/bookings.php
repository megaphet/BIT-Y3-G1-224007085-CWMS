<?php require APP_ROOT . '/includes/header.php'; ?>
<main class="dashboard customer-page">
    <?php require APP_ROOT . '/src/Views/components/side-nav.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Customer workspace</span><h1>My bookings</h1></div>
        <button class="button" type="button" aria-controls="add-booking-modal" aria-haspopup="dialog"
            data-open-modal="add-booking-modal">Book a service</button>
    </div>
    <?php if ($flash): ?><p class="notice notice-<?php echo e($flash['type']); ?>" role="status"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== '' && !$showBookingModal): ?><p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <section class="auth-modal<?php echo $showBookingModal ? ' visible' : ''; ?>" id="add-booking-modal"
        role="dialog" aria-modal="true" aria-labelledby="add-booking-modal-title"
        aria-hidden="<?php echo $showBookingModal ? 'false' : 'true'; ?>" tabindex="-1">
        <div class="auth-modal-content">
            <button class="modal-close" type="button" aria-label="Close booking dialog"
                data-close-modal>&times;</button>
            <p class="hero-eyebrow">Customer workspace</p>
            <h2 id="add-booking-modal-title">Book a service</h2>
            <?php if ($error !== '' && $showBookingModal): ?><p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
            <?php if (!$vehicles || !$services): ?>
                <?php if (!$vehicles): ?>
                    <p><?php echo $services
                        ? 'Add a vehicle before booking a service.'
                        : 'Add a vehicle and check back when services are available.'; ?></p>
                    <a class="button" href="<?php echo e(app_base_path() . 'customer/vehicles.php?modal=add_vehicle'); ?>">Add vehicle</a>
                <?php else: ?>
                    <p>No services are currently available. Please try again later.</p>
                <?php endif; ?>
            <?php else: ?>
                <form method="post" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="action" value="request_booking">
                    <label for="booking-vehicle-id">Vehicle</label>
                    <select id="booking-vehicle-id" name="vehicle_id" required>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <option value="<?php echo e($vehicle['vehicle_id']); ?>"
                                <?php echo $bookingVehicleId === (int) $vehicle['vehicle_id'] ? 'selected' : ''; ?>>
                                <?php echo e($vehicle['plate_no'] . ' — ' . $vehicle['type']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <label for="booking-service-id">Service</label>
                    <select id="booking-service-id" name="service_id" required>
                        <?php foreach ($services as $service): ?>
                            <option value="<?php echo e($service['service_id']); ?>"
                                <?php echo ($bookingServiceId ?? $selectedServiceId) === (int) $service['service_id'] ? 'selected' : ''; ?>>
                                <?php echo e($service['name'] . ' — RWF' . number_format((float) $service['price'], 0)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <label for="booking-time">Appointment time</label>
                    <input id="booking-time" name="booking_time" type="datetime-local"
                        value="<?php echo e($bookingTimeInput); ?>"
                        min="<?php echo e($minimumBookingTime->format('Y-m-d\TH:i')); ?>" required>
                    <button class="button" type="submit">Request booking</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
    <section class="panel panel-table">
        <form class="customer-search-sort search-sort-form" method="get" action="" data-live-search
            data-live-target="customer-bookings-results">
            <div class="search-sort-field">
                <label for="customer-booking-search">Search plate or service</label>
                <input id="customer-booking-search" type="search" name="search"
                    value="<?php echo e($search); ?>" minlength="1" maxlength="254" autocomplete="off">
            </div>
            <div class="search-sort-field">
                <label for="customer-booking-status">Sort by status</label>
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
                    <option value="schedule_desc" <?php echo $sort === 'schedule_desc' ? 'selected' : ''; ?>>Latest schedule first</option>
                    <option value="schedule_asc" <?php echo $sort === 'schedule_asc' ? 'selected' : ''; ?>>Earliest schedule first</option>
                    <option value="amount_asc" <?php echo $sort === 'amount_asc' ? 'selected' : ''; ?>>Amount: low to high</option>
                    <option value="amount_desc" <?php echo $sort === 'amount_desc' ? 'selected' : ''; ?>>Amount: high to low</option>
                </select>
            </div>
            <button class="button" type="button" data-reset-filters>Reset filters</button>
        </form>
    </section>
    <section class="panel table-panel" id="bookings">
        <h2>Booking history</h2>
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
<?php require APP_ROOT . '/includes/footer.php'; ?>

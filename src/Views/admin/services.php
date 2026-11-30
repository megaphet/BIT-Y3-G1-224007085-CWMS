<?php require APP_ROOT . '/includes/header.php'; ?>
<main class="dashboard admin-page">
    <?php require_once APP_ROOT . '/src/Views/components/side-nav.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Admin workspace</span>
            <h1>Manage services</h1>
        </div>
        <button class="button" type="button" aria-controls="add-service-modal" aria-haspopup="dialog"
            data-open-modal="add-service-modal">Add service</button>
    </div>
    <?php if ($flash): ?>
        <p class="notice notice-success"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <section>
        <section class="auth-modal" id="add-service-modal" role="dialog" aria-modal="true"
            aria-labelledby="add-service-modal-title" aria-hidden="true" tabindex="-1">
            <div class="auth-modal-content">
                <button class="modal-close" type="button" aria-label="Close add service dialog"
                    data-close-modal>&times;</button>
                <p class="hero-eyebrow">Admin workspace</p>
                <h2 id="add-service-modal-title">Add a service</h2>
                <form method="post" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="action" value="add_service">
                    <label for="service-name">Service name</label><input id="service-name" name="name" type="text"
                        minlength="3" maxlength="100" required>
                    <label for="service-price">Price (RWF)</label><input id="service-price" name="price" type="number"
                        min="0" max="99999999.99" step="0.01" required>
                    <label for="service-duration">Duration (minutes)</label><input id="service-duration"
                        name="duration_minutes" type="number" min="1" max="1440" step="1" required>
                    <button class="button" type="submit">Add service</button>
                </form>
            </div>
        </section>
    </section>
    <section class="panel table-panel">
        <?php require APP_ROOT . '/src/Views/admin/search-sort.php'; ?>
    </section>
    <section class="panel table-panel">
        <h2>Services</h2>
        <div class="live-search-results" data-live-results aria-live="polite">
            <?php if (!$services): ?>
                <p>No services match this search.</p><?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Service</th><th>Price</th><th>Duration</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                    <?php foreach ($services as $service): ?>
                        <tr>
                            <td><?php echo e($service['name']); ?></td>
                            <td>RWF<?php echo e(number_format((float) $service['price'], 0)); ?></td>
                            <td><?php echo e($service['duration_minutes']); ?> min</td>
                            <td>
                                <div class="booking-actions">
                                    <button class="button" type="button" aria-controls="update-service-modal"
                                        aria-haspopup="dialog" data-open-modal="update-service-modal"
                                        data-service-id="<?php echo e($service['service_id']); ?>"
                                        data-service-name="<?php echo e($service['name']); ?>"
                                        data-service-price="<?php echo e($service['price']); ?>"
                                        data-service-duration="<?php echo e($service['duration_minutes']); ?>">
                                        Update
                                    </button>
                                    <form class="inline-form" method="post" action=""
                                        data-confirm="Delete this service? Services with bookings cannot be deleted.">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                        <input type="hidden" name="action" value="delete_service">
                                        <input type="hidden" name="service_id"
                                            value="<?php echo e($service['service_id']); ?>">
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
    <section class="auth-modal" id="update-service-modal" role="dialog" aria-modal="true"
        aria-labelledby="update-service-modal-title" aria-hidden="true" tabindex="-1">
        <div class="auth-modal-content">
            <button class="modal-close" type="button" aria-label="Close update service dialog"
                data-close-modal>&times;</button>
            <p class="hero-eyebrow">Admin workspace</p>
            <h2 id="update-service-modal-title">Update service</h2>
            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="action" value="update_service">
                <input type="hidden" name="service_id" data-modal-field="serviceId">
                <label for="update-service-name">Service name</label>
                <input id="update-service-name" name="name" type="text" minlength="3" maxlength="100"
                    data-modal-field="serviceName" required>
                <label for="update-service-price">Price (RWF)</label>
                <input id="update-service-price" name="price" type="number" min="0" max="99999999.99"
                    step="0.01" data-modal-field="servicePrice" required>
                <label for="update-service-duration">Duration (minutes)</label>
                <input id="update-service-duration" name="duration_minutes" type="number" min="1" max="1440"
                    step="1" data-modal-field="serviceDuration" required>
                <button class="button" type="submit">Save changes</button>
            </form>
        </div>
    </section>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
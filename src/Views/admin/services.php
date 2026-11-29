<?php require APP_ROOT . '/includes/header.php'; ?>
<main class="dashboard admin-page">
    <?php require_once APP_ROOT . '/src/Views/components/modern-side-nav.php'; ?>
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
        <button type="button" id="service-name-filter-trigger" hidden
            data-open-modal="service-name-filter-modal"
            data-filter-by="<?php echo e($filterBy); ?>"
            data-filter-value="<?php echo e($filterValue); ?>"
            data-search="<?php echo e($search); ?>"
            data-sort="<?php echo e($sort); ?>">Open service filter</button>
        <?php if ($filterPromptError !== '' && !$showFilterPrompt): ?>
            <p class="notice notice-error" role="alert"><?php echo e($filterPromptError); ?></p>
        <?php endif; ?>
        <section class="auth-modal<?php echo $showFilterPrompt ? ' visible' : ''; ?>"
            id="service-name-filter-modal" role="dialog" aria-modal="true"
            aria-labelledby="service-name-filter-title"
            aria-hidden="<?php echo $showFilterPrompt ? 'false' : 'true'; ?>" tabindex="-1">
            <div class="auth-modal-content">
                <button class="modal-close" type="button" aria-label="Close service filter dialog"
                    data-close-modal>&times;</button>
                <p class="hero-eyebrow">Admin workspace</p>
                <h2 id="service-name-filter-title">Filter services</h2>
                <?php if ($filterPromptError !== ''): ?>
                    <p class="notice notice-error" role="alert"><?php echo e($filterPromptError); ?></p>
                <?php endif; ?>
                <form method="get" action="">
                    <input type="hidden" name="search" data-modal-field="search" value="<?php echo e($search); ?>">
                    <input type="hidden" name="sort" data-modal-field="sort" value="<?php echo e($sort); ?>">
                    <input type="hidden" name="filter_by" data-modal-field="filterBy"
                        value="<?php echo e($promptFilterBy); ?>">
                    <label for="service-name-filter-value" data-sort-prompt-label>
                        <?php echo e($promptLabels[$sort] ?? 'Filter value'); ?>
                    </label>
                    <input id="service-name-filter-value" name="filter_value" type="search"
                        data-modal-field="filterValue" value="<?php echo e($filterValue); ?>"
                        placeholder="Enter a service name" minlength="1" maxlength="254" required>
                    <button class="button" type="submit">Apply filter</button>
                </form>
            </div>
        </section>
        <div class="live-search-results" data-live-results aria-live="polite">
            <?php if ($filterBy !== ''): ?>
                <p>
                    Filtered by <?php echo e($promptLabels[$filterBy]); ?>:
                    &quot;<?php echo e($filterValue); ?>&quot;.
                    <a href="<?php echo e($clearSortFilterUrl); ?>">Clear sort filter</a>
                </p>
            <?php endif; ?>
            <?php if (!$services): ?>
                <p>No services match this search.</p><?php else: ?>
                <div class="service-list">
                    <?php foreach ($services as $service): ?>
                        <div class="service-row">
                            <form method="post" action="">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="action" value="update_service">
                                <input type="hidden" name="service_id" value="<?php echo e($service['service_id']); ?>">
                                <label for="service-name-<?php echo e($service['service_id']); ?>">Service name</label>
                                <input id="service-name-<?php echo e($service['service_id']); ?>" name="name" type="text"
                                    minlength="3" maxlength="100" value="<?php echo e($service['name']); ?>" required>
                                <label for="service-price-<?php echo e($service['service_id']); ?>">Price (RWF)</label>
                                <input id="service-price-<?php echo e($service['service_id']); ?>" name="price" type="number"
                                    min="0" max="99999999.99" step="0.01" value="<?php echo e($service['price']); ?>" required>
                                <label for="service-duration-<?php echo e($service['service_id']); ?>">Duration
                                    (minutes)</label>
                                <input id="service-duration-<?php echo e($service['service_id']); ?>" name="duration_minutes"
                                    type="number" min="1" max="1440" value="<?php echo e($service['duration_minutes']); ?>"
                                    required>
                                <button class="button" type="submit">Save changes</button>
                            </form>
                            <p>RWF<?php echo e(number_format((float) $service['price'], 0)); ?> ·
                                <?php echo e($service['duration_minutes']); ?> min</p>
                            <form method="post" action=""
                                data-confirm="Delete this service? Services with bookings cannot be deleted.">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="action" value="delete_service">
                                <input type="hidden" name="service_id" value="<?php echo e($service['service_id']); ?>">
                                <button class="button button-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
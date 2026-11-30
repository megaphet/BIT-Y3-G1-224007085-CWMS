<?php require APP_ROOT . '/includes/header.php'; ?>
<main class="dashboard customer-page">
    <?php require APP_ROOT . '/src/Views/components/side-nav.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Customer workspace</span><h1>My vehicles</h1></div>
        <button class="button" type="button" aria-controls="add-vehicle-modal" aria-haspopup="dialog"
            data-open-modal="add-vehicle-modal">Add vehicle</button>
    </div>
    <?php if ($flash): ?><p class="notice notice-<?php echo e($flash['type']); ?>" role="status"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <?php if ($filterPromptError !== '' && !$showFilterPrompt): ?>
        <p class="notice notice-error" role="alert"><?php echo e($filterPromptError); ?></p>
    <?php endif; ?>
    <section>
    </section>
    <section class="auth-modal<?php echo $showVehicleModal ? ' visible' : ''; ?>" id="add-vehicle-modal"
        role="dialog" aria-modal="true" aria-labelledby="add-vehicle-modal-title"
        aria-hidden="<?php echo $showVehicleModal ? 'false' : 'true'; ?>" tabindex="-1">
        <div class="auth-modal-content">
            <button class="modal-close" type="button" aria-label="Close add vehicle dialog"
                data-close-modal>&times;</button>
            <p class="hero-eyebrow">Customer workspace</p>
            <h2 id="add-vehicle-modal-title">Add a vehicle</h2>
            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="action" value="add_vehicle">
                <label for="new-plate-no">Plate number</label>
                <input id="new-plate-no" name="plate_no" type="text" minlength="3" maxlength="20"
                    value="<?php echo e($plate); ?>" required>
                <label for="new-owner-name">Owner name</label>
                <input id="new-owner-name" name="owner_name" type="text" minlength="3" maxlength="100"
                    value="<?php echo e($owner); ?>" autocomplete="name" required>
                <label for="new-vehicle-phone">Phone</label>
                <input id="new-vehicle-phone" name="phone" type="tel" inputmode="tel"
                    pattern="(?=(?:[^0-9]*[0-9]){3})(?:[0-9]|\+|\(|\)|\.|\s|-){3,20}"
                    minlength="3" maxlength="20" value="<?php echo e($phone); ?>" autocomplete="tel" required>
                <label for="new-vehicle-type">Vehicle type</label>
                <select id="new-vehicle-type" name="type" required>
                    <option value="">Select a vehicle type</option>
                    <?php foreach ($vehicleTypes as $typeOption): ?>
                        <option value="<?php echo e($typeOption); ?>"
                            <?php echo $vehicleType === $typeOption ? 'selected' : ''; ?>>
                            <?php echo e($typeOption); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="button" type="submit">Save vehicle</button>
            </form>
        </div>
    </section>
    <section class="auth-modal<?php echo $showUpdateVehicleModal ? ' visible' : ''; ?>" id="update-vehicle-modal"
        role="dialog" aria-modal="true" aria-labelledby="update-vehicle-modal-title"
        aria-hidden="<?php echo $showUpdateVehicleModal ? 'false' : 'true'; ?>" tabindex="-1">
        <div class="auth-modal-content">
            <button class="modal-close" type="button" aria-label="Close update vehicle dialog"
                data-close-modal>&times;</button>
            <p class="hero-eyebrow">Customer workspace</p>
            <h2 id="update-vehicle-modal-title">Update vehicle</h2>
            <?php if ($showUpdateVehicleModal && $error !== ''): ?>
                <p class="notice notice-error" role="alert"><?php echo e($error); ?></p>
            <?php endif; ?>
            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="action" value="update_vehicle">
                <input type="hidden" name="vehicle_id" data-modal-field="vehicleId"
                    value="<?php echo e($editVehicleId ?? ''); ?>">
                <label for="update-plate-no">Plate number</label>
                <input id="update-plate-no" name="plate_no" type="text" minlength="3" maxlength="20"
                    data-modal-field="plateNo" value="<?php echo e($showUpdateVehicleModal ? $plate : ''); ?>" required>
                <label for="update-owner-name">Owner name</label>
                <input id="update-owner-name" name="owner_name" type="text" minlength="3" maxlength="100"
                    data-modal-field="ownerName" value="<?php echo e($showUpdateVehicleModal ? $owner : ''); ?>"
                    autocomplete="name" required>
                <label for="update-vehicle-phone">Phone</label>
                <input id="update-vehicle-phone" name="phone" type="tel" inputmode="tel"
                    pattern="(?=(?:[^0-9]*[0-9]){3})(?:[0-9]|\+|\(|\)|\.|\s|-){3,20}"
                    minlength="3" maxlength="20" data-modal-field="phone"
                    value="<?php echo e($showUpdateVehicleModal ? $phone : ''); ?>" autocomplete="tel" required>
                <label for="update-vehicle-type">Vehicle type</label>
                <select id="update-vehicle-type" name="type" data-modal-field="type" required>
                    <?php foreach ($vehicleTypes as $typeOption): ?>
                        <option value="<?php echo e($typeOption); ?>"
                            <?php echo $showUpdateVehicleModal && $vehicleType === $typeOption ? 'selected' : ''; ?>>
                            <?php echo e($typeOption); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="button" type="submit">Update vehicle</button>
            </form>
        </div>
    </section>
    <section class="panel table-panel">
        <?php if ($type !== ''): ?><p>Showing <?php echo e($type); ?> vehicles. <a href="vehicles.php">Clear type filter</a></p><?php endif; ?>
        <form class="customer-search-sort search-sort-form" method="get" action="" data-live-search
            data-live-target="customer-vehicles-results">
            <div class="search-sort-field">
                <label for="customer-vehicle-search">Search plate, owner, or type</label>
                <input id="customer-vehicle-search" type="search" name="search"
                    value="<?php echo e($search); ?>" minlength="1" maxlength="254" autocomplete="off">
            </div>
            <div class="search-sort-field">
                <label for="customer-vehicle-sort">Sort by</label>
                <select id="customer-vehicle-sort" name="sort"
                    data-sort-prompt-target="customer-vehicle-filter-trigger"
                    data-current-sort="<?php echo e($sort); ?>"
                    data-sort-prompt-preset-name="type">
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Recently added</option>
                    <option value="plate" data-prompt-label="Plate number"
                        data-prompt-placeholder="Enter a plate number"
                        <?php echo $sort === 'plate' ? 'selected' : ''; ?>>Plate number</option>
                    <option value="type" data-prompt-label="Vehicle type"
                        data-prompt-placeholder="Enter a vehicle type"
                        <?php echo $sort === 'type' ? 'selected' : ''; ?>>Vehicle type</option>
                </select>
            </div>
            <?php if ($type !== ''): ?><input type="hidden" name="type" value="<?php echo e($type); ?>"><?php endif; ?>
            <input type="hidden" name="filter_by" value="<?php echo e($filterBy); ?>">
            <input type="hidden" name="filter_value" value="<?php echo e($filterValue); ?>">
            <button class="button" type="button" data-reset-filters>Reset filters</button>
        </form>
    </section>
    <section class="panel table-panel">
        <h2 id="vehicles">Registered vehicles</h2>

        <button type="button" id="customer-vehicle-filter-trigger" hidden
            data-open-modal="customer-vehicle-filter-modal"
            data-filter-by="<?php echo e($filterBy); ?>"
            data-filter-value="<?php echo e($filterValue); ?>"
            data-search="<?php echo e($search); ?>"
            data-sort="<?php echo e($sort); ?>">Open vehicle filter</button>
        <section class="auth-modal<?php echo $showFilterPrompt ? ' visible' : ''; ?>"
            id="customer-vehicle-filter-modal" role="dialog" aria-modal="true"
            aria-labelledby="customer-vehicle-filter-title"
            aria-hidden="<?php echo $showFilterPrompt ? 'false' : 'true'; ?>" tabindex="-1">
            <div class="auth-modal-content">
                <button class="modal-close" type="button" aria-label="Close vehicle filter dialog"
                    data-close-modal>&times;</button>
                <p class="hero-eyebrow">Customer workspace</p>
                <h2 id="customer-vehicle-filter-title">Filter vehicles</h2>
                <?php if ($filterPromptError !== ''): ?>
                    <p class="notice notice-error" role="alert"><?php echo e($filterPromptError); ?></p>
                <?php endif; ?>
                <form method="get" action="">
                    <input type="hidden" name="type" data-modal-field="type"
                        value="<?php echo e($promptFilterBy === 'type' ? '' : $type); ?>">
                    <input type="hidden" name="search" data-modal-field="search" value="<?php echo e($search); ?>">
                    <input type="hidden" name="sort" data-modal-field="sort" value="<?php echo e($sort); ?>">
                    <input type="hidden" name="filter_by" data-modal-field="filterBy"
                        value="<?php echo e($promptFilterBy); ?>">
                    <label for="customer-vehicle-filter-value" data-sort-prompt-label>
                        <?php echo e($promptLabels[$sort] ?? 'Filter value'); ?>
                    </label>
                    <input id="customer-vehicle-filter-value" name="filter_value" type="search"
                        data-modal-field="filterValue" value="<?php echo e($filterValue); ?>"
                        placeholder="Enter a value" minlength="1" maxlength="254" required>
                    <button class="button" type="submit">Apply filter</button>
                </form>
            </div>
        </section>
        <div class="live-search-results" id="customer-vehicles-results" data-live-results aria-live="polite">
            <?php if ($filterBy !== ''): ?>
                <p>
                    Filtered by <?php echo e($promptLabels[$filterBy]); ?>:
                    &quot;<?php echo e($filterValue); ?>&quot;.
                    <a href="<?php echo e($clearSortFilterUrl); ?>">Clear sort filter</a>
                </p>
            <?php endif; ?>
            <?php if (!$vehicles): ?>
                <p><?php echo $search === '' && $type === '' && $filterBy === ''
                    ? 'No vehicles yet. Add one from your dashboard.'
                    : 'No vehicles match these filters.'; ?></p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Plate</th><th>Owner</th><th>Phone</th><th>Type / actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($vehicles as $vehicle): ?>
                                <tr>
                                    <td><?php echo e($vehicle['plate_no']); ?></td>
                                    <td><?php echo e($vehicle['owner_name']); ?></td>
                                    <td><?php echo e($vehicle['phone']); ?></td>
                                    <td>
                                        <div><?php echo e($vehicle['type']); ?></div>
                                        <div class="booking-actions">
                                            <button class="button" type="button"
                                                aria-controls="update-vehicle-modal" aria-haspopup="dialog"
                                                data-open-modal="update-vehicle-modal"
                                                data-vehicle-id="<?php echo e($vehicle['vehicle_id']); ?>"
                                                data-plate-no="<?php echo e($vehicle['plate_no']); ?>"
                                                data-owner-name="<?php echo e($vehicle['owner_name']); ?>"
                                                data-phone="<?php echo e($vehicle['phone']); ?>"
                                                data-type="<?php echo e($vehicle['type']); ?>">Update</button>
                                            <form class="inline-form" method="post" action=""
                                                data-confirm="Delete this vehicle? Vehicles with bookings cannot be deleted.">
                                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                                <input type="hidden" name="action" value="delete_vehicle">
                                                <input type="hidden" name="vehicle_id" value="<?php echo e($vehicle['vehicle_id']); ?>">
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
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>

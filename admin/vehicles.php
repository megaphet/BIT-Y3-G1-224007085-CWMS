<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$search = trim(input_string($_GET, 'search') ?? '');
if ($search !== '' && !valid_text_length($search, 3, 254)) {
    $search = '';
}
$sort = input_string($_GET, 'sort') ?? 'newest';
$sortOptions = [
    'newest' => 'v.vehicle_id DESC',
    'plate' => 'v.plate_no ASC',
    'customer' => 'u.username ASC, v.plate_no ASC',
    'type' => 'v.type ASC, v.plate_no ASC',
];
if (!isset($sortOptions[$sort])) {
    $sort = 'newest';
}
$promptLabels = [
    'customer' => 'Customer name',
    'type' => 'Vehicle type',
    'plate' => 'Plate number',
];
$requestedFilterBy = input_string($_GET, 'filter_by') ?? '';
$filterValue = trim(input_string($_GET, 'filter_value') ?? '');
$filterBy = '';
$filterPromptError = '';
if ($requestedFilterBy !== '') {
    if (!isset($promptLabels[$requestedFilterBy]) || $requestedFilterBy !== $sort) {
        $filterPromptError = 'Choose a matching vehicle sort option.';
    } elseif (!valid_text_length($filterValue, 3, 254)) {
        $filterPromptError = 'Enter at least 3 characters to filter vehicles.';
    } else {
        $filterBy = $requestedFilterBy;
    }
}
if ($filterPromptError !== '') {
    $filterValue = '';
}
$showFilterPrompt = $requestedFilterBy !== '' && isset($promptLabels[$sort]) && $filterBy === '';
$promptFilterBy = $showFilterPrompt ? $sort : $filterBy;
$sql = 'SELECT v.vehicle_id, v.plate_no, v.owner_name, v.phone, v.type, u.username, u.email
        FROM vehicles AS v
        INNER JOIN users AS u ON u.user_id = v.user_id
        WHERE 1 = 1';
$parameters = [];
if ($search !== '') {
    $sql .= ' AND (
        v.plate_no LIKE :plate_search
        OR v.owner_name LIKE :owner_search
        OR v.type LIKE :type_search
        OR u.username LIKE :username_search
        OR u.email LIKE :email_search
    )';
    $like = '%' . $search . '%';
    $parameters = [
        'plate_search' => $like,
        'owner_search' => $like,
        'type_search' => $like,
        'username_search' => $like,
        'email_search' => $like,
    ];
}
if ($filterBy !== '') {
    $filterColumns = [
        'customer' => 'u.username',
        'type' => 'v.type',
        'plate' => 'v.plate_no',
    ];
    $sql .= ' AND ' . $filterColumns[$filterBy] . ' LIKE :sort_filter';
    $parameters['sort_filter'] = '%' . $filterValue . '%';
}
$sql .= ' ORDER BY ' . $sortOptions[$sort];
$vehicleQuery = db()->prepare($sql);
$vehicleQuery->execute($parameters);
$vehicles = $vehicleQuery->fetchAll();
$clearFilterUrl = '?' . http_build_query(['search' => $search, 'sort' => 'newest']);
$title = 'View vehicles';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard admin-page">
    <?php require_once __DIR__ . '/stats-grid.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Admin workspace</span><h1>Registered vehicles</h1></div>
        <a class="button" href="<?php echo e(app_base_path()); ?>admin/dashboard.php">Back to dashboard</a>
    </div>
    <section class="panel table-panel">
        <h2>Vehicles</h2>
        <form method="get" action="" class="admin-search-sort" data-live-search>
            <div class="search-sort-field">
                <label for="vehicle-search">Search plate, owner, type, or customer</label>
                <input id="vehicle-search" type="search" name="search" value="<?php echo e($search); ?>"
                    minlength="3" maxlength="254" autocomplete="off">
            </div>
            <div class="search-sort-field">
                <label for="vehicle-sort">Sort by</label>
                <select id="vehicle-sort" name="sort" data-sort-prompt-target="vehicle-filter-prompt-trigger"
                    data-current-sort="<?php echo e($sort); ?>">
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Recently added</option>
                    <option value="customer" data-prompt-label="Customer name"
                        data-prompt-placeholder="Enter a customer name"
                        <?php echo $sort === 'customer' ? 'selected' : ''; ?>>Customer</option>
                    <option value="type" data-prompt-label="Vehicle type"
                        data-prompt-placeholder="Enter a vehicle type"
                        <?php echo $sort === 'type' ? 'selected' : ''; ?>>Vehicle type</option>
                    <option value="plate" data-prompt-label="Plate number"
                        data-prompt-placeholder="Enter a plate number"
                        <?php echo $sort === 'plate' ? 'selected' : ''; ?>>Plate number</option>
                </select>
            </div>
            <input type="hidden" name="filter_by" value="<?php echo e($filterBy); ?>">
            <input type="hidden" name="filter_value" value="<?php echo e($filterValue); ?>">
            <button class="button" type="submit">Update results</button>
        </form>
        <button type="button" id="vehicle-filter-prompt-trigger" hidden
            data-open-modal="vehicle-filter-prompt-modal"
            data-filter-by="<?php echo e($filterBy); ?>"
            data-filter-value="<?php echo e($filterValue); ?>"
            data-search="<?php echo e($search); ?>"
            data-sort="<?php echo e($sort); ?>">Open vehicle filter</button>
        <section class="auth-modal<?php echo $showFilterPrompt ? ' visible' : ''; ?>"
            id="vehicle-filter-prompt-modal" role="dialog" aria-modal="true"
            aria-labelledby="vehicle-filter-prompt-title"
            aria-hidden="<?php echo $showFilterPrompt ? 'false' : 'true'; ?>" tabindex="-1">
            <div class="auth-modal-content">
                <button class="modal-close" type="button" aria-label="Close vehicle filter dialog"
                    data-close-modal>&times;</button>
                <p class="hero-eyebrow">Admin workspace</p>
                <h2 id="vehicle-filter-prompt-title">Filter vehicles</h2>
                <?php if ($filterPromptError !== ''): ?>
                    <p class="notice notice-error" role="alert"><?php echo e($filterPromptError); ?></p>
                <?php endif; ?>
                <form method="get" action="">
                    <input type="hidden" name="search" data-modal-field="search" value="<?php echo e($search); ?>">
                    <input type="hidden" name="sort" data-modal-field="sort" value="<?php echo e($sort); ?>">
                    <input type="hidden" name="filter_by" data-modal-field="filterBy"
                        value="<?php echo e($promptFilterBy); ?>">
                    <label for="vehicle-filter-value" data-sort-prompt-label>
                        <?php echo e($promptLabels[$sort] ?? 'Filter value'); ?>
                    </label>
                    <input id="vehicle-filter-value" name="filter_value" type="search"
                        data-modal-field="filterValue" value="<?php echo e($filterValue); ?>"
                        placeholder="Enter a value" minlength="3" maxlength="254" required>
                    <button class="button" type="submit">Apply filter</button>
                </form>
            </div>
        </section>
        <?php if ($filterPromptError !== '' && !$showFilterPrompt): ?>
            <p class="notice notice-error" role="alert"><?php echo e($filterPromptError); ?></p>
        <?php endif; ?>
        <div class="live-search-results" data-live-results aria-live="polite">
        <?php if ($filterBy !== ''): ?>
            <p>
                Filtered by <?php echo e($promptLabels[$filterBy]); ?>: &quot;<?php echo e($filterValue); ?>&quot;.
                <a href="<?php echo e($clearFilterUrl); ?>">Clear filter</a>
            </p>
        <?php endif; ?>
        <?php if (!$vehicles): ?><p>No vehicles match these filters.</p><?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Plate</th><th>Owner</th><th>Phone</th><th>Type</th><th>Customer</th><th>Email</th></tr></thead>
                <tbody>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <tr>
                            <td><?php echo e($vehicle['plate_no']); ?></td>
                            <td><?php echo e($vehicle['owner_name']); ?></td>
                            <td><?php echo e($vehicle['phone']); ?></td>
                            <td><?php echo e($vehicle['type']); ?></td>
                            <td><?php echo e($vehicle['username']); ?></td>
                            <td><?php echo e($vehicle['email']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>

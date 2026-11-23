<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$userId = (int) $_SESSION['user_id'];
$username = (string) $_SESSION['username'];
$vehicleTypes = ['Sedan', 'SUV', 'Hatchback', 'Coupe', 'Wagon', 'Van', 'Pickup', 'Truck', 'Motorcycle', 'Bus'];
$plate = '';
$owner = $username;
$phoneQuery = db()->prepare(
    'SELECT phone FROM vehicles WHERE user_id = :user_id ORDER BY vehicle_id DESC LIMIT 1'
);
$phoneQuery->execute(['user_id' => $userId]);
$lastPhone = $phoneQuery->fetchColumn();
$phone = $lastPhone === false ? '' : (string) $lastPhone;
$vehicleType = '';
$error = '';
$showVehicleModal = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = input_string($_POST, 'action') ?? '';
    if ($action !== 'add_vehicle') {
        http_response_code(400);
        $error = 'Unknown action.';
    } else {
        $showVehicleModal = true;
        $plate = strtoupper(trim(input_string($_POST, 'plate_no') ?? ''));
        $owner = trim(input_string($_POST, 'owner_name') ?? '');
        $phone = trim(input_string($_POST, 'phone') ?? '');
        $vehicleType = trim(input_string($_POST, 'type') ?? '');
        if (
            !valid_text_length($plate, 3, 20) || !valid_text_length($owner, 3, 100) ||
            !preg_match('/\A(?=(?:[^0-9]*[0-9]){3})[0-9+().\s-]{3,20}\z/u', $phone) ||
            !in_array($vehicleType, $vehicleTypes, true)
        ) {
            $error = 'Enter a valid plate, owner name, phone number, and vehicle type.';
        } else {
            try {
                $insert = db()->prepare(
                    'INSERT INTO vehicles (user_id, plate_no, owner_name, phone, type)
                     VALUES (:user_id, :plate, :owner, :phone, :type)'
                );
                $insert->execute([
                    'user_id' => $userId,
                    'plate' => $plate,
                    'owner' => $owner,
                    'phone' => $phone,
                    'type' => $vehicleType,
                ]);
                set_flash('Vehicle added to your account.');
                redirect(app_base_path() . 'customer/vehicles.php');
            } catch (PDOException $exception) {
                error_log('Customer vehicle creation failed: ' . $exception->getMessage());
                $sqlState = isset($exception->errorInfo[0]) ? (string) $exception->errorInfo[0] : '';
                if ($sqlState === '23000') {
                    http_response_code(409);
                    $error = 'A vehicle with that plate number is already registered.';
                } else {
                    http_response_code(500);
                    $error = 'We could not add that vehicle. Please try again later.';
                }
            }
        }
    }
}

$type = trim(input_string($_GET, 'type') ?? '');
if ($type !== '' && !valid_text_length($type, 3, 50)) {
    $type = '';
}
$search = trim(input_string($_GET, 'search') ?? '');
if ($search !== '' && !valid_text_length($search, 3, 254)) {
    $search = '';
}
$sort = input_string($_GET, 'sort') ?? 'newest';
$sortOptions = [
    'newest' => 'vehicle_id DESC',
    'plate' => 'plate_no ASC',
    'type' => 'type ASC, plate_no ASC',
];
if (!isset($sortOptions[$sort])) {
    $sort = 'newest';
}
$promptLabels = [
    'plate' => 'Plate number',
    'type' => 'Vehicle type',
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

$sql = 'SELECT vehicle_id, plate_no, owner_name, phone, type
        FROM vehicles
        WHERE user_id = :user_id';
$parameters = ['user_id' => $userId];
if ($type !== '') {
    $sql .= ' AND type = :vehicle_type';
    $parameters['vehicle_type'] = $type;
}
if ($search !== '') {
    $sql .= ' AND (plate_no LIKE :plate_search OR owner_name LIKE :owner_search OR type LIKE :type_search)';
    $like = '%' . $search . '%';
    $parameters['plate_search'] = $like;
    $parameters['owner_search'] = $like;
    $parameters['type_search'] = $like;
}
if ($filterBy !== '') {
    $filterColumns = [
        'plate' => 'plate_no',
        'type' => 'type',
    ];
    $sql .= ' AND ' . $filterColumns[$filterBy] . ' LIKE :sort_filter';
    $parameters['sort_filter'] = '%' . $filterValue . '%';
}
$sql .= ' ORDER BY ' . $sortOptions[$sort];
$vehicleQuery = db()->prepare($sql);
$vehicleQuery->execute($parameters);
$vehicles = $vehicleQuery->fetchAll();
$clearSortFilterUrl = '?' . http_build_query([
    'type' => $type,
    'search' => $search,
    'sort' => 'newest',
]);
$flash = take_flash();

$title = 'My vehicles';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard customer-page">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Customer workspace</span><h1>My vehicles</h1></div>
        <a class="button" href="dashboard.php">Back to dashboard</a>
    </div>
    <?php if ($flash): ?><p class="notice notice-<?php echo e($flash['type']); ?>" role="status"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <?php if ($filterPromptError !== '' && !$showFilterPrompt): ?>
        <p class="notice notice-error" role="alert"><?php echo e($filterPromptError); ?></p>
    <?php endif; ?>
    <section>
        <button class="button" type="button" aria-controls="add-vehicle-modal" aria-haspopup="dialog"
            data-open-modal="add-vehicle-modal">Add vehicle</button>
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
    <section class="panel table-panel">
        <h2 id="vehicles">Registered vehicles</h2>
        <?php if ($type !== ''): ?><p>Showing <?php echo e($type); ?> vehicles. <a href="vehicles.php">Clear type filter</a></p><?php endif; ?>
        <form class="customer-search-sort" method="get" action="" data-live-search
            data-live-target="customer-vehicles-results">
            <div class="search-sort-field">
                <label for="customer-vehicle-search">Search plate, owner, or type</label>
                <input id="customer-vehicle-search" type="search" name="search"
                    value="<?php echo e($search); ?>" minlength="3" maxlength="254" autocomplete="off">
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
            <button class="button" type="submit">Update results</button>
        </form>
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
                        placeholder="Enter a value" minlength="3" maxlength="254" required>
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
                        <thead><tr><th>Plate</th><th>Owner</th><th>Phone</th><th>Type</th></tr></thead>
                        <tbody>
                            <?php foreach ($vehicles as $vehicle): ?>
                                <tr>
                                    <td><?php echo e($vehicle['plate_no']); ?></td>
                                    <td><?php echo e($vehicle['owner_name']); ?></td>
                                    <td><?php echo e($vehicle['phone']); ?></td>
                                    <td><?php echo e($vehicle['type']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>

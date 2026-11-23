<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = input_string($_POST, 'action') ?? '';
    try {
        if ($action === 'add_service' || $action === 'update_service') {
            $serviceId = filter_var(input_string($_POST, 'service_id') ?? '', FILTER_VALIDATE_INT);
            $name = trim(input_string($_POST, 'name') ?? '');
            $price = trim(input_string($_POST, 'price') ?? '');
            $duration = filter_var(input_string($_POST, 'duration_minutes') ?? '', FILTER_VALIDATE_INT);
            $invalidServiceId = $serviceId === false || $serviceId < 1;
            $invalidService = $action === 'update_service' && $invalidServiceId;
            if (
                $invalidService ||
                !valid_text_length($name, 3, 100) ||
                !preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $price) ||
                $duration === false || $duration < 1 || $duration > 1440
            ) {
                $error = 'Enter a service name of at least 3 characters, a non-negative price (up to 2 decimals), and a duration from 1 to 1440 minutes.';
            } elseif ($action === 'add_service') {
                $stmt = db()->prepare(
                    'INSERT INTO services (name, price, duration_minutes) VALUES (:name, :price, :duration)'
                );
                $stmt->execute(['name' => $name, 'price' => $price, 'duration' => $duration]);
                set_flash('Service added.');
                redirect(app_base_path() . 'admin/services.php');
            } else {
                $stmt = db()->prepare(
                    'UPDATE services SET name = :name, price = :price, duration_minutes = :duration WHERE service_id = :id'
                );
                $stmt->execute(['name' => $name, 'price' => $price, 'duration' => $duration, 'id' => $serviceId]);
                if ($stmt->rowCount() === 0) {
                    $check = db()->prepare('SELECT service_id FROM services WHERE service_id = :id');
                    $check->execute(['id' => $serviceId]);
                    if (!$check->fetchColumn()) {
                        $error = 'The service no longer exists.';
                    } else {
                        set_flash('Service updated.');
                        redirect(app_base_path() . 'admin/services.php');
                    }
                } else {
                    set_flash('Service updated.');
                    redirect(app_base_path() . 'admin/services.php');
                }
            }
        } elseif ($action === 'delete_service') {
            $serviceId = filter_var(input_string($_POST, 'service_id') ?? '', FILTER_VALIDATE_INT);
            if ($serviceId === false || $serviceId < 1) {
                $error = 'Select a valid service.';
            } else {
                $check = db()->prepare('SELECT COUNT(*) FROM bookings WHERE service_id = :id');
                $check->execute(['id' => $serviceId]);
                if ((int) $check->fetchColumn() > 0) {
                    $error = 'This service cannot be deleted because it has bookings.';
                } else {
                    $stmt = db()->prepare('DELETE FROM services WHERE service_id = :id');
                    $stmt->execute(['id' => $serviceId]);
                    set_flash($stmt->rowCount() === 1 ? 'Service deleted.' : 'The service no longer exists.');
                    redirect(app_base_path() . 'admin/services.php');
                }
            }
        } else {
            http_response_code(400);
            $error = 'Unknown action.';
        }
    } catch (PDOException $exception) {
        error_log('Admin services operation failed: ' . $exception->getMessage());
        $sqlState = isset($exception->errorInfo[0]) ? (string) $exception->errorInfo[0] : '';
        if ($sqlState === '23000') {
            http_response_code(409);
            $error = 'This service cannot be deleted because it has bookings.';
        } else {
            http_response_code(500);
            $error = 'We could not complete that request. Please try again later.';
        }
    }
}

$search = trim(input_string($_GET, 'search') ?? '');
if ($search !== '' && !valid_text_length($search, 3, 254)) {
    $search = '';
}
$sort = input_string($_GET, 'sort') ?? 'name';
$sortOptions = [
    'name' => 'name ASC',
    'price_asc' => 'price ASC, name ASC',
    'price_desc' => 'price DESC, name ASC',
];
if (!isset($sortOptions[$sort])) {
    $sort = 'name';
}
$promptLabels = ['name' => 'Service name'];
$requestedFilterBy = input_string($_GET, 'filter_by') ?? '';
$filterValue = trim(input_string($_GET, 'filter_value') ?? '');
$filterBy = '';
$filterPromptError = '';
if ($requestedFilterBy !== '') {
    if (!isset($promptLabels[$requestedFilterBy]) || $requestedFilterBy !== $sort) {
        $filterPromptError = 'Choose a matching service sort option.';
    } elseif (!valid_text_length($filterValue, 3, 254)) {
        $filterPromptError = 'Enter at least 3 characters to filter services.';
    } else {
        $filterBy = $requestedFilterBy;
    }
}
if ($filterPromptError !== '') {
    $filterValue = '';
}
$showFilterPrompt = $requestedFilterBy !== '' && isset($promptLabels[$sort]) && $filterBy === '';
$promptFilterBy = $showFilterPrompt ? $sort : $filterBy;
$sql = 'SELECT service_id, name, price, duration_minutes FROM services WHERE 1 = 1';
$parameters = [];
if ($search !== '') {
    $sql .= ' AND name LIKE :search';
    $parameters['search'] = '%' . $search . '%';
}
if ($filterBy !== '') {
    $sql .= ' AND name LIKE :sort_filter';
    $parameters['sort_filter'] = '%' . $filterValue . '%';
}
$sql .= ' ORDER BY ' . $sortOptions[$sort];
$serviceQuery = db()->prepare($sql);
$serviceQuery->execute($parameters);
$services = $serviceQuery->fetchAll();
$searchSortConfig = [
    'search_id' => 'service-search',
    'search_label' => 'Search by name',
    'sort_id' => 'service-sort',
    'sort_options' => [
        'name' => 'Name',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ],
    'sort_prompt_target' => 'service-name-filter-trigger',
    'sort_prompt_options' => [
        'name' => [
            'label' => 'Service name',
            'placeholder' => 'Enter a service name',
        ],
    ],
];
$clearSortFilterUrl = '?' . http_build_query(['search' => $search, 'sort' => 'name']);
$flash = take_flash();
$title = 'Manage services';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard admin-page">
    <?php require_once __DIR__ . '/stats-grid.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Admin workspace</span>
            <h1>Manage services</h1>
        </div>
        <a class="button" href="<?php echo e(app_base_path()); ?>admin/dashboard.php">Back to dashboard</a>
    </div>
    <?php if ($flash): ?>
        <p class="notice notice-success"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <section>
        <button class="button" type="button" aria-controls="add-service-modal" aria-haspopup="dialog"
            data-open-modal="add-service-modal">Add service</button>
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
        <h2>Services</h2>
        <?php require __DIR__ . '/includes/search-sort.php'; ?>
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
                        placeholder="Enter a service name" minlength="3" maxlength="254" required>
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
<?php require __DIR__ . '/../includes/footer.php'; ?>
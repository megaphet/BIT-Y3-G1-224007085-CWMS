<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = input_string($_POST, 'action') ?? '';
    try {
        if ($action === 'add_customer' || $action === 'update_customer') {
            $customerId = filter_var(input_string($_POST, 'customer_id') ?? '', FILTER_VALIDATE_INT);
            $username = trim(input_string($_POST, 'username') ?? '');
            $email = trim(input_string($_POST, 'email') ?? '');
            $passwordInput = input_string($_POST, 'password');
            $password = $passwordInput ?? '';
            $invalidCustomerId = $customerId === false || $customerId < 1;
            $invalidPassword = $action === 'add_customer'
                ? $passwordInput === null || !is_valid_password($password)
                : $passwordInput === null || ($password !== '' && !is_valid_password($password));
            $invalidCustomer = $action === 'update_customer' && $invalidCustomerId;
            if (
                $invalidCustomer ||
                !preg_match('/\A[a-zA-Z0-9_]{3,50}\z/', $username) ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 ||
                $invalidPassword
            ) {
                $error = 'Enter a valid username and email. Passwords need 8+ characters, an uppercase letter, a number, and a symbol.';
            } elseif ($action === 'add_customer') {
                $stmt = db()->prepare(
                    'INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :password_hash, \'customer\')'
                );
                $stmt->execute([
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                set_flash('Customer account created.');
                redirect(app_base_path() . 'admin/customers.php');
            } else {
                $customerCheck = db()->prepare('SELECT user_id FROM users WHERE user_id = :id AND role = \'customer\'');
                $customerCheck->execute(['id' => $customerId]);
                if (!$customerCheck->fetch()) {
                    $error = 'The customer no longer exists.';
                } elseif ($password === '') {
                    $stmt = db()->prepare(
                        'UPDATE users SET username = :username, email = :email WHERE user_id = :id AND role = \'customer\''
                    );
                    $stmt->execute(['username' => $username, 'email' => $email, 'id' => $customerId]);
                    set_flash('Customer updated.');
                    redirect(app_base_path() . 'admin/customers.php');
                } else {
                    $stmt = db()->prepare(
                        'UPDATE users SET username = :username, email = :email, password_hash = :password_hash WHERE user_id = :id AND role = \'customer\''
                    );
                    $stmt->execute([
                        'username' => $username,
                        'email' => $email,
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'id' => $customerId,
                    ]);
                    set_flash('Customer updated.');
                    redirect(app_base_path() . 'admin/customers.php');
                }
            }
        } elseif ($action === 'delete_customer') {
            $customerId = filter_var(input_string($_POST, 'customer_id') ?? '', FILTER_VALIDATE_INT);
            if ($customerId === false || $customerId < 1) {
                $error = 'Select a valid customer.';
            } else {
                $pdo = db();
                $pdo->beginTransaction();
                $lock = $pdo->prepare('SELECT user_id FROM users WHERE user_id = :id AND role = \'customer\' FOR UPDATE');
                $lock->execute(['id' => $customerId]);
                if (!$lock->fetch()) {
                    $pdo->rollBack();
                    $error = 'The customer no longer exists.';
                } else {
                    $vehicleCheck = $pdo->prepare('SELECT COUNT(*) FROM vehicles WHERE user_id = :id');
                    $vehicleCheck->execute(['id' => $customerId]);
                    if ((int) $vehicleCheck->fetchColumn() > 0) {
                        $pdo->rollBack();
                        $error = 'This customer cannot be deleted while they have vehicles or bookings.';
                    } else {
                        $delete = $pdo->prepare('DELETE FROM users WHERE user_id = :id AND role = \'customer\'');
                        $delete->execute(['id' => $customerId]);
                        $pdo->commit();
                        set_flash('Customer deleted.');
                        redirect(app_base_path() . 'admin/customers.php');
                    }
                }
            }
        } else {
            http_response_code(400);
            $error = 'Unknown action.';
        }
    } catch (PDOException $exception) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Admin customers operation failed: ' . $exception->getMessage());
        $sqlState = isset($exception->errorInfo[0]) ? (string) $exception->errorInfo[0] : '';
        if ($sqlState === '23000') {
            http_response_code(409);
            $error = 'That username or email is already in use.';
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
$sort = input_string($_GET, 'sort') ?? 'created';
$sortOptions = [
    'created' => 'u.created_at DESC, u.user_id DESC',
    'bookings' => 'booking_count DESC, u.created_at DESC',
    'revenue' => 'completed_revenue DESC, u.created_at DESC',
];
if (!isset($sortOptions[$sort])) {
    $sort = 'created';
}
$sql = 'SELECT u.user_id, u.username, u.email, u.created_at,
               COUNT(DISTINCT b.booking_id) AS booking_count,
               COUNT(DISTINCT v.vehicle_id) AS vehicle_count,
               COALESCE(SUM(CASE WHEN b.status = \'completed\' THEN b.amount ELSE 0 END), 0) AS completed_revenue
        FROM users AS u
        LEFT JOIN vehicles AS v ON v.user_id = u.user_id
        LEFT JOIN bookings AS b ON b.vehicle_id = v.vehicle_id
        WHERE u.role = \'customer\'';
$parameters = [];
if ($search !== '') {
    $sql .= ' AND (u.username LIKE :username_search OR u.email LIKE :email_search)';
    $like = '%' . $search . '%';
    $parameters['username_search'] = $like;
    $parameters['email_search'] = $like;
}
$sql .= ' GROUP BY u.user_id, u.username, u.email, u.created_at ORDER BY ' . $sortOptions[$sort];
$customerQuery = db()->prepare($sql);
$customerQuery->execute($parameters);
$customers = $customerQuery->fetchAll();
$searchSortConfig = [
    'search_id' => 'customer-search',
    'search_label' => 'Search username or email',
    'sort_id' => 'customer-sort',
    'sort_options' => [
        'created' => 'Recently joined',
        'bookings' => 'Most bookings',
        'revenue' => 'Completed revenue',
    ],
];
$flash = take_flash();
$title = 'Manage customers';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard admin-page">
    <?php require_once __DIR__ . '/stats-grid.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Admin workspace</span>
            <h1>Manage customers</h1>
        </div>
        <a class="button" href="<?php echo e(app_base_path()); ?>admin/dashboard.php">Back to dashboard</a>
    </div>
    <?php if ($flash): ?>
        <p class="notice notice-success"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <section>
        <button class="button" type="button" aria-controls="add-customer-modal" aria-haspopup="dialog"
            data-open-modal="add-customer-modal">Add customer</button>
        <section class="auth-modal" id="add-customer-modal" role="dialog" aria-modal="true"
            aria-labelledby="add-customer-modal-title" aria-hidden="true" tabindex="-1">
            <div class="auth-modal-content">
                <button class="modal-close" type="button" aria-label="Close add customer dialog"
                    data-close-modal>&times;</button>
                <p class="hero-eyebrow">Admin workspace</p>
                <h2 id="add-customer-modal-title">Add a customer</h2>
                <form method="post" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="action" value="add_customer">
                    <label for="new-username">Username</label><input id="new-username" name="username" type="text"
                        minlength="3" maxlength="50" required>
                    <label for="new-email">Email</label><input id="new-email" name="email" type="email" minlength="3"
                        maxlength="254" required>
                    <label for="new-password">Temporary password (8+ characters, uppercase, number, and
                        symbol)</label><input id="new-password" name="password" type="password" minlength="8"
                        pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).{8,}"
                        title="Use at least 8 characters, including an uppercase letter, a number, and a symbol."
                        required>
                    <button class="button" type="submit">Create customer</button>
                </form>
            </div>
        </section>
    </section>
    <section class="panel table-panel">
        <h2>Customer accounts</h2>
        <?php require __DIR__ . '/includes/search-sort.php'; ?>
        <div class="live-search-results" data-live-results aria-live="polite">
            <?php if (!$customers): ?>
                <p>No customers match this search.</p><?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Vehicles</th>
                                <th>Bookings</th>
                                <th>Joined</th>
                                <th>Completed revenue</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer):
                                $joinedDate = new DateTimeImmutable($customer['created_at']); ?>
                                <tr>
                                    <td><?php echo e($customer['username']); ?><br><?php echo e($customer['email']); ?></td>
                                    <td><?php echo e($customer['vehicle_count']); ?></td>
                                    <td><?php echo e($customer['booking_count']); ?></td>
                                    <td><?php echo e($joinedDate->format('M j, Y')); ?></td>
                                    <td>RWF<?php echo e(number_format((float) $customer['completed_revenue'], 0)); ?></td>
                                    <td>
                                        <div class="booking-actions">
                                            <button class="button" type="button" aria-controls="update-customer-modal"
                                                aria-haspopup="dialog" data-open-modal="update-customer-modal"
                                                data-customer-id="<?php echo e($customer['user_id']); ?>"
                                                data-customer-username="<?php echo e($customer['username']); ?>"
                                                data-customer-email="<?php echo e($customer['email']); ?>"
                                                data-customer-password="">
                                                Update
                                            </button>
                                            <form class="inline-form" method="post" action=""
                                                data-confirm="Delete this customer account? Accounts with vehicles or bookings cannot be deleted.">
                                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                                <input type="hidden" name="action" value="delete_customer">
                                                <input type="hidden" name="customer_id"
                                                    value="<?php echo e($customer['user_id']); ?>">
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
    <section class="auth-modal" id="update-customer-modal" role="dialog" aria-modal="true"
        aria-labelledby="update-customer-modal-title" aria-hidden="true" tabindex="-1">
        <div class="auth-modal-content">
            <button class="modal-close" type="button" aria-label="Close update customer dialog"
                data-close-modal>&times;</button>
            <p class="hero-eyebrow">Admin workspace</p>
            <h2 id="update-customer-modal-title">Update customer account</h2>
            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="action" value="update_customer">
                <input type="hidden" name="customer_id" data-modal-field="customerId">
                <label for="update-customer-username">Username</label>
                <input id="update-customer-username" name="username" type="text" minlength="3" maxlength="50"
                    data-modal-field="customerUsername" required>
                <label for="update-customer-email">Email</label>
                <input id="update-customer-email" name="email" type="email" minlength="3" maxlength="254"
                    data-modal-field="customerEmail" required>
                <label for="update-customer-password">New password (optional)</label>
                <input id="update-customer-password" name="password" type="password" minlength="8"
                    pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).{8,}"
                    title="Use at least 8 characters, including an uppercase letter, a number, and a symbol."
                    data-modal-field="customerPassword">
                <button class="button" type="submit">Save changes</button>
            </form>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
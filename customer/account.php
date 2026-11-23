<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$userId = (int) $_SESSION['user_id'];
$accountQuery = db()->prepare(
    'SELECT username, email, password_hash FROM users WHERE user_id = :user_id AND role = \'customer\''
);
$accountQuery->execute(['user_id' => $userId]);
$account = $accountQuery->fetch();
if (!$account) {
    http_response_code(404);
    exit('Your customer account could not be found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $usernameInput = input_string($_POST, 'username');
    $emailInput = input_string($_POST, 'email');
    $currentPasswordInput = input_string($_POST, 'current_password');
    $newPasswordInput = input_string($_POST, 'new_password');
    $confirmationInput = input_string($_POST, 'confirm_password');
    $username = trim($usernameInput ?? '');
    $email = trim($emailInput ?? '');
    $currentPassword = $currentPasswordInput ?? '';
    $newPassword = $newPasswordInput ?? '';
    $confirmation = $confirmationInput ?? '';

    if (
        $usernameInput === null || $emailInput === null || $currentPasswordInput === null ||
        $newPasswordInput === null || $confirmationInput === null
    ) {
        $error = 'Enter text in each account field.';
    } elseif ($currentPassword !== '' && preg_match('/\A.{3,}\z/us', $currentPassword) !== 1) {
        $error = 'Enter at least 3 characters for your current password.';
    } elseif (!preg_match('/\A[a-zA-Z0-9_]{3,50}\z/', $username)) {
        $error = 'Username must be 3–50 characters using only letters, numbers, and underscores.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $error = 'Enter a valid email address.';
    } elseif ($newPassword !== '' && !is_valid_password($newPassword)) {
        $error = 'Use at least 8 characters, including an uppercase letter, a number, and a symbol.';
    } elseif ($newPassword !== $confirmation) {
        $error = 'The new passwords do not match.';
    } elseif ($newPassword !== '' && !password_verify($currentPassword, $account['password_hash'])) {
        $error = 'Enter your current password to change it.';
    } elseif (
        $username === $account['username'] &&
        $email === $account['email'] &&
        $newPassword === ''
    ) {
        $error = 'Make a change before saving your account.';
    } else {
        try {
            if ($newPassword === '') {
                $update = db()->prepare(
                    'UPDATE users SET username = :username, email = :email
                     WHERE user_id = :user_id AND role = \'customer\''
                );
                $update->execute([
                    'username' => $username,
                    'email' => $email,
                    'user_id' => $userId,
                ]);
            } else {
                $update = db()->prepare(
                    'UPDATE users SET username = :username, email = :email, password_hash = :password_hash
                     WHERE user_id = :user_id AND role = \'customer\''
                );
                $update->execute([
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'user_id' => $userId,
                ]);
                session_regenerate_id(true);
            }
            $_SESSION['username'] = $username;
            set_flash('Your account details have been updated.');
            redirect(app_base_path() . 'customer/account.php');
        } catch (PDOException $exception) {
            error_log('Customer account update failed: ' . $exception->getMessage());
            $sqlState = isset($exception->errorInfo[0]) ? (string) $exception->errorInfo[0] : '';
            if ($sqlState === '23000') {
                http_response_code(409);
                $error = 'That username or email is already in use.';
            } else {
                http_response_code(500);
                $error = 'We could not update your account right now. Please try again later.';
            }
        }
    }

    $account['username'] = $username;
    $account['email'] = $email;
}

$flash = take_flash();
$title = 'My account';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard customer-page">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Customer workspace</span><h1>My account</h1></div>
        <p>Update your profile and password.</p>
    </div>
    <?php if ($flash): ?><p class="notice notice-<?php echo e($flash['type']); ?>" role="status"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <section class="panel account-panel">
        <h2>Profile details</h2>
        <form method="post" action="">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" autocomplete="username" minlength="3" maxlength="50" value="<?php echo e($account['username']); ?>" required>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="email" minlength="3" maxlength="254" value="<?php echo e($account['email']); ?>" required>
            <h2 class="account-password-heading">Change password</h2>
            <p class="account-help">Leave these fields blank to keep your current password.</p>
            <label for="current-password">Current password</label>
            <input id="current-password" name="current_password" type="password" autocomplete="current-password" minlength="3">
            <label for="new-password">New password</label>
            <input id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="8" pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).{8,}" title="Use at least 8 characters, including an uppercase letter, a number, and a symbol.">
            <label for="confirm-password">Confirm new password</label>
            <input id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8">
            <button class="button" type="submit">Save changes</button>
        </form>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>

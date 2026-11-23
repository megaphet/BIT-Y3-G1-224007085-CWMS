<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

if (isset($_SESSION['user_id'])) {
    redirect(dashboard_url());
}

$error = '';
$username = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim(input_string($_POST, 'username') ?? '');
    $email = trim(input_string($_POST, 'email') ?? '');
    $password = input_string($_POST, 'password');
    $confirmation = input_string($_POST, 'confirm_password');

    if (!preg_match('/\A[a-zA-Z0-9_]{3,50}\z/', $username)) {
        $error = 'Username must be 3–50 characters using only letters, numbers, and underscores.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $error = 'Enter a valid email address.';
    } elseif ($password === null || !is_valid_password($password)) {
        $error = 'Use at least 8 characters, including an uppercase letter, a number, and a symbol.';
    } elseif ($confirmation === null || $password !== $confirmation) {
        $error = 'The passwords do not match.';
    } else {
        try {
            $stmt = db()->prepare(
                'INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :password_hash, \'customer\')'
            );
            $stmt->execute([
                'username' => $username,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            set_flash('Your account is ready. Sign in to book a wash.');
            if (input_string($_POST, 'source') === 'home-modal') {
                redirect(app_base_path() . '?auth=login#auth-modal');
            }
            redirect(app_base_path() . 'auth/login.php');
        } catch (PDOException $exception) {
            error_log('Customer registration failed: ' . $exception->getMessage());
            $sqlState = isset($exception->errorInfo[0]) ? (string) $exception->errorInfo[0] : '';
            if ($sqlState === '23000') {
                $error = 'That username or email is already registered.';
            } else {
                http_response_code(500);
                $error = 'We could not create your account right now. Please try again later.';
            }
        }
    }
}

if ($error !== '' && input_string($_POST, 'source') === 'home-modal') {
    set_flash($error, 'error');
    http_response_code(303);
    redirect(app_base_path() . '?auth=register#auth-modal');
}

$title = 'Create account';
require __DIR__ . '/../includes/header.php';
?>
<main class="auth-page">
    <form class="panel auth-form" method="post" action="">
        <span class="hero-eyebrow">Join us</span>
        <h1>Create a customer account</h1>
        <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <label for="username">Username</label>
        <input id="username" name="username" type="text" autocomplete="username" minlength="3" maxlength="50" value="<?php echo e($username); ?>" required>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" minlength="3" maxlength="254" value="<?php echo e($email); ?>" required>
        <label for="password">Password (8+ characters, uppercase, number, and symbol)</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).{8,}" title="Use at least 8 characters, including an uppercase letter, a number, and a symbol." required>
        <label for="confirm-password">Confirm password</label>
        <input id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" required>
        <button class="button" type="submit">Create account</button>
        <p>Already registered? <a href="<?php echo e(app_base_path()); ?>auth/login.php">Sign in</a>.</p>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

if (isset($_SESSION['user_id'])) {
    redirect(dashboard_url());
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim(input_string($_POST, 'username') ?? '');
    $password = input_string($_POST, 'password') ?? '';

    if (!valid_text_length($username, 3, 254) || preg_match('/\A.{3,}\z/us', $password) !== 1) {
        $error = 'Enter your username or email and password.';
    } else {
        $stmt = db()->prepare(
            'SELECT user_id, username, password_hash, role FROM users WHERE username = :username OR email = :email LIMIT 1'
        );
        $stmt->execute(['username' => $username, 'email' => $username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION = [
                'user_id' => (int) $user['user_id'],
                'username' => $user['username'],
                'role' => $user['role'],
                'csrf_token' => bin2hex(random_bytes(32)),
            ];
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $update = db()->prepare('UPDATE users SET password_hash = :hash WHERE user_id = :id');
                $update->execute([
                    'hash' => password_hash($password, PASSWORD_DEFAULT),
                    'id' => $user['user_id'],
                ]);
            }
            redirect(dashboard_url());
        }
        $error = 'Invalid username/email or password.';
    }
}

if ($error !== '' && input_string($_POST, 'source') === 'home-modal') {
    set_flash($error, 'error');
    redirect(app_base_path() . '?auth=login#auth-modal');
}

$flash = take_flash();
$title = 'Sign in';
require __DIR__ . '/../includes/header.php';
?>
<main class="auth-page">
    <form class="panel auth-form" method="post" action="">
        <span class="hero-eyebrow">Welcome back</span>
        <h1>Sign in</h1>
        <?php if ($flash): ?><p class="notice notice-success"><?php echo e($flash['message']); ?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <label for="username">Username or email</label>
        <input id="username" name="username" type="text" autocomplete="username" minlength="3" maxlength="254" value="<?php echo e($username); ?>" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" minlength="3" required>
        <button class="button" type="submit">Sign in</button>
        <p>New here? <a href="<?php echo e(app_base_path()); ?>auth/register.php">Create a customer account</a>.</p>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/queries.php';

$title = 'Car Wash Management System';
$services = getServices();
$authRequest = input_string($_GET, 'auth') ?? '';
$authForm = $authRequest === 'register' ? 'register' : 'login';
$openAuthModal = in_array($authRequest, ['login', 'register'], true);
$authFlash = take_flash();
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-content">
        <div class="hero-text">
            <span class="hero-eyebrow">A better kind of clean</span>
            <h1>Car care, made simple.</h1>
            <p>Choose your wash, book a time that works, and keep every vehicle and appointment in one place.</p>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a class="button" href="<?php echo e(dashboard_url()); ?>">Open your dashboard</a>
            <?php else: ?>
                <button class="hero-button button modal-button" type="button" data-open-auth>Open Workspace</button>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php if (!isset($_SESSION['user_id'])): ?>
    <section
        class="auth-modal<?php echo $openAuthModal ? ' visible' : ''; ?>"
        id="auth-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="auth-modal-title"
        aria-hidden="<?php echo $openAuthModal ? 'false' : 'true'; ?>"
        data-initial-form="<?php echo e($authForm); ?>"
        tabindex="-1"
    >
        <div class="auth-modal-content">
            <button class="modal-close" type="button" aria-label="Close sign-in dialog" data-close-auth>&times;</button>
            <p class="hero-eyebrow">Car Wash Management System</p>
            <h2 id="auth-modal-title">Your account</h2>
            <?php if ($authForm === 'login' && $authFlash): ?>
                <p class="notice notice-<?php echo e($authFlash['type']); ?>" role="status"><?php echo e($authFlash['message']); ?></p>
            <?php endif; ?>
            <form class="auth-form login-form" method="post" action="<?php echo e(app_base_path()); ?>auth/login.php" <?php echo $authForm === 'login' ? '' : 'hidden'; ?>>
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="source" value="home-modal">
                <label for="modal-username">Username or email</label>
                <input id="modal-username" name="username" type="text" autocomplete="username" minlength="3" maxlength="254" required>
                <label for="modal-password">Password</label>
                <input id="modal-password" name="password" type="password" autocomplete="current-password" minlength="3" required>
                <button class="button modal-button" type="submit">Sign in</button>
                <p>Don't have an account?</p>
                <button class="modal-link" type="button" data-show-auth="register">Create a customer account</button>
            </form>
            <?php if ($authForm === 'register' && $authFlash): ?>
                <p class="notice notice-<?php echo e($authFlash['type']); ?>" role="status"><?php echo e($authFlash['message']); ?></p>
            <?php endif; ?>
            <form class="auth-form register-form" method="post" action="<?php echo e(app_base_path()); ?>auth/register.php" <?php echo $authForm === 'register' ? '' : 'hidden'; ?>>
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="source" value="home-modal">
                <label for="modal-new-username">Username</label>
                <input id="modal-new-username" name="username" type="text" autocomplete="username" minlength="3" maxlength="50" required>
                <label for="modal-email">Email</label>
                <input id="modal-email" name="email" type="email" autocomplete="email" minlength="3" maxlength="254" required>
                <label for="modal-new-password">Password</label>
                <input id="modal-new-password" name="password" type="password" autocomplete="new-password" minlength="8" pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).{8,}" title="Use at least 8 characters, including an uppercase letter, a number, and a symbol." required>
                <label for="modal-confirm-password">Confirm password</label>
                <input id="modal-confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" required>
                <button class="button modal-button" type="submit">Create account</button>
                <p>Already have an account?</p>
                <button class="modal-link" type="button" data-show-auth="login">Sign in</button>
            </form>
        </div>
    </section>
<?php endif; ?>
<section class="services" id="services">
    <div class="section-heading">
        <span class="hero-eyebrow">Our services</span>
        <h2>Find the right wash for your vehicle</h2>
    </div>
    <?php if (!$services): ?>
        <p>No services are currently available. Please check back soon.</p>
    <?php else: ?>
        <?php foreach ($services as $service): ?>
            <?php include __DIR__ . '/includes/service-card.php'; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

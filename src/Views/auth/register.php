<?php require APP_ROOT . '/includes/header.php'; ?>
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
<?php require APP_ROOT . '/includes/footer.php'; ?>

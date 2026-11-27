<?php require APP_ROOT . '/includes/header.php'; ?>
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
<?php require APP_ROOT . '/includes/footer.php'; ?>

<?php require APP_ROOT . '/includes/header.php'; ?>
<main class="dashboard customer-page">
    <?php require APP_ROOT . '/src/Views/components/modern-side-nav.php'; ?>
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
<?php require APP_ROOT . '/includes/footer.php'; ?>

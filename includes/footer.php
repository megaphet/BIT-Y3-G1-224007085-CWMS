</div>
<div class="toast-region" data-toast-region role="region" aria-label="Notifications"></div>
<footer class="site-footer">
    <script src="<?php echo e(app_base_path()); ?>js/app.js" defer></script>
    <?php if ($isAdminPage || $isCustomerPage): ?>
        <script src="<?php echo e(app_base_path()); ?>js/modern-side-nav.js" defer></script>
    <?php endif; ?>
    <div class="footer-brand">
        <span class="footer-mark" aria-hidden="true"></span>
        <strong>Car Wash Management System</strong>
    </div>
    <p>&copy; <?php echo date("Y"); ?> Car Wash Management System. All rights reserved.</p>
</footer>
</body>
</html>
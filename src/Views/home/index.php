<?php require APP_ROOT . '/includes/header.php'; ?>
<section class="hero">
    <div class="hero-content">
        <div class="hero-text">
            <span class="hero-eyebrow">A better kind of clean</span>
            <h1>Car care, made simple.</h1>
            <p>Choose your wash, book a time that works, and keep every vehicle and appointment in one place.</p>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a class="button" href="<?php echo e(dashboard_url()); ?>">Open your dashboard</a>
            <?php else: ?>
                <button class="hero-button button modal-button" type="button" data-open-auth>Get Started</button>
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
            <?php if ($authForm === 'login' && $authFlash): ?>
                <p class="notice notice-<?php echo e($authFlash['type']); ?>" role="status"><?php echo e($authFlash['message']); ?></p>
            <?php endif; ?>
            <form class="auth-form login-form" method="post" action="<?php echo e(app_base_path()); ?>auth/login.php" <?php echo $authForm === 'login' ? '' : 'hidden'; ?>>
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="source" value="home-modal">
                <input type="hidden" name="booking_service_id" value="<?php echo e($bookingServiceId ?? ''); ?>">
                <p class="booking-login-message" data-booking-login-message
                    <?php echo $bookingServiceId !== null ? '' : 'hidden'; ?>>
                    You will need to log into your account to book a service.
                </p>
                <label for="modal-username">Username or email</label>
                <input id="modal-username" name="username" type="text" autocomplete="username" minlength="3" maxlength="254" value="<?php echo e($authFlash['old_input']['username'] ?? ''); ?>" required>
                <label for="modal-password">Password</label>
                <input id="modal-password" name="password" type="password" autocomplete="current-password" minlength="3" value="<?php echo e($authFlash['old_input']['password'] ?? ''); ?>" required>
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
                <input id="modal-new-username" name="username" type="text" autocomplete="username" minlength="3" maxlength="50" value="<?php echo e($authFlash['old_input']['username'] ?? ''); ?>" required>
                <label for="modal-email">Email</label>
                <input id="modal-email" name="email" type="email" autocomplete="email" minlength="3" maxlength="254" value="<?php echo e($authFlash['old_input']['email'] ?? ''); ?>" required>
                <label for="modal-new-password">Password</label>
                <input id="modal-new-password" name="password" type="password" autocomplete="new-password" minlength="8" pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).{8,}" title="Use at least 8 characters, including an uppercase letter, a number, and a symbol." value="<?php echo e($authFlash['old_input']['password'] ?? ''); ?>" required>
                <label for="modal-confirm-password">Confirm password</label>
                <input id="modal-confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" value="<?php echo e($authFlash['old_input']['confirm_password'] ?? ''); ?>" required>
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
    <div class="service-search-form panel">
        <form class="customer-search-sort search-sort-form" method="get" action=""
            data-service-search data-api-url="<?php echo e(app_base_path()); ?>api/services.php"
            data-results-id="service-search-results" data-status-id="service-search-status">
            <div class="search-sort-field">
                <label for="service-search">Search services</label>
                <input id="service-search" name="q" type="search" value="<?php echo e($serviceSearch); ?>"
                    minlength="1" maxlength="100" autocomplete="off">
            </div>
            <div class="search-sort-field">
                <label for="service-sort">Sort services</label>
                <select id="service-sort" name="sort">
                    <option value="price_asc" <?php echo $serviceSort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to high</option>
                    <option value="price_desc" <?php echo $serviceSort === 'price_desc' ? 'selected' : ''; ?>>Price: High to low</option>
                    <option value="duration_asc" <?php echo $serviceSort === 'duration_asc' ? 'selected' : ''; ?>>Duration: Shortest first</option>
                    <option value="duration_desc" <?php echo $serviceSort === 'duration_desc' ? 'selected' : ''; ?>>Duration: Longest first</option>
                    <option value="maturity_asc" <?php echo $serviceSort === 'maturity_asc' ? 'selected' : ''; ?>>When added: Oldest first</option>
                    <option value="maturity_desc" <?php echo $serviceSort === 'maturity_desc' ? 'selected' : ''; ?>>When added: Newest first</option>
                </select>
            </div>
            <button class="button" type="button" data-reset-filters>Reset filters</button>
        </form>
    </div>
    <?php if ($serviceSearchError !== ''): ?>
        <p class="notice notice-error service-search-error" role="alert"><?php echo e($serviceSearchError); ?></p>
    <?php endif; ?>
    <p class="service-search-status" id="service-search-status" role="status" aria-live="polite"></p>
    <div class="service-search-results" id="service-search-results" data-service-results>
        <?php if (!$services): ?>
            <p>No services match that search. Please check back soon.</p>
        <?php else: ?>
            <?php foreach ($services as $service): ?>
                <?php include APP_ROOT . '/src/Views/components/service-card.php'; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>

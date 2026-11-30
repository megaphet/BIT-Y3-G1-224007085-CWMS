<?php
require_once __DIR__ . '/auth.php';
$title = $title ?? 'Car Wash Management System';
$basePath = app_base_path();
$isAdminPage = strpos(str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? '')), '/admin/') !== false;
$isCustomerPage = strpos(str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? '')), '/customer/') !== false;
$isHomePage = basename(str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? ''))) === 'index.php';
$bodyClass = $isAdminPage ? 'admin-layout' : ($isCustomerPage ? 'customer-layout' : ($isHomePage ? 'home-layout' : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($title); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo e($basePath); ?>src/Views/favicon/icon.svg">
    <link rel="stylesheet" href="<?php echo e($basePath); ?>css/styles.css">
    <?php if ($isAdminPage || $isCustomerPage): ?>
        <link rel="stylesheet" href="<?php echo e($basePath); ?>css/side-nav.css">
    <?php endif; ?>
</head>
<body<?php echo $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : ''; ?>>
    <header>
        <div class="logo">
            <img class="logo-icon" src="<?php echo e($basePath); ?>src/Views/favicon/icon.svg" alt="CWMS">
            <h1><a href="<?php echo e($basePath); ?>">Car Wash Management System</a></h1>
        </div>
        <nav>
            <ul>
                <li><a class="nav-button" href="<?php echo e($basePath); ?>">Home</a></li>
                <li><a class="nav-button" href="<?php echo e($basePath); ?>#services">Services</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a class="nav-button" href="<?php echo e(dashboard_url()); ?>">Dashboard</a></li>
                    <li>
                        <form class="nav-form" action="<?php echo e($basePath); ?>auth/logout.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <button class="nav-button" type="submit">Sign out</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a class="nav-button" href="<?php echo e($basePath); ?>?auth=login#auth-modal" data-open-auth>Account</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <?php if ($isAdminPage || $isCustomerPage): ?>
        <button class="side-nav-toggle" type="button" aria-label="Collapse navigation"
            aria-controls="side-navigation" aria-expanded="true" data-side-nav-toggle>
            <span aria-hidden="true">&lt;</span>
        </button>
    <?php endif; ?>
    <div class="main">
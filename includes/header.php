<?php
require_once __DIR__ . '/auth.php';
$title = $title ?? 'Car Wash Management System';
$basePath = app_base_path();
$isAdminPage = strpos(str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? '')), '/admin/') !== false;
$isCustomerPage = strpos(str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? '')), '/customer/') !== false;
$bodyClass = $isAdminPage ? 'admin-layout' : ($isCustomerPage ? 'customer-layout' : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($title); ?></title>
    <link rel="stylesheet" href="<?php echo e($basePath); ?>css/styles.css">
</head>
<body<?php echo $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : ''; ?>>
    <header>
        <div class="logo">
            <h1><a href="<?php echo e($basePath); ?>">Car Wash Management System</a></h1>
        </div>
        <nav>
            <ul>
                <li><a href="<?php echo e($basePath); ?>">Home</a></li>
                <li><a href="<?php echo e($basePath); ?>#services">Services</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="<?php echo e(dashboard_url()); ?>">Dashboard</a></li>
                    <li>
                        <form class="nav-form" action="<?php echo e($basePath); ?>auth/logout.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <button class="nav-button" type="submit">Sign out</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="<?php echo e($basePath); ?>auth/login.php">Sign in</a></li>
                    <li><a href="<?php echo e($basePath); ?>auth/register.php">Create account</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <div class="main">
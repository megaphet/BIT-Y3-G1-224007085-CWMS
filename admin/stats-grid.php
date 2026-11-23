<?php
$sideNavStats = $stats ?? db()->query(
    'SELECT
        (SELECT COUNT(*) FROM users WHERE role = \'customer\') AS customers,
        (SELECT COUNT(*) FROM vehicles) AS vehicles,
        (SELECT COUNT(*) FROM bookings) AS bookings,
        (SELECT COUNT(*) FROM bookings WHERE status = \'pending\') AS pending_bookings'
)->fetch();
$currentPage = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
$pendingStatus = input_string($_GET, 'status') ?? '';
$pendingBookingsPage = $currentPage === 'bookings.php' && $pendingStatus === 'pending';
?>
<aside class="side-nav" aria-label="Admin navigation">
    <details open data-side-nav>
        <summary aria-label="Toggle admin navigation">
            <span class="side-nav-title">Admin menu</span>
            <span class="side-nav-chevron" aria-hidden="true"></span>
        </summary>
        <nav class="side-nav-links">
            <a class="side-nav-link<?php echo $currentPage === 'dashboard.php' ? ' is-current' : ''; ?>" href="dashboard.php" <?php echo $currentPage === 'dashboard.php' ? 'aria-current="page"' : ''; ?>>
                <span class="side-nav-label">Dashboard</span>
            </a>
            <a class="side-nav-link<?php echo $currentPage === 'services.php' ? ' is-current' : ''; ?>" href="services.php" <?php echo $currentPage === 'services.php' ? 'aria-current="page"' : ''; ?>>
                <span class="side-nav-label">Services</span>
            </a>
            <a class="side-nav-link<?php echo $currentPage === 'customers.php' ? ' is-current' : ''; ?>" href="customers.php" <?php echo $currentPage === 'customers.php' ? 'aria-current="page"' : ''; ?>>
                <span class="side-nav-label">Customers</span><span class="side-nav-count"><?php echo e($sideNavStats['customers']); ?></span>
            </a>
            <a class="side-nav-link<?php echo $currentPage === 'vehicles.php' ? ' is-current' : ''; ?>" href="vehicles.php" <?php echo $currentPage === 'vehicles.php' ? 'aria-current="page"' : ''; ?>>
                <span class="side-nav-label">Vehicles</span><span class="side-nav-count"><?php echo e($sideNavStats['vehicles']); ?></span>
            </a>
            <a class="side-nav-link<?php echo $currentPage === 'bookings.php' && !$pendingBookingsPage ? ' is-current' : ''; ?>" href="bookings.php" <?php echo $currentPage === 'bookings.php' && !$pendingBookingsPage ? 'aria-current="page"' : ''; ?>>
                <span class="side-nav-label">Bookings</span><span class="side-nav-count"><?php echo e($sideNavStats['bookings']); ?></span>
            </a>
            <a class="side-nav-link<?php echo $pendingBookingsPage ? ' is-current' : ''; ?>" href="bookings.php?status=pending" <?php echo $pendingBookingsPage ? 'aria-current="page"' : ''; ?>>
                <span class="side-nav-label">Pending bookings</span><span class="side-nav-count"><?php echo e($sideNavStats['pending_bookings']); ?></span>
            </a>
        </nav>
    </details>
</aside>

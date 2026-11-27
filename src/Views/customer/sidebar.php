<?php
$currentPage = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
?>
<aside class="side-nav customer-side-nav" aria-label="Customer navigation">
    <details open data-side-nav>
        <summary aria-label="Toggle customer navigation">
            <span class="side-nav-title">My workspace</span>
            <span class="side-nav-chevron" aria-hidden="true"></span>
        </summary>
        <nav class="side-nav-links">
            <a class="side-nav-link<?php echo $currentPage === 'dashboard.php' ? ' is-current' : ''; ?>"
                href="dashboard.php"<?php echo $currentPage === 'dashboard.php' ? ' aria-current="page"' : ''; ?>>
                <span class="side-nav-label">Dashboard</span>
            </a>
            <a class="side-nav-link<?php echo $currentPage === 'account.php' ? ' is-current' : ''; ?>"
                href="account.php"<?php echo $currentPage === 'account.php' ? ' aria-current="page"' : ''; ?>>
                <span class="side-nav-label">My account</span>
            </a>
            <a class="side-nav-link<?php echo $currentPage === 'vehicles.php' ? ' is-current' : ''; ?>"
                href="vehicles.php"<?php echo $currentPage === 'vehicles.php' ? ' aria-current="page"' : ''; ?>>
                <span class="side-nav-label">My Vehicles</span><span class="side-nav-count"><?php echo e($customerNavCounts['vehicles']); ?></span>
            </a>
            <a class="side-nav-link<?php echo $currentPage === 'bookings.php' ? ' is-current' : ''; ?>"
                href="bookings.php"<?php echo $currentPage === 'bookings.php' ? ' aria-current="page"' : ''; ?>>
                <span class="side-nav-label">My Bookings</span><span class="side-nav-count"><?php echo e($customerNavCounts['bookings']); ?></span>
            </a>
        </nav>
    </details>
</aside>

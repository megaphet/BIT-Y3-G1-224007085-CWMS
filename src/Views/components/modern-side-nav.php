<?php
$modernNavCurrentPage = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
$modernNavIsAdmin = !empty($isAdminPage);

if ($modernNavIsAdmin) {
    $modernNavLabel = 'Admin navigation';
    $modernNavSection = 'Management';
    $modernNavItems = [
        [
            'label' => 'Dashboard',
            'href' => 'dashboard.php',
            'current' => $modernNavCurrentPage === 'dashboard.php',
        ],
        [
            'label' => 'Services',
            'href' => 'services.php',
            'count' => $stats['services'],
            'current' => $modernNavCurrentPage === 'services.php',
        ],
        [
            'label' => 'Bookings',
            'href' => 'bookings.php',
            'count' => $stats['bookings'],
            'current' => $modernNavCurrentPage === 'bookings.php',
        ],
        [
            'label' => 'Customers',
            'href' => 'customers.php',
            'count' => $stats['customers'],
            'current' => $modernNavCurrentPage === 'customers.php',
        ],
        [
            'label' => 'Vehicles',
            'href' => 'vehicles.php',
            'count' => $stats['vehicles'],
            'current' => $modernNavCurrentPage === 'vehicles.php',
        ],
    ];
} else {
    $modernNavLabel = 'Customer navigation';
    $modernNavSection = 'Account';
    $modernNavItems = [
        [
            'label' => 'Dashboard',
            'href' => 'dashboard.php',
            'current' => $modernNavCurrentPage === 'dashboard.php',
        ],
        [
            'label' => 'My account',
            'href' => 'account.php',
            'current' => $modernNavCurrentPage === 'account.php',
        ],
        [
            'label' => 'My Vehicles',
            'href' => 'vehicles.php',
            'count' => $customerNavCounts['vehicles'],
            'current' => $modernNavCurrentPage === 'vehicles.php',
        ],
        [
            'label' => 'My Bookings',
            'href' => 'bookings.php',
            'count' => $customerNavCounts['bookings'],
            'current' => $modernNavCurrentPage === 'bookings.php',
        ],
    ];
}
?>
<div class="modern-side-nav-shell" data-modern-side-nav>
    <button class="modern-side-nav__toggle" type="button" aria-controls="modern-side-navigation"
        aria-expanded="true" aria-label="Collapse navigation" data-modern-side-nav-toggle>
        <span aria-hidden="true">&lt;</span>
    </button>
    <aside class="modern-side-nav" id="modern-side-navigation"
        aria-label="<?php echo e($modernNavLabel); ?>" aria-hidden="false">
        <p class="modern-side-nav__section"><?php echo e($modernNavSection); ?></p>
        <nav class="modern-side-nav__links" aria-label="<?php echo e($modernNavLabel); ?>">
            <?php foreach ($modernNavItems as $item): ?>
                <a class="modern-side-nav__link<?php echo $item['current'] ? ' is-current' : ''; ?>"
                    href="<?php echo e($item['href']); ?>"
                    <?php echo $item['current'] ? 'aria-current="page"' : ''; ?>>
                    <span class="modern-side-nav__text"><?php echo e($item['label']); ?></span>
                    <?php if (isset($item['count'])): ?>
                        <span class="modern-side-nav__count"><?php echo e($item['count']); ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <div class="modern-side-nav__backdrop" data-modern-side-nav-backdrop hidden></div>
</div>

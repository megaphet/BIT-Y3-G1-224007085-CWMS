<?php
$service = $service ?? ['name' => 'Unknown Service', 'price' => 0, 'duration_minutes' => 0];
?>
<div class="service-card">
    <h3><?php echo e($service['name']); ?></h3>
    <p>Price: RWF<?php echo e(number_format((float) $service['price'], 0)); ?></p>
    <p>Duration: <?php echo e($service['duration_minutes']); ?> minutes</p>
    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>
        <a class="button" href="<?php echo e(app_base_path()); ?>customer/bookings.php?service_id=<?php echo e((int) $service['service_id']); ?>">Book Now</a>
    <?php elseif (!isset($_SESSION['user_id'])): ?>
        <button class="button" type="button" data-open-auth
            data-booking-service-id="<?php echo e((int) $service['service_id']); ?>">Book Now</button>
    <?php elseif ($_SESSION['role'] === 'admin'): ?>
        <a class="button" href="<?php echo e(app_base_path()); ?>admin/bookings.php">Book Now</a>
    <?php endif; ?>
</div>

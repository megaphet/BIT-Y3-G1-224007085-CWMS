<?php require APP_ROOT . '/includes/header.php'; ?>
<main class="dashboard admin-page">
    <?php require_once APP_ROOT . '/src/Views/components/side-nav.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Admin workspace</span><h1>Registered vehicles</h1></div>
        <a class="button" href="<?php echo e(app_base_path()); ?>admin/dashboard.php">Back to dashboard</a>
    </div>
    <?php if ($flash): ?><p class="notice notice-success" role="status"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <section class="panel table-panel">
        <?php require APP_ROOT . '/src/Views/admin/search-sort.php'; ?>
    </section>
    <section class="panel table-panel">
        <div class="live-search-results" data-live-results aria-live="polite">
        <?php if (!$vehicles): ?><p>No vehicles match your search.</p><?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Plate</th><th>Owner</th><th>Phone</th><th>Type</th><th>Customer</th><th>Email</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <tr>
                            <td><?php echo e($vehicle['plate_no']); ?></td>
                            <td><?php echo e($vehicle['owner_name']); ?></td>
                            <td><?php echo e($vehicle['phone']); ?></td>
                            <td><?php echo e($vehicle['type']); ?></td>
                            <td><?php echo e($vehicle['username']); ?></td>
                            <td><?php echo e($vehicle['email']); ?></td>
                            <td>
                                <form class="inline-form" method="post" action=""
                                    data-confirm="Delete this vehicle? Its completed or canceled bookings will also be deleted.">
                                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                    <input type="hidden" name="action" value="delete_vehicle">
                                    <input type="hidden" name="vehicle_id" value="<?php echo e($vehicle['vehicle_id']); ?>">
                                    <button class="button button-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
        </div>
    </section>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>

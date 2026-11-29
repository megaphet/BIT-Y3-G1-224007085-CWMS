<?php require APP_ROOT . '/includes/header.php'; ?>
<main class="dashboard admin-page">
    <?php require_once APP_ROOT . '/src/Views/components/modern-side-nav.php'; ?>
    <div class="dashboard-heading">
        <div><span class="hero-eyebrow">Admin workspace</span>
            <h1>Manage customers</h1>
        </div>
        <button class="button" type="button" aria-controls="add-customer-modal" aria-haspopup="dialog"
            data-open-modal="add-customer-modal">Add customer</button>
    </div>
    <?php if ($flash): ?>
        <p class="notice notice-success"><?php echo e($flash['message']); ?></p><?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="notice notice-error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <section>
        <section class="auth-modal" id="add-customer-modal" role="dialog" aria-modal="true"
            aria-labelledby="add-customer-modal-title" aria-hidden="true" tabindex="-1">
            <div class="auth-modal-content">
                <button class="modal-close" type="button" aria-label="Close add customer dialog"
                    data-close-modal>&times;</button>
                <p class="hero-eyebrow">Admin workspace</p>
                <h2 id="add-customer-modal-title">Add a customer</h2>
                <form method="post" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="action" value="add_customer">
                    <label for="new-username">Username</label><input id="new-username" name="username" type="text"
                        minlength="3" maxlength="50" required>
                    <label for="new-email">Email</label><input id="new-email" name="email" type="email" minlength="3"
                        maxlength="254" required>
                    <label for="new-password">Temporary password (8+ characters, uppercase, number, and
                        symbol)</label><input id="new-password" name="password" type="password" minlength="8"
                        pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).{8,}"
                        title="Use at least 8 characters, including an uppercase letter, a number, and a symbol."
                        required>
                    <button class="button" type="submit">Create customer</button>
                </form>
            </div>
        </section>
    </section><section class="panel panel-table">
    <?php require APP_ROOT . '/src/Views/admin/search-sort.php'; ?>
    </section>
    <section class="panel table-panel">
        <h2>Customer accounts</h2>
        <div class="live-search-results" data-live-results aria-live="polite">
            <?php if (!$customers): ?>
                <p>No customers match this search.</p><?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Vehicles</th>
                                <th>Bookings</th>
                                <th>Joined</th>
                                <th>Completed revenue</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer):
                                $joinedDate = new DateTimeImmutable($customer['created_at']); ?>
                                <tr>
                                    <td><?php echo e($customer['username']); ?><br><?php echo e($customer['email']); ?></td>
                                    <td><?php echo e($customer['vehicle_count']); ?></td>
                                    <td><?php echo e($customer['booking_count']); ?></td>
                                    <td><?php echo e($joinedDate->format('M j, Y')); ?></td>
                                    <td>RWF<?php echo e(number_format((float) $customer['completed_revenue'], 0)); ?></td>
                                    <td>
                                        <div class="booking-actions">
                                            <button class="button" type="button" aria-controls="update-customer-modal"
                                                aria-haspopup="dialog" data-open-modal="update-customer-modal"
                                                data-customer-id="<?php echo e($customer['user_id']); ?>"
                                                data-customer-username="<?php echo e($customer['username']); ?>"
                                                data-customer-email="<?php echo e($customer['email']); ?>"
                                                data-customer-password="">
                                                Update
                                            </button>
                                            <form class="inline-form" method="post" action=""
                                                data-confirm="Delete this customer account? Accounts with vehicles or bookings cannot be deleted.">
                                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                                <input type="hidden" name="action" value="delete_customer">
                                                <input type="hidden" name="customer_id"
                                                    value="<?php echo e($customer['user_id']); ?>">
                                                <button class="button button-danger" type="submit">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <section class="auth-modal" id="update-customer-modal" role="dialog" aria-modal="true"
        aria-labelledby="update-customer-modal-title" aria-hidden="true" tabindex="-1">
        <div class="auth-modal-content">
            <button class="modal-close" type="button" aria-label="Close update customer dialog"
                data-close-modal>&times;</button>
            <p class="hero-eyebrow">Admin workspace</p>
            <h2 id="update-customer-modal-title">Update customer account</h2>
            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="action" value="update_customer">
                <input type="hidden" name="customer_id" data-modal-field="customerId">
                <label for="update-customer-username">Username</label>
                <input id="update-customer-username" name="username" type="text" minlength="3" maxlength="50"
                    data-modal-field="customerUsername" required>
                <label for="update-customer-email">Email</label>
                <input id="update-customer-email" name="email" type="email" minlength="3" maxlength="254"
                    data-modal-field="customerEmail" required>
                <label for="update-customer-password">New password (optional)</label>
                <input id="update-customer-password" name="password" type="password" minlength="8"
                    pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).{8,}"
                    title="Use at least 8 characters, including an uppercase letter, a number, and a symbol."
                    data-modal-field="customerPassword">
                <button class="button" type="submit">Save changes</button>
            </form>
        </div>
    </section>
</main>
<?php require APP_ROOT . '/includes/footer.php'; ?>
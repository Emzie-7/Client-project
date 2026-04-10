<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h3 class="mb-1">User Management</h3>
        <p class="text-muted mb-0">Manage workers and customers. System uses one admin account.</p>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-4">
        <div class="metric-card metric-card--compact">
            <div class="metric-card__header">
                <img src="../assets/p4.0.png" alt="Active workers" class="metric-card__icon">
                <p class="muted-label metric-card__label mb-0">Workers Active</p>
            </div>
            <p class="metric-value"><?php echo (int) $stats['workers_active']; ?></p>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="metric-card metric-card--compact">
            <div class="metric-card__header">
                <img src="../assets/p4.0.png" alt="Total workers" class="metric-card__icon">
                <p class="muted-label metric-card__label mb-0">Workers Total</p>
            </div>
            <p class="metric-value"><?php echo (int) $stats['workers_total']; ?></p>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="metric-card metric-card--compact">
            <div class="metric-card__header">
                <img src="../assets/p3.0.png" alt="Customers" class="metric-card__icon">
                <p class="muted-label metric-card__label mb-0">Customers</p>
            </div>
            <p class="metric-value"><?php echo (int) $stats['customers_total']; ?></p>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <section class="panel-card h-100">
            <h6 class="mb-3">Create New Worker</h6>
            <form method="post" action="admin_users.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="action_type" value="create_worker">

                <div class="mb-2">
                    <label class="form-label">Full Name</label>
                    <input name="name" class="form-control" required>
                </div>

                <div class="mb-2">
                    <label class="form-label">Email</label>
                    <input name="email" type="email" class="form-control" required>
                </div>

                <div class="mb-2">
                    <label class="form-label">Worker Role</label>
                    <select name="worker_role" class="form-select">
                        <?php foreach ($workerRoleOptions as $roleOpt): ?>
                            <option value="<?php echo htmlspecialchars($roleOpt); ?>"><?php echo htmlspecialchars($roleOpt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Temporary Password</label>
                    <input name="password" type="password" class="form-control" minlength="6" required>
                </div>

                <button class="btn btn-success w-100" type="submit">Create Worker Account</button>
            </form>
        </section>
    </div>

    <div class="col-lg-7">
        <section class="panel-card h-100">
            <h6 class="mb-3">Workers</h6>
            <?php if (empty($workers)): ?>
                <p class="mb-0 text-secondary">No worker accounts yet.</p>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($workers as $worker): ?>
                        <?php $isActive = (int) ($worker['is_active'] ?? 0) === 1; ?>
                        <div class="border rounded p-3 admin-user-card">
                            <div class="admin-user-card__top">
                                <div class="admin-user-card__identity">
                                    <strong class="admin-user-card__name"><?php echo htmlspecialchars((string) $worker['name']); ?></strong>
                                    <div class="small text-secondary"><?php echo htmlspecialchars((string) $worker['email']); ?></div>
                                    <div class="small text-secondary">Role: <?php echo htmlspecialchars((string) ($worker['worker_role'] ?? 'General Worker')); ?></div>
                                </div>
                                <span class="badge <?php echo $isActive ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?php echo $isActive ? 'Active' : 'Demoted'; ?></span>
                            </div>

                            <div class="admin-user-card__actions">
                                <?php if ($isActive): ?>
                                <form method="post" action="admin_users.php" onsubmit="return confirm('Demote this worker from active system access?');" class="admin-user-card__action">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action_type" value="deactivate_worker">
                                    <input type="hidden" name="user_id" value="<?php echo (int) $worker['id']; ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Demote Worker</button>
                                </form>
                                <?php else: ?>
                                <form method="post" action="admin_users.php" class="admin-user-card__action">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action_type" value="activate_worker">
                                    <input type="hidden" name="user_id" value="<?php echo (int) $worker['id']; ?>">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit">Restore Worker</button>
                                </form>
                                <?php endif; ?>

                                <form method="post" action="admin_users.php" class="admin-user-card__role-form">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action_type" value="assign_worker_role">
                                    <input type="hidden" name="user_id" value="<?php echo (int) $worker['id']; ?>">
                                    <select name="worker_role" class="form-select form-select-sm">
                                        <?php foreach ($workerRoleOptions as $roleOpt): ?>
                                            <option value="<?php echo htmlspecialchars($roleOpt); ?>" <?php echo (($worker['worker_role'] ?? '') === $roleOpt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($roleOpt); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Update Role</button>
                                </form>

                                <form method="post" action="admin_users.php" onsubmit="return confirm('Delete this worker account permanently? This cannot be undone.');" class="admin-user-card__action">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action_type" value="delete_worker">
                                    <input type="hidden" name="user_id" value="<?php echo (int) $worker['id']; ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Delete Account</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<section class="panel-card">
    <h6 class="mb-3">Customers On The System</h6>
    <?php if (empty($customers)): ?>
        <p class="mb-0 text-secondary">No customer accounts yet.</p>
    <?php else: ?>
        <div class="d-grid gap-2">
            <?php foreach ($customers as $customer): ?>
                <div class="border rounded p-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <strong><?php echo htmlspecialchars((string) $customer['name']); ?></strong>
                        <div class="small text-secondary"><?php echo htmlspecialchars((string) $customer['email']); ?></div>
                    </div>
                    <span class="badge <?php echo ((int) ($customer['is_active'] ?? 0) === 1) ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                        <?php echo ((int) ($customer['is_active'] ?? 0) === 1) ? 'Active' : 'Inactive'; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

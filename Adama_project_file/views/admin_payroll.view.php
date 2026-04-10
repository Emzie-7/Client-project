<div class="mb-3">
    <h3 class="mb-1">Payroll</h3>
    <p class="text-muted mb-0">Worker earnings, rates, and payroll records linked to worker accounts.</p>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>
<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<div class="row g-3 mb-3">
    <div class="col-sm-4"><div class="metric-card"><p class="muted-label mb-1">Workers On Payroll</p><p class="metric-value"><?php echo (int) $summary['workers']; ?></p></div></div>
    <div class="col-sm-4"><div class="metric-card"><p class="muted-label mb-1">Accrued</p><p class="metric-value"><?php echo number_format((float) $summary['accrued'], 2); ?></p></div></div>
    <div class="col-sm-4"><div class="metric-card"><p class="muted-label mb-1">Paid</p><p class="metric-value"><?php echo number_format((float) $summary['paid'], 2); ?></p></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <section class="panel-card h-100">
            <h6 class="mb-3">Worker Rates</h6>
            <?php if (empty($workers)): ?>
                <p class="mb-0 text-secondary">No workers found. Create worker accounts first, then set their pay rates here.</p>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($workers as $worker): ?>
                        <form method="post" action="admin_payroll.php" class="border rounded p-2">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                            <input type="hidden" name="action_type" value="update_rate">
                            <input type="hidden" name="worker_id" value="<?php echo (int) $worker['id']; ?>">
                            <strong><?php echo htmlspecialchars((string) $worker['name']); ?></strong>
                            <div class="small text-secondary mb-2"><?php echo htmlspecialchars((string) $worker['email']); ?></div>
                            <label class="form-label small">Rate per bird</label>
                            <div class="d-flex gap-2">
                                <input type="number" step="0.01" min="0" name="payroll_rate" class="form-control form-control-sm" value="<?php echo htmlspecialchars((string) $worker['payroll_rate']); ?>">
                                <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                            </div>
                        </form>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-lg-7">
        <section class="panel-card h-100">
            <h6 class="mb-3">Payroll Records</h6>
            <?php if (empty($payroll)): ?>
                <p class="mb-0 text-secondary">No payroll records yet. Records appear here after workers complete eligible order work.</p>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($payroll as $row): ?>
                        <form method="post" action="admin_payroll.php" class="border rounded p-3">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                            <input type="hidden" name="action_type" value="mark_paid">
                            <input type="hidden" name="payroll_id" value="<?php echo (int) $row['id']; ?>">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <strong><?php echo htmlspecialchars((string) $row['worker_email']); ?></strong>
                                <span class="badge <?php echo (($row['status'] ?? '') === 'Paid') ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?php echo htmlspecialchars((string) $row['status']); ?></span>
                            </div>
                            <div class="small text-secondary mt-1">Order #<?php echo (int) $row['order_id']; ?> | Qty: <?php echo (int) $row['quantity']; ?> | Rate: <?php echo number_format((float) $row['rate_per_unit'], 2); ?></div>
                            <div class="mt-2"><strong>Amount:</strong> <?php echo number_format((float) $row['amount'], 2); ?></div>
                            <?php if (($row['status'] ?? '') !== 'Paid'): ?>
                                <button class="btn btn-sm btn-success mt-2" type="submit">Mark Paid</button>
                            <?php endif; ?>
                        </form>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

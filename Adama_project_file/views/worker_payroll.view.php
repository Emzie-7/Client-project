<div class="worker-page worker-page--payroll">
<div class="worker-page-hero worker-page-hero--payroll mb-3">
    <p class="worker-page-hero__eyebrow mb-1">Earnings</p>
    <h3 class="mb-1">Payroll</h3>
    <p class="text-muted mb-0">View your earnings, rate, and payment records in one place.</p>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-4"><div class="metric-card worker-payroll-metric-card"><p class="muted-label mb-1">Rate per bird</p><p class="metric-value"><?php echo number_format((float) $summary['rate'], 2); ?></p></div></div>
    <div class="col-sm-4"><div class="metric-card worker-payroll-metric-card"><p class="muted-label mb-1">Accrued</p><p class="metric-value"><?php echo number_format((float) $summary['accrued'], 2); ?></p></div></div>
    <div class="col-sm-4"><div class="metric-card worker-payroll-metric-card"><p class="muted-label mb-1">Paid</p><p class="metric-value"><?php echo number_format((float) $summary['paid'], 2); ?></p></div></div>
</div>

<section class="panel-card worker-page-panel worker-page-panel--payroll">
    <?php if (empty($rows)): ?>
        <p class="mb-0 text-secondary">No payroll records yet.</p>
    <?php else: ?>
        <div class="d-grid gap-2">
            <?php foreach ($rows as $row): ?>
                <div class="border rounded p-3 worker-page-item worker-page-item--payroll">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <strong>Order #<?php echo (int) $row['order_id']; ?></strong>
                        <span class="badge <?php echo (($row['status'] ?? '') === 'Paid') ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?php echo htmlspecialchars((string) $row['status']); ?></span>
                    </div>
                    <div class="small text-secondary mt-1">Qty: <?php echo (int) $row['quantity']; ?> | Rate: <?php echo number_format((float) $row['rate_per_unit'], 2); ?></div>
                    <div class="mt-2"><strong>Amount:</strong> <?php echo number_format((float) $row['amount'], 2); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
</div>

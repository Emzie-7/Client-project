<div class="worker-page worker-page--payments">
<div class="worker-page-hero worker-page-hero--payroll mb-3">
    <p class="worker-page-hero__eyebrow mb-1">Earnings Desk</p>
    <h3 class="mb-1">Payment Desk</h3>
    <p class="text-muted mb-0">Review customer payment submissions, confirm receipts, and hand paid orders to fulfillment.</p>
</div>

<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endforeach; ?>

<section class="panel-card worker-page-panel worker-page-panel--payroll">
    <?php if (empty($rows)): ?>
        <p class="mb-0 text-secondary">No payment submissions are waiting right now.</p>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($rows as $row): ?>
                <div class="border rounded p-3 worker-page-item worker-page-item--payroll">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <strong>Order #<?php echo (int) $row['id']; ?> - <?php echo htmlspecialchars((string) $row['customer_name']); ?></strong>
                        <span class="badge <?php echo (($row['payment_status'] ?? '') === 'Paid') ? 'text-bg-success' : ((($row['payment_status'] ?? '') === 'Rejected') ? 'text-bg-warning' : 'text-bg-secondary'); ?>"><?php echo htmlspecialchars((string) $row['payment_status']); ?></span>
                    </div>
                    <div class="small text-secondary mt-1">
                        <?php echo htmlspecialchars((string) $row['customer_email']); ?> | Qty: <?php echo (int) $row['quantity']; ?> | Order status: <?php echo htmlspecialchars((string) $row['status']); ?>
                    </div>
                    <div class="mt-2"><strong>Amount:</strong> <?php echo number_format((float) ($row['amount_paid'] ?? 0), 2); ?> | <strong>Method:</strong> <?php echo htmlspecialchars((string) ($row['payment_method'] ?? '')); ?></div>
                    <div class="mt-1"><strong>Account Name:</strong> <?php echo htmlspecialchars((string) ($row['payment_account_name'] ?? '')); ?> | <strong>Reference:</strong> <?php echo htmlspecialchars((string) ($row['payment_reference'] ?? '')); ?></div>
                    <?php if (!empty($row['payment_note'])): ?>
                        <div class="mt-2"><strong>Customer Payment Note:</strong> <?php echo htmlspecialchars((string) $row['payment_note']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($row['receipt_reference']) || !empty($row['payment_confirmed_by'])): ?>
                        <div class="small text-secondary mt-2">
                            Receipt: <?php echo htmlspecialchars((string) ($row['receipt_reference'] ?? 'Pending')); ?>
                            | Confirmed by: <?php echo htmlspecialchars((string) ($row['payment_confirmed_by'] ?? 'Not yet assigned')); ?>
                            <?php if (!empty($row['payment_confirmed_at'])): ?>
                                | At: <?php echo htmlspecialchars((string) $row['payment_confirmed_at']); ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="worker_payments.php" class="mt-3">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                        <input type="hidden" name="order_id" value="<?php echo (int) $row['id']; ?>">

                        <div class="row g-2">
                            <div class="col-md-9">
                                <label class="form-label">Receipt / Review Note</label>
                                <input type="text" name="receipt_note" class="form-control" value="<?php echo htmlspecialchars((string) ($row['receipt_note'] ?? '')); ?>" placeholder="Add confirmation details or explain what the customer should correct.">
                            </div>
                            <div class="col-md-3 d-flex align-items-end gap-2">
                                <button class="btn btn-success" type="submit" name="decision" value="confirm">Confirm Payment</button>
                                <button class="btn btn-outline-warning" type="submit" name="decision" value="reject">Reject</button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
</div>

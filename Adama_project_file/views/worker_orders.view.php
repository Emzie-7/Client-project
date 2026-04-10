<div class="worker-page worker-page--orders">
<div class="worker-page-hero worker-page-hero--orders mb-3">
    <p class="worker-page-hero__eyebrow mb-1">Queue</p>
    <h3 class="mb-1">Demand Queue</h3>
    <p class="text-muted mb-0">Review requests, confirm availability, and propose pickup windows.</p>
</div>

<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endforeach; ?>

<?php if (empty($demands)): ?>
<section class="panel-card worker-page-panel worker-page-panel--orders"><p class="mb-0">No active demand right now.</p></section>
<?php else: ?>
<div class="d-grid gap-3">
    <?php foreach ($demands as $d): ?>
        <section class="panel-card worker-page-panel worker-page-panel--orders">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <strong>Order #<?php echo (int) $d['id']; ?> - <?php echo htmlspecialchars((string) $d['customer_name']); ?></strong>
                <span class="badge text-bg-secondary"><?php echo htmlspecialchars((string) $d['status']); ?></span>
            </div>
            <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars((string) $d['customer_phone']); ?> | <strong>Quantity:</strong> <?php echo (int) $d['quantity']; ?></p>
            <p class="mb-2"><strong>Requested pickup:</strong> <?php echo htmlspecialchars((string) $d['pickup_date']); ?> <?php echo htmlspecialchars(format_time_ampm((string) $d['pickup_time'])); ?></p>
            <p class="mb-2">
                <strong>Payment:</strong> <?php echo htmlspecialchars((string) ($d['payment_status'] ?? 'Pending')); ?>
                <?php if (!empty($d['receipt_reference'])): ?>
                    | <strong>Receipt:</strong> <?php echo htmlspecialchars((string) $d['receipt_reference']); ?>
                <?php endif; ?>
            </p>

            <form method="post" action="worker_orders.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="order_id" value="<?php echo (int) $d['id']; ?>">

                <div class="row g-2 mb-2">
                    <div class="col-md-4">
                        <label class="form-label">Response Status</label>
                        <select name="status" class="form-select">
                            <?php foreach ($allowedStatuses as $opt): ?>
                                <option value="<?php echo $opt; ?>" <?php echo (($d['status'] ?? '') === $opt) ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Proposed Pickup Date</label>
                        <input type="date" name="proposed_pickup_date" class="form-control" value="<?php echo htmlspecialchars((string) ($d['proposed_pickup_date'] ?? '')); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Proposed Pickup Time</label>
                        <input type="text" name="proposed_pickup_time" class="form-control" value="<?php echo htmlspecialchars(format_time_ampm((string) ($d['proposed_pickup_time'] ?? ''))); ?>" placeholder="2:30 PM">
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label">Worker Note to Customer</label>
                    <textarea name="notes" class="form-control" rows="2"><?php echo htmlspecialchars((string) ($d['notes'] ?? '')); ?></textarea>
                </div>

                <div class="mb-2">
                    <label class="form-label">Fulfillment Report Note For Admin Trail</label>
                    <textarea name="fulfillment_report_note" class="form-control" rows="2" placeholder="Describe when execution started, what was prepared, or what admin should review."><?php echo htmlspecialchars((string) ($d['fulfillment_report_note'] ?? '')); ?></textarea>
                </div>

                <button class="btn btn-success" type="submit">Send Response</button>
            </form>
        </section>
    <?php endforeach; ?>
</div>
<?php endif; ?>
</div>

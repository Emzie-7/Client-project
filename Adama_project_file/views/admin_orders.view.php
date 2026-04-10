<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h3 class="mb-1">Orders</h3>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Customer Orders</p><p class="metric-value"><?php echo (int) $summary['orders_total']; ?></p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Earnings Made</p><p class="metric-value"><?php echo number_format((float) $summary['earnings_total'], 2); ?></p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Collected</p><p class="metric-value"><?php echo (int) $summary['collected_total']; ?></p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Pending Collection</p><p class="metric-value"><?php echo (int) $summary['pending_collection']; ?></p></div></div>
</div>

<section class="panel-card">
    <?php if (empty($orders)): ?>
        <p class="mb-0 text-secondary">No customer orders yet.</p>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($orders as $order): ?>
                <form method="post" action="admin_orders.php" class="border rounded p-3">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="action_type" value="admin_override">
                    <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <strong>Order #<?php echo (int) $order['id']; ?> - <?php echo htmlspecialchars((string) $order['customer_name']); ?></strong>
                        <span class="chip <?php echo chip_class((string) ($order['status'] ?? 'info')); ?>"><?php echo htmlspecialchars((string) ($order['status'] ?? '')); ?></span>
                    </div>
                    <div class="small text-secondary mb-2">
                        <?php echo htmlspecialchars((string) $order['customer_email']); ?> | <?php echo htmlspecialchars((string) $order['customer_phone']); ?> | Pickup: <?php echo htmlspecialchars((string) $order['pickup_date']); ?> <?php echo htmlspecialchars(format_time_ampm((string) $order['pickup_time'])); ?>
                    </div>
                    <div class="small text-secondary mb-3">
                        Qty: <?php echo (int) $order['quantity']; ?> | Assigned worker: <?php echo htmlspecialchars((string) ($order['assigned_worker_email'] ?? 'Not assigned')); ?> | Collected by: <?php echo htmlspecialchars((string) ($order['collected_by_worker_email'] ?? 'Not collected')); ?>
                    </div>
                    <div class="small text-secondary mb-3">
                        Payment method: <?php echo htmlspecialchars((string) ($order['payment_method'] ?? 'Not submitted')); ?>
                        | Account: <?php echo htmlspecialchars((string) ($order['payment_account_name'] ?? 'N/A')); ?>
                        | Reference: <?php echo htmlspecialchars((string) ($order['payment_reference'] ?? 'N/A')); ?>
                        | Receipt: <?php echo htmlspecialchars((string) ($order['receipt_reference'] ?? 'Pending')); ?>
                    </div>
                    <?php if (!empty($order['payment_note']) || !empty($order['receipt_note']) || !empty($order['fulfillment_report_note'])): ?>
                        <div class="small text-secondary mb-3">
                            <?php if (!empty($order['payment_note'])): ?>Payment note: <?php echo htmlspecialchars((string) $order['payment_note']); ?><?php endif; ?>
                            <?php if (!empty($order['receipt_note'])): ?> | Receipt note: <?php echo htmlspecialchars((string) $order['receipt_note']); ?><?php endif; ?>
                            <?php if (!empty($order['fulfillment_report_note'])): ?> | Fulfillment report: <?php echo htmlspecialchars((string) $order['fulfillment_report_note']); ?><?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($order['payment_confirmed_by']) || !empty($order['fulfillment_reported_by'])): ?>
                        <div class="small text-secondary mb-3">
                            Payment confirmed by: <?php echo htmlspecialchars((string) ($order['payment_confirmed_by'] ?? 'Pending')); ?>
                            <?php if (!empty($order['payment_confirmed_at'])): ?> at <?php echo htmlspecialchars((string) $order['payment_confirmed_at']); ?><?php endif; ?>
                            | Fulfillment reported by: <?php echo htmlspecialchars((string) ($order['fulfillment_reported_by'] ?? 'Pending')); ?>
                            <?php if (!empty($order['fulfillment_reported_at'])): ?> at <?php echo htmlspecialchars((string) $order['fulfillment_reported_at']); ?><?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <div class="row g-2">
                        <div class="col-md-2">
                            <label class="form-label">Unit Price</label>
                            <input type="number" step="0.01" min="0" name="unit_price" class="form-control" value="<?php echo htmlspecialchars((string) $order['unit_price']); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Amount Paid</label>
                            <input type="number" step="0.01" min="0" name="amount_paid" class="form-control" value="<?php echo htmlspecialchars((string) $order['amount_paid']); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Payment</label>
                            <select name="payment_status" class="form-select">
                                <?php foreach (['Pending', 'Submitted', 'Part Paid', 'Paid', 'Rejected'] as $opt): ?>
                                    <option value="<?php echo $opt; ?>" <?php echo (($order['payment_status'] ?? '') === $opt) ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Collection</label>
                            <select name="collection_status" class="form-select">
                                <?php foreach (['Pending', 'Collected', 'Completed'] as $opt): ?>
                                    <option value="<?php echo $opt; ?>" <?php echo (($order['collection_status'] ?? '') === $opt) ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Collection Note</label>
                            <input type="text" name="collection_note" class="form-control" value="<?php echo htmlspecialchars((string) ($order['collection_note'] ?? $order['notes'] ?? '')); ?>">
                        </div>
                    </div>
                    <div class="mt-2">
                        <label class="form-label">Admin Override Reason</label>
                        <input type="text" name="override_reason" class="form-control" required>
                    </div>
                    <?php if (!empty($order['collected_at'])): ?>
                        <div class="small text-secondary mt-2">Collected at: <?php echo htmlspecialchars((string) $order['collected_at']); ?></div>
                    <?php endif; ?>
                    <div class="mt-3">
                        <button class="btn btn-outline-primary" type="submit">Save Admin Override</button>
                    </div>
                </form>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

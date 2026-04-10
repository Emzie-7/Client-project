<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h3 class="mb-1">Operations Inbox</h3>
    </div>
    <a class="btn btn-outline-secondary" href="reports.php">Open Reports Overview</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Pending Demand</p><p class="metric-value"><?php echo (int) $summary['pending_orders']; ?></p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Reports Waiting</p><p class="metric-value"><?php echo (int) $summary['reports_pending']; ?></p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Updates Waiting</p><p class="metric-value"><?php echo (int) $summary['updates_pending']; ?></p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Action Requested</p><p class="metric-value"><?php echo (int) $summary['reports_action_requested'] + (int) $summary['updates_action_requested']; ?></p></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <section class="panel-card h-100">
            <h6 class="mb-3">Orders Still In Worker Flow</h6>
            <?php if (empty($pendingOrders)): ?>
                <p class="mb-0">No order is currently waiting inside the active worker flow.</p>
             <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($pendingOrders as $order): ?>
                        <div class="border rounded p-2">
                            <strong>Order #<?php echo (int) $order['id']; ?></strong>
                            <div class="small text-secondary">Customer: <?php echo htmlspecialchars((string) $order['customer_name']); ?></div>
                            <div class="small text-secondary">Qty: <?php echo (int) $order['quantity']; ?> | Pickup: <?php echo htmlspecialchars((string) $order['pickup_date']); ?> <?php echo htmlspecialchars(format_time_ampm((string) $order['pickup_time'])); ?></div>
                            <div class="small"><strong>Status:</strong> <?php echo htmlspecialchars((string) $order['status']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-lg-7">
        <section class="panel-card h-100">
            <h6 class="mb-3">Specialty Updates Needing Review</h6>
            <?php if (empty($specialtyUpdates)): ?>
                <p class="mb-3">No specialty updates are currently waiting for admin review.</p>
            <?php else: ?>
                <div class="d-grid gap-3 mb-4">
                    <?php foreach ($specialtyUpdates as $update): ?>
                        <div class="border rounded p-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <strong><?php echo htmlspecialchars((string) $update['title']); ?> - <?php echo htmlspecialchars((string) $update['worker_role']); ?></strong>
                                <span class="badge text-bg-secondary"><?php echo htmlspecialchars((string) $update['admin_review_status']); ?></span>
                            </div>
                            <div class="small text-secondary mb-2">
                                <?php echo htmlspecialchars((string) $update['worker_email']); ?> | Date: <?php echo htmlspecialchars((string) $update['work_date']); ?>
                            </div>
                            <p class="mb-1"><?php echo nl2br(htmlspecialchars((string) $update['summary'])); ?></p>
                            <?php if (!empty($update['collaboration_summary'])): ?>
                                <div class="alert alert-light border mt-2">
                                    <strong>Linked coworker input:</strong><br>
                                    <?php echo nl2br(htmlspecialchars((string) $update['collaboration_summary'])); ?>
                                </div>
                            <?php endif; ?>
                            <form class="mt-2" method="post" action="admin_inbox.php">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                <input type="hidden" name="action_type" value="review_specialty_update">
                                <input type="hidden" name="update_id" value="<?php echo (int) $update['id']; ?>">

                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <select name="admin_review_status" class="form-select">
                                            <?php foreach (['Pending Review', 'Reviewed', 'Action Requested', 'Closed'] as $opt): ?>
                                                <option value="<?php echo $opt; ?>" <?php echo (($update['admin_review_status'] ?? '') === $opt) ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" name="admin_note" class="form-control" placeholder="Admin feedback / action request" value="<?php echo htmlspecialchars((string) ($update['admin_note'] ?? '')); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <button class="btn btn-success w-100" type="submit">Save</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <h6 class="mb-3">Worker Reports Needing Review</h6>
            <?php if (empty($reports)): ?>
                <p class="mb-0">No worker reports are currently waiting for admin review.</p>
            <?php else: ?>
                <div class="d-grid gap-3">
                    <?php foreach ($reports as $report): ?>
                        <div class="border rounded p-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <strong>Report #<?php echo (int) $report['id']; ?> - <?php echo htmlspecialchars((string) $report['worker_email']); ?></strong>
                                <span class="badge text-bg-secondary"><?php echo htmlspecialchars((string) $report['review_status']); ?></span>
                            </div>

                            <p class="mb-1"><strong>Health:</strong> <?php echo nl2br(htmlspecialchars((string) $report['health_summary'])); ?></p>
                            <p class="mb-1"><strong>Environment:</strong> <?php echo nl2br(htmlspecialchars((string) $report['environment_summary'])); ?></p>
                            <p class="mb-1"><strong>Water:</strong> <?php echo nl2br(htmlspecialchars((string) $report['water_summary'])); ?></p>
                            <p class="mb-1"><strong>Flock:</strong> <?php echo nl2br(htmlspecialchars((string) $report['flock_summary'])); ?></p>

                            <form class="mt-2" method="post" action="admin_inbox.php">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                <input type="hidden" name="action_type" value="review_report">
                                <input type="hidden" name="report_id" value="<?php echo (int) $report['id']; ?>">

                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <select name="review_status" class="form-select">
                                            <?php foreach (['Pending Review', 'Reviewed', 'Action Requested', 'Closed'] as $opt): ?>
                                                <option value="<?php echo $opt; ?>" <?php echo (($report['review_status'] ?? '') === $opt) ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" name="admin_note" class="form-control" placeholder="Admin feedback / action request" value="<?php echo htmlspecialchars((string) ($report['admin_note'] ?? '')); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <button class="btn btn-success w-100" type="submit">Save</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

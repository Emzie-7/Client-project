<section class="worker-overview-hero mb-3">
    <div class="worker-overview-hero__copy">
        <p class="worker-overview-eyebrow mb-2">Worker Workspace</p>
        <h3 class="mb-2"><?php echo htmlspecialchars((string) ($roleContent['hero_title'] ?? 'Worker Overview')); ?></h3>
        <p class="text-secondary mb-0"><?php echo htmlspecialchars((string) ($roleContent['hero_text'] ?? '')); ?></p>
    </div>
    <div class="worker-overview-hero__actions">
        <a class="btn btn-success" href="worker_hub.php"><?php echo htmlspecialchars(worker_workspace_label($workerRole)); ?></a>
        <?php if (!empty($workerCaps['view_reports'])): ?>
            <a class="btn btn-outline-secondary" href="worker_reports.php">Submitted Updates</a>
        <?php endif; ?>
    </div>
</section>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <section class="panel-card worker-focus-card h-100">
            <p class="worker-focus-card__label mb-2">Primary Workspace</p>
            <h5 class="mb-2"><?php echo htmlspecialchars(worker_workspace_label($workerRole)); ?></h5>
            <p class="text-secondary mb-0"><?php echo htmlspecialchars((string) ($roleContent['workspace_note'] ?? '')); ?></p>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="panel-card worker-focus-card h-100 <?php echo !empty($workerCaps['manage_orders']) ? 'worker-focus-card--primary' : ''; ?>">
            <p class="worker-focus-card__label mb-2"><?php echo htmlspecialchars((string) $queueSummary['label']); ?></p>
            <h5 class="mb-2"><?php echo (int) $queueSummary['value']; ?></h5>
            <p class="text-secondary mb-0"><?php echo htmlspecialchars((string) $queueSummary['note']); ?></p>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="panel-card worker-focus-card h-100">
            <p class="worker-focus-card__label mb-2">Submitted Updates</p>
            <h5 class="mb-2"><?php echo (int) $specialtyUpdatesCount; ?> saved</h5>
            <p class="text-secondary mb-0"><?php echo htmlspecialchars((string) ($roleContent['updates_note'] ?? '')); ?></p>
        </section>
    </div>
</div>

<?php if (!empty($workerCaps['manage_orders'])): ?>
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><div class="metric-card worker-queue-card worker-queue-card--a"><p class="muted-label mb-1">Received</p><p class="metric-value"><?php echo (int) $counts['received']; ?></p><p class="worker-queue-card__note mb-0">New requests</p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card worker-queue-card worker-queue-card--b"><p class="muted-label mb-1">Checking</p><p class="metric-value"><?php echo (int) $counts['checking']; ?></p><p class="worker-queue-card__note mb-0">Under review</p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card worker-queue-card worker-queue-card--a"><p class="muted-label mb-1">Available/Confirmed</p><p class="metric-value"><?php echo (int) $counts['available']; ?></p><p class="worker-queue-card__note mb-0">Ready to plan</p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card worker-queue-card worker-queue-card--b"><p class="muted-label mb-1">Ready</p><p class="metric-value"><?php echo (int) $counts['ready']; ?></p><p class="worker-queue-card__note mb-0">Awaiting handoff</p></div></div>
</div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <?php if (!empty($workerCaps['log_operations'])): ?>
    <div class="col-lg-6">
        <section class="panel-card h-100 worker-stream-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0">Latest Operations Logs</h6>
                <a class="btn btn-sm btn-outline-secondary" href="worker_log.php">Open Log</a>
            </div>
            <?php if (empty($latestLogs)): ?>
                <p class="mb-0">No logs yet.</p>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($latestLogs as $log): ?>
                        <div class="worker-list-item">
                            <strong><?php echo htmlspecialchars((string) $log['category']); ?></strong>
                            <?php if (!empty($log['reading_value'])): ?>
                                <span class="small text-secondary"> - <?php echo htmlspecialchars((string) $log['reading_value']); ?> <?php echo htmlspecialchars((string) ($log['unit'] ?? '')); ?></span>
                            <?php endif; ?>
                            <div class="small text-secondary"><?php echo htmlspecialchars((string) $log['summary']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <?php endif; ?>

    <?php if (!empty($workerCaps['manage_orders'])): ?>
    <div class="col-lg-6">
        <section class="panel-card h-100 worker-stream-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0">Pending Demand Responses</h6>
                <a class="btn btn-sm btn-success" href="worker_orders.php">Process Queue</a>
            </div>
            <?php if (empty($pendingDemands)): ?>
                <p class="mb-0">No pending demand right now.</p>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($pendingDemands as $d): ?>
                        <div class="worker-list-item">
                            <strong>Order #<?php echo (int) $d['id']; ?> - <?php echo htmlspecialchars((string) $d['customer_name']); ?></strong>
                            <div class="small text-secondary">Qty: <?php echo (int) $d['quantity']; ?> | Pickup: <?php echo htmlspecialchars((string) $d['pickup_date']); ?> <?php echo htmlspecialchars(format_time_ampm((string) $d['pickup_time'])); ?></div>
                            <div class="small"><strong>Status:</strong> <?php echo htmlspecialchars((string) $d['status']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <?php endif; ?>
</div>

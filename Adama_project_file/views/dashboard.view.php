<div class="admin-dashboard-hero mb-4">
    <div>
        <h3 class="mb-1">Admin Dashboard</h3>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="admin_inbox.php">Open Inbox</a>
        <a class="btn btn-outline-secondary" href="reports.php">Open Reports</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-card__header">
                <img src="../assets/p7.png" alt="Reports waiting" class="metric-card__icon">
                <p class="muted-label metric-card__label mb-0">Reports Waiting</p>
            </div>
            <div class="metric-card__summary">
                <p class="metric-value mb-0"><?php echo (int) ($decisionSummary['reports_waiting'] ?? 0); ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-card__header">
                <img src="../assets/p6.png" alt="Updates waiting" class="metric-card__icon">
                <p class="muted-label metric-card__label mb-0">Updates Waiting</p>
            </div>
            <div class="metric-card__summary">
                <p class="metric-value mb-0"><?php echo (int) ($decisionSummary['updates_waiting'] ?? 0); ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-card__header">
                <img src="../assets/p5.png" alt="Payment review queue" class="metric-card__icon">
                <p class="muted-label metric-card__label mb-0">Payment Review Queue</p>
            </div>
            <div class="metric-card__summary">
                <p class="metric-value mb-0"><?php echo (int) ($decisionSummary['payment_submissions_waiting'] ?? 0); ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-card__header">
                <img src="../assets/p7.png" alt="Action requested" class="metric-card__icon">
                <p class="muted-label metric-card__label mb-0">Action Requested</p>
            </div>
            <div class="metric-card__summary">
                <p class="metric-value mb-0"><?php echo (int) ($decisionSummary['action_requested'] ?? 0); ?></p>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="metric-card metric-card--compact">
            <div class="metric-card__header">
                <img src="../assets/p7.png" alt="Open alerts" class="metric-card__icon">
                <p class="muted-label metric-card__label mb-0">Open Alerts</p>
            </div>
            <p class="metric-value"><?php echo (int) ($decisionSummary['open_alerts'] ?? 0); ?></p>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="metric-card metric-card--compact">
            <div class="metric-card__header">
                <img src="../assets/p7.png" alt="Critical alerts" class="metric-card__icon">
                <p class="muted-label metric-card__label mb-0">Critical Alerts</p>
            </div>
            <p class="metric-value"><?php echo (int) ($decisionSummary['critical_alerts'] ?? 0); ?></p>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="metric-card metric-card--compact">
            <div class="metric-card__header">
                <img src="../assets/p5.png" alt="Orders in worker flow" class="metric-card__icon">
                <p class="muted-label metric-card__label mb-0">Orders In Worker Flow</p>
            </div>
            <p class="metric-value"><?php echo (int) ($decisionSummary['orders_in_worker_flow'] ?? 0); ?></p>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="panel-card h-100 admin-graph-card">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h6 class="mb-1">Worker Activity Summary</h6>
                    <p class="text-secondary mb-0">What workers have already completed across the system.</p>
                </div>
                <span class="admin-graph-card__pill">Completed Work</span>
            </div>
            <div class="admin-column-chart">
                <?php foreach ($workerActivityGraph as $item): ?>
                    <?php $height = $workerGraphMax > 0 ? max(10, (int) round(((int) $item['value'] / $workerGraphMax) * 100)) : 10; ?>
                    <div class="admin-column-chart__item">
                        <div class="admin-column-chart__value"><?php echo (int) $item['value']; ?></div>
                        <div class="admin-column-chart__track">
                            <div class="admin-column-chart__bar" style="height: <?php echo $height; ?>%;"></div>
                        </div>
                        <div class="admin-column-chart__label"><?php echo htmlspecialchars((string) $item['label']); ?></div>
                        <div class="admin-column-chart__note"><?php echo htmlspecialchars((string) $item['note']); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="panel-card h-100 admin-graph-card admin-graph-card--attention">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h6 class="mb-1">Needs Attention</h6>
                    <p class="text-secondary mb-0">Items that still need admin review, follow-up, or action.</p>
                </div>
                <span class="admin-graph-card__pill admin-graph-card__pill--attention">Attention Queue</span>
            </div>
            <?php
            $attentionTotal = array_sum(array_map(static function ($item) {
                return (int) ($item['value'] ?? 0);
            }, $attentionGraph));
            $circumference = 251.2;
            $progressOffset = 0.0;
            $chartColors = ['#f59e0b', '#ef4444', '#f97316', '#0ea5e9', '#6366f1'];
            ?>
            <div class="admin-donut-layout">
                <div class="admin-donut-chart-wrap">
                    <svg class="admin-donut-chart" viewBox="0 0 120 120" aria-label="Attention summary chart">
                        <circle class="admin-donut-chart__base" cx="60" cy="60" r="40"></circle>
                        <?php foreach ($attentionGraph as $index => $item): ?>
                            <?php
                            $value = (int) ($item['value'] ?? 0);
                            $portion = $attentionTotal > 0 ? $value / $attentionTotal : 0;
                            $dash = $portion * $circumference;
                            $gap = max(0, $circumference - $dash);
                            $color = $chartColors[$index % count($chartColors)];
                            ?>
                            <?php if ($dash > 0): ?>
                                <circle
                                    class="admin-donut-chart__segment"
                                    cx="60"
                                    cy="60"
                                    r="40"
                                    stroke="<?php echo htmlspecialchars($color); ?>"
                                    stroke-dasharray="<?php echo round($dash, 2); ?> <?php echo round($gap, 2); ?>"
                                    stroke-dashoffset="<?php echo round(-$progressOffset, 2); ?>"
                                ></circle>
                                <?php $progressOffset += $dash; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </svg>
                    <div class="admin-donut-chart__center">
                        <strong><?php echo (int) $attentionTotal; ?></strong>
                        <span>Total</span>
                    </div>
                </div>
                <div class="admin-donut-legend">
                <?php foreach ($attentionGraph as $index => $item): ?>
                    <?php $color = $chartColors[$index % count($chartColors)]; ?>
                    <div class="admin-donut-legend__item">
                        <span class="admin-donut-legend__swatch" style="background: <?php echo htmlspecialchars($color); ?>;"></span>
                        <div class="admin-donut-legend__copy">
                            <p class="admin-donut-legend__label mb-0"><?php echo htmlspecialchars((string) $item['label']); ?></p>
                            <p class="admin-donut-legend__note mb-0"><?php echo htmlspecialchars((string) $item['note']); ?></p>
                        </div>
                        <strong class="admin-donut-legend__value"><?php echo (int) $item['value']; ?></strong>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>
        </section>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-7">
        <section class="panel-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h6 class="mb-1">Specialty Updates Awaiting Admin</h6>
                </div>
                <a class="btn btn-sm btn-outline-secondary" href="admin_inbox.php">Review All</a>
            </div>
            <?php if (empty($pendingSpecialtyUpdates)): ?>
                <p class="mb-0 text-secondary">No pending worker updates right now.</p>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($pendingSpecialtyUpdates as $update): ?>
                        <div class="border rounded p-3">
                            <strong><?php echo htmlspecialchars((string) $update['title']); ?></strong>
                            <div class="small text-secondary"><?php echo htmlspecialchars((string) $update['worker_role']); ?> | <?php echo htmlspecialchars((string) $update['worker_email']); ?></div>
                            <div class="small text-secondary">Date: <?php echo htmlspecialchars((string) $update['work_date']); ?></div>
                            <div class="small"><strong>Status:</strong> <?php echo htmlspecialchars((string) $update['admin_review_status']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="panel-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="panel-card__title-wrap">
                    <img src="../assets/p7.png" alt="Reports" class="panel-card__icon">
                    <h6 class="mb-0">Reports Awaiting Admin</h6>
                </div>
                <a class="btn btn-sm btn-outline-secondary" href="admin_inbox.php">Open Inbox</a>
            </div>
            <?php if (empty($pendingReports)): ?>
                <p class="mb-0 text-secondary">No pending worker reports right now.</p>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($pendingReports as $report): ?>
                        <div class="border rounded p-3">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <strong>Report #<?php echo (int) $report['id']; ?></strong>
                                <span class="chip <?php echo chip_class((string) ($report['review_status'] ?? 'info')); ?>"><?php echo htmlspecialchars((string) ($report['review_status'] ?? 'Pending Review')); ?></span>
                            </div>
                            <div class="small text-secondary mt-1"><?php echo htmlspecialchars((string) ($report['worker_email'] ?? '')); ?></div>
                            <p class="mb-0 mt-2">Date: <?php echo htmlspecialchars((string) ($report['report_date'] ?? '')); ?><?php if (!empty($report['shift_label'])): ?> | Shift: <?php echo htmlspecialchars((string) $report['shift_label']); ?><?php endif; ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-12">
        <section class="panel-card">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h6 class="mb-1">Oversight Snapshot</h6>
                </div>
                <a class="btn btn-sm btn-outline-secondary" href="reports.php">View Full Oversight</a>
            </div>
            <div class="row g-3">
                <div class="col-sm-6 col-xl-3"><div class="metric-card metric-card--compact"><p class="muted-label mb-1">Active Workers</p><p class="metric-value"><?php echo (int) ($oversightSummary['active_workers'] ?? 0); ?></p></div></div>
                <div class="col-sm-6 col-xl-3"><div class="metric-card metric-card--compact"><p class="muted-label mb-1">Registered Customers</p><p class="metric-value"><?php echo (int) ($oversightSummary['customers_total'] ?? 0); ?></p></div></div>
                <div class="col-sm-6 col-xl-3"><div class="metric-card metric-card--compact"><p class="muted-label mb-1">Collected Orders</p><p class="metric-value"><?php echo (int) ($oversightSummary['collected_total'] ?? 0); ?></p></div></div>
                <div class="col-sm-6 col-xl-3"><div class="metric-card metric-card--compact"><p class="muted-label mb-1">Recorded Earnings</p><p class="metric-value"><?php echo number_format((float) ($oversightSummary['earnings_total'] ?? 0), 2); ?></p></div></div>
            </div>
        </section>
    </div>
</div>

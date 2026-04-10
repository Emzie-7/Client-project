<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h3 class="mb-0">Oversight Reports</h3>
    </div>
    <a class="btn btn-outline-secondary" href="admin_inbox.php">Open Operations Inbox</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Reports Total</p><p class="metric-value"><?php echo (int) $summary['reports_total']; ?></p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Reports Pending</p><p class="metric-value"><?php echo (int) $summary['reports_pending']; ?></p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Updates Total</p><p class="metric-value"><?php echo (int) $summary['updates_total']; ?></p></div></div>
    <div class="col-sm-6 col-xl-3"><div class="metric-card"><p class="muted-label mb-1">Updates Pending</p><p class="metric-value"><?php echo (int) $summary['updates_pending']; ?></p></div></div>
</div>

<section class="panel-card">
    <h6 class="mb-3">Worker Submitted Reports</h6>
    <?php if (empty($reports)): ?>
        <p class="mb-0">No worker reports available yet.</p>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($reports as $report): ?>
                <div class="border rounded p-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <strong>Report #<?php echo (int) $report['id']; ?> - <?php echo htmlspecialchars((string) $report['worker_email']); ?></strong>
                        <span class="badge text-bg-secondary"><?php echo htmlspecialchars((string) ($report['review_status'] ?? 'Pending Review')); ?></span>
                    </div>
                    <div class="small text-secondary mb-2">
                        Date: <?php echo htmlspecialchars((string) ($report['report_date'] ?? '')); ?>
                        <?php if (!empty($report['shift_label'])): ?>
                            | Shift: <?php echo htmlspecialchars((string) $report['shift_label']); ?>
                        <?php endif; ?>
                    </div>
                    <p class="mb-1"><strong>Health:</strong> <?php echo nl2br(htmlspecialchars((string) $report['health_summary'])); ?></p>
                    <p class="mb-1"><strong>Environment:</strong> <?php echo nl2br(htmlspecialchars((string) $report['environment_summary'])); ?></p>
                    <p class="mb-1"><strong>Water:</strong> <?php echo nl2br(htmlspecialchars((string) $report['water_summary'])); ?></p>
                    <p class="mb-1"><strong>Flock:</strong> <?php echo nl2br(htmlspecialchars((string) $report['flock_summary'])); ?></p>
                    <?php if (!empty($report['admin_note'])): ?>
                        <p class="mb-0"><strong>Admin Note:</strong> <?php echo nl2br(htmlspecialchars((string) $report['admin_note'])); ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="panel-card mt-3">
    <h6 class="mb-3">Specialty Update History</h6>
    <?php if (empty($specialtyUpdates)): ?>
        <p class="mb-0">No specialty updates available yet.</p>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($specialtyUpdates as $update): ?>
                <div class="border rounded p-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <strong><?php echo htmlspecialchars((string) $update['title']); ?> - <?php echo htmlspecialchars((string) $update['worker_role']); ?></strong>
                        <span class="badge text-bg-secondary"><?php echo htmlspecialchars((string) ($update['admin_review_status'] ?? 'Pending Review')); ?></span>
                    </div>
                    <div class="small text-secondary mb-2">
                        Worker: <?php echo htmlspecialchars((string) ($update['worker_email'] ?? '')); ?>
                        | Date: <?php echo htmlspecialchars((string) ($update['work_date'] ?? '')); ?>
                    </div>
                    <p class="mb-1"><?php echo nl2br(htmlspecialchars((string) ($update['summary'] ?? ''))); ?></p>
                    <?php if (!empty($update['admin_note'])): ?>
                        <p class="mb-0"><strong>Admin Note:</strong> <?php echo nl2br(htmlspecialchars((string) $update['admin_note'])); ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

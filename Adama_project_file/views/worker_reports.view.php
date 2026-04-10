<div class="worker-page worker-page--reports">
<div class="worker-page-hero worker-page-hero--reports mb-3">
    <p class="worker-page-hero__eyebrow mb-1">History</p>
    <h3 class="mb-1">Submitted Updates</h3>
    <p class="text-muted mb-0">Review your saved work and any admin feedback attached to it.</p>
</div>

<?php if (empty($reports) && empty($specialtyUpdates)): ?>
    <section class="panel-card worker-page-panel worker-page-panel--reports">
        <p class="mb-0">No submitted updates yet.</p>
    </section>
<?php else: ?>
    <?php if (!empty($specialtyUpdates)): ?>
        <div class="d-grid gap-3 mb-3">
            <?php foreach ($specialtyUpdates as $update): ?>
                <section class="panel-card worker-page-panel worker-page-panel--reports">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <strong><?php echo htmlspecialchars((string) $update['title']); ?></strong>
                        <span class="badge text-bg-secondary"><?php echo htmlspecialchars((string) $update['admin_review_status']); ?></span>
                    </div>
                    <p class="mb-1"><strong>Submitted:</strong> <?php echo htmlspecialchars((string) $update['created_at']); ?></p>
                    <p class="mb-1"><strong>Role:</strong> <?php echo htmlspecialchars((string) $update['worker_role']); ?></p>
                    <p class="mb-1"><strong>Summary:</strong> <?php echo nl2br(htmlspecialchars((string) $update['summary'])); ?></p>
                    <?php if (!empty($update['collaboration_summary'])): ?>
                        <div class="alert alert-light mt-2 mb-2 border">
                            <strong>Linked coworker input:</strong> <?php echo nl2br(htmlspecialchars((string) $update['collaboration_summary'])); ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($update['admin_note'])): ?>
                        <div class="alert alert-info mt-2 mb-0">
                            <strong>Admin feedback:</strong> <?php echo nl2br(htmlspecialchars((string) $update['admin_note'])); ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="d-grid gap-3">
        <?php foreach ($reports as $report): ?>
            <section class="panel-card worker-page-panel worker-page-panel--reports">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <strong>Report #<?php echo (int) $report['id']; ?></strong>
                    <span class="badge text-bg-secondary"><?php echo htmlspecialchars((string) $report['review_status']); ?></span>
                </div>
                <p class="mb-1"><strong>Submitted:</strong> <?php echo htmlspecialchars((string) $report['created_at']); ?></p>
                <p class="mb-1"><strong>Health:</strong> <?php echo nl2br(htmlspecialchars((string) $report['health_summary'])); ?></p>
                <p class="mb-1"><strong>Environment:</strong> <?php echo nl2br(htmlspecialchars((string) $report['environment_summary'])); ?></p>
                <p class="mb-1"><strong>Water:</strong> <?php echo nl2br(htmlspecialchars((string) $report['water_summary'])); ?></p>
                <p class="mb-1"><strong>Flock:</strong> <?php echo nl2br(htmlspecialchars((string) $report['flock_summary'])); ?></p>
                <?php if (!empty($report['admin_note'])): ?>
                    <div class="alert alert-info mt-2 mb-0">
                        <strong>Admin feedback:</strong> <?php echo nl2br(htmlspecialchars((string) $report['admin_note'])); ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</div>

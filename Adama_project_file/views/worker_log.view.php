<div class="mb-3">
    <h3 class="mb-1">Operations Log</h3>
    <p class="text-muted mb-0">Log observations based on your assigned worker role.</p>
</div>

<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endforeach; ?>

<div class="row g-3">
    <div class="col-lg-5">
        <section class="panel-card">
            <h6 class="mb-3">New Log Entry</h6>
            <form method="post" action="worker_log.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">

                <div class="mb-2">
                    <label class="form-label">Category *</label>
                    <select name="category" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach ($allowedCategories as $c): ?>
                            <option value="<?php echo $c; ?>"><?php echo $c; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-7">
                        <label class="form-label">Reading Value</label>
                        <input type="text" name="reading_value" class="form-control" placeholder="e.g. 29.5">
                    </div>
                    <div class="col-5">
                        <label class="form-label">Unit</label>
                        <input type="text" name="unit" class="form-control" placeholder="e.g. C, %">
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label">Summary *</label>
                    <textarea name="summary" class="form-control" rows="4" required></textarea>
                </div>

                <button class="btn btn-success" type="submit">Save Log</button>
            </form>
        </section>
    </div>

    <div class="col-lg-7">
        <section class="panel-card h-100">
            <h6 class="mb-3">Recent Logs</h6>
            <?php if (empty($logs)): ?>
                <p class="mb-0">No logs yet.</p>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($logs as $log): ?>
                        <div class="border rounded p-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong><?php echo htmlspecialchars((string) $log['category']); ?></strong>
                                <small class="text-secondary"><?php echo htmlspecialchars((string) $log['logged_at']); ?></small>
                            </div>
                            <?php if (!empty($log['reading_value'])): ?>
                                <div class="small text-secondary">Reading: <?php echo htmlspecialchars((string) $log['reading_value']); ?> <?php echo htmlspecialchars((string) ($log['unit'] ?? '')); ?></div>
                            <?php endif; ?>
                            <div class="small"><?php echo nl2br(htmlspecialchars((string) $log['summary'])); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

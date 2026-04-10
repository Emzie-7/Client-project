<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="mb-0">Water Monitoring</h3>
    <?php if (!empty($canManageWaterMetrics)): ?>
        <span class="badge text-bg-success">Worker Metrics</span>
    <?php endif; ?>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <section class="panel-card mb-3">
            <h6 class="mb-3">Consumption by House</h6>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr><th>House</th><th>Today</th><th>7-day Avg</th><th>Pressure</th><th>Quality</th><?php if (!empty($canManageWaterMetrics)): ?><th>Actions</th><?php endif; ?></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($waterRows as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['house']); ?></td>
                            <td><?php echo number_format((int) $row['today_liters']); ?> L</td>
                            <td><?php echo number_format((int) $row['avg_7d_liters']); ?> L</td>
                            <td><?php echo number_format((float) $row['pressure_bar'], 1); ?> bar</td>
                            <td><span class="chip <?php echo chip_class((string) $row['quality']); ?>"><?php echo htmlspecialchars($row['quality']); ?></span></td>
                            <?php if (!empty($canManageWaterMetrics)): ?>
                            <td class="d-flex gap-1">
                                    <a class="btn btn-sm btn-outline-secondary" href="water.php?edit=<?php echo (int) $row['id']; ?>">Edit</a>
                                    <form method="post" action="water.php" onsubmit="return confirm('Delete this metric record?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                        <input type="hidden" name="action_type" value="delete_metrics">
                                        <input type="hidden" name="record_id" value="<?php echo (int) $row['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if (!empty($canManageWaterMetrics)): ?>
        <section class="panel-card">
            <h6 class="mb-3"><?php echo (int) ($editing['id'] ?? 0) > 0 ? 'Edit Water Metric' : 'Log Water Metric'; ?></h6>
            <form method="post" action="water.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="action_type" value="save_metrics">
                <input type="hidden" name="record_id" value="<?php echo (int) ($editing['id'] ?? 0); ?>">

                <div class="row g-2">
                    <div class="col-md-3"><label class="form-label">House</label><input class="form-control" name="house" value="<?php echo htmlspecialchars((string) ($editing['house'] ?? '')); ?>" required></div>
                    <div class="col-md-3"><label class="form-label">Today (L)</label><input type="number" class="form-control" name="today_liters" min="0" value="<?php echo htmlspecialchars((string) ($editing['today_liters'] ?? '')); ?>" required></div>
                    <div class="col-md-3"><label class="form-label">7-day Avg (L)</label><input type="number" class="form-control" name="avg_7d_liters" min="0" value="<?php echo htmlspecialchars((string) ($editing['avg_7d_liters'] ?? '')); ?>" required></div>
                    <div class="col-md-3"><label class="form-label">Pressure (bar)</label><input type="number" step="0.1" class="form-control" name="pressure_bar" min="0" value="<?php echo htmlspecialchars((string) ($editing['pressure_bar'] ?? '')); ?>" required></div>
                </div>

                <div class="row g-2 mt-1">
                    <?php $qualityValue = (string) ($editing['quality'] ?? 'Good'); ?>
                    <div class="col-md-4">
                        <label class="form-label">Quality</label>
                        <select class="form-select" name="quality">
                            <option value="Good" <?php echo $qualityValue === 'Good' ? 'selected' : ''; ?>>Good</option>
                            <option value="Low Pressure" <?php echo $qualityValue === 'Low Pressure' ? 'selected' : ''; ?>>Low Pressure</option>
                            <option value="Critical" <?php echo $qualityValue === 'Critical' ? 'selected' : ''; ?>>Critical</option>
                        </select>
                    </div>
                    <div class="col-md-8 d-flex align-items-end gap-2">
                        <button class="btn btn-success w-100" type="submit"><?php echo (int) ($editing['id'] ?? 0) > 0 ? 'Update Metric' : 'Save Metric'; ?></button>
                        <?php if ((int) ($editing['id'] ?? 0) > 0): ?><a class="btn btn-outline-secondary" href="water.php">Cancel</a><?php endif; ?>
                    </div>
                </div>
            </form>
        </section>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <section class="panel-card">
            <h6 class="mb-3">Water Settings</h6>
            <?php if (!empty($canManageWaterSettings)): ?>
            <form method="post" action="water.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="action_type" value="save_settings">

                <div class="mb-2"><label class="form-label">Chlorine Target (ppm)</label><input name="chlorine_target" class="form-control" type="number" step="0.1" value="<?php echo htmlspecialchars((string) $waterSettings['chlorine_target']); ?>"></div>
                <div class="mb-2">
                    <label class="form-label">Flush Interval</label>
                    <select name="flush_interval" class="form-select">
                        <option <?php echo $waterSettings['flush_interval'] === 'Daily' ? 'selected' : ''; ?>>Daily</option>
                        <option <?php echo $waterSettings['flush_interval'] === 'Twice Daily' ? 'selected' : ''; ?>>Twice Daily</option>
                        <option <?php echo $waterSettings['flush_interval'] === 'Weekly' ? 'selected' : ''; ?>>Weekly</option>
                    </select>
                </div>
                <button class="btn btn-success w-100" type="submit">Save Settings</button>
            </form>
            <?php else: ?>
                <div class="small text-secondary">
                    <p class="mb-2"><strong>Chlorine Target:</strong> <?php echo htmlspecialchars((string) $waterSettings['chlorine_target']); ?> ppm</p>
                    <p class="mb-0"><strong>Flush Interval:</strong> <?php echo htmlspecialchars((string) $waterSettings['flush_interval']); ?></p>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<section class="panel-card mt-3">
    <h6 class="mb-3">Recent Worker Water Submissions</h6>
    <?php if (empty($workerWaterLogs)): ?>
        <p class="mb-0 text-secondary">No water submissions from workers yet.</p>
    <?php else: ?>
        <div class="d-grid gap-2">
            <?php foreach ($workerWaterLogs as $log): ?>
                <div class="border rounded p-2">
                    <div class="small text-secondary"><?php echo htmlspecialchars((string) $log['worker_email']); ?> | <?php echo htmlspecialchars((string) $log['logged_at']); ?></div>
                    <div><?php echo nl2br(htmlspecialchars((string) $log['summary'])); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

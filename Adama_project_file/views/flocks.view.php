<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="mb-0">Flock Management</h3>
    <?php if (!empty($canManageFlocks)): ?>
        <span class="badge text-bg-success">Worker-Owned</span>
    <?php endif; ?>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <section class="panel-card">
            <h6 class="mb-3">Active Flocks</h6>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead>
                        <tr>
                            <th>Batch ID</th>
                            <th>House</th>
                            <th>Age</th>
                            <th>Birds</th>
                            <th>Price</th>
                            <th>Status</th>
                            <?php if (!empty($canManageFlocks)): ?>
                                <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($flocks as $flock): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($flock['batch_id']); ?></td>
                            <td><?php echo htmlspecialchars($flock['house']); ?></td>
                            <td><?php echo (int) $flock['age_days']; ?></td>
                            <td><?php echo number_format((int) $flock['birds']); ?></td>
                            <td><?php echo htmlspecialchars(format_xaf((float) ($flock['price_xaf'] ?? 0))); ?></td>
                            <td><span class="chip <?php echo chip_class((string) $flock['status']); ?>"><?php echo htmlspecialchars($flock['status']); ?></span></td>
                            <?php if (!empty($canManageFlocks)): ?>
                            <td class="d-flex gap-1">
                                    <a class="btn btn-sm btn-outline-secondary" href="flocks.php?edit=<?php echo (int) $flock['id']; ?>">Edit</a>
                                    <form method="post" action="flocks.php" onsubmit="return confirm('Delete this record?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                        <input type="hidden" name="action_type" value="delete">
                                        <input type="hidden" name="record_id" value="<?php echo (int) $flock['id']; ?>">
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
    </div>

    <?php if (!empty($canManageFlocks)): ?>
    <div class="col-lg-4">
        <section class="panel-card">
            <h6 class="mb-3"><?php echo (int) ($editing['id'] ?? 0) > 0 ? 'Edit Flock' : 'Create Flock Record'; ?></h6>
            <form method="post" action="flocks.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="action_type" value="save">
                <input type="hidden" name="record_id" value="<?php echo (int) ($editing['id'] ?? 0); ?>">

                <div class="mb-2"><label class="form-label">Batch ID</label><input name="batch_id" class="form-control" value="<?php echo htmlspecialchars((string) ($editing['batch_id'] ?? '')); ?>" required></div>
                <div class="mb-2"><label class="form-label">Breed</label><input name="breed" class="form-control" value="<?php echo htmlspecialchars((string) ($editing['breed'] ?? '')); ?>"></div>
                <div class="mb-2"><label class="form-label">House</label><input name="house" class="form-control" value="<?php echo htmlspecialchars((string) ($editing['house'] ?? '')); ?>" required></div>

                <div class="row g-2">
                    <div class="col"><label class="form-label">Placement Date</label><input name="placement_date" type="date" class="form-control" value="<?php echo htmlspecialchars((string) ($editing['placement_date'] ?? '')); ?>"></div>
                    <div class="col"><label class="form-label">Birds</label><input name="birds" type="number" min="1" class="form-control" value="<?php echo htmlspecialchars((string) ($editing['birds'] ?? '')); ?>" required></div>
                </div>
                <div class="mb-2 mt-2"><label class="form-label">Price Per Bird (XAF)</label><input name="price_xaf" type="number" min="0" step="0.01" class="form-control" value="<?php echo htmlspecialchars((string) ($editing['price_xaf'] ?? '')); ?>" required></div>

                <div class="mb-2 mt-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php $statusValue = (string) ($editing['status'] ?? 'Active'); ?>
                        <option value="Active" <?php echo $statusValue === 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Ready for Market" <?php echo $statusValue === 'Ready for Market' ? 'selected' : ''; ?>>Ready for Market</option>
                        <option value="Closed" <?php echo $statusValue === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </div>

                <div class="d-grid gap-2 mt-3">
                    <button class="btn btn-success" type="submit"><?php echo (int) ($editing['id'] ?? 0) > 0 ? 'Update Flock' : 'Save Flock'; ?></button>
                    <?php if ((int) ($editing['id'] ?? 0) > 0): ?><a class="btn btn-outline-secondary" href="flocks.php">Cancel Edit</a><?php endif; ?>
                </div>
            </form>
        </section>
    </div>
    <?php endif; ?>
</div>

<section class="panel-card mt-3">
    <h6 class="mb-3">Recent Worker Flock Submissions</h6>
    <?php if (empty($workerFlockLogs)): ?>
        <p class="mb-0 text-secondary">No flock submissions from workers yet.</p>
    <?php else: ?>
        <div class="d-grid gap-2">
            <?php foreach ($workerFlockLogs as $log): ?>
                <div class="border rounded p-2">
                    <div class="small text-secondary"><?php echo htmlspecialchars((string) $log['worker_email']); ?> | <?php echo htmlspecialchars((string) $log['logged_at']); ?></div>
                    <div><?php echo nl2br(htmlspecialchars((string) $log['summary'])); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

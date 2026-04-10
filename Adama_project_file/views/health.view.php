<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="mb-0">Health and Mortality</h3>
    <?php if (!empty($canManageHealth)): ?>
        <span class="badge text-bg-success">Worker-Owned</span>
    <?php endif; ?>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <section class="panel-card">
            <h6 class="mb-3">Recent Health Events</h6>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead><tr><th>Date</th><th>House</th><th>Event</th><th>Count</th><th>Action</th><?php if (!empty($canManageHealth)): ?><th>Actions</th><?php endif; ?></tr></thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($event['event_date']); ?></td>
                            <td><?php echo htmlspecialchars($event['house']); ?></td>
                            <td><?php echo htmlspecialchars($event['event']); ?></td>
                            <td><?php echo number_format((int) $event['count']); ?></td>
                            <td><?php echo htmlspecialchars($event['action']); ?></td>
                            <?php if (!empty($canManageHealth)): ?>
                            <td class="d-flex gap-1">
                                    <a class="btn btn-sm btn-outline-secondary" href="health.php?edit=<?php echo (int) $event['id']; ?>">Edit</a>
                                    <form method="post" action="health.php" onsubmit="return confirm('Delete this health event?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                        <input type="hidden" name="action_type" value="delete">
                                        <input type="hidden" name="record_id" value="<?php echo (int) $event['id']; ?>">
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

    <?php if (!empty($canManageHealth)): ?>
    <div class="col-lg-4">
        <section class="panel-card">
            <h6 class="mb-3"><?php echo (int) ($editing['id'] ?? 0) > 0 ? 'Edit Health Event' : 'Add Health Event'; ?></h6>
            <form method="post" action="health.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="action_type" value="save">
                <input type="hidden" name="record_id" value="<?php echo (int) ($editing['id'] ?? 0); ?>">

                <div class="mb-2"><label class="form-label">Date</label><input name="event_date" type="date" class="form-control" value="<?php echo htmlspecialchars((string) ($editing['event_date'] ?? date('Y-m-d'))); ?>"></div>
                <div class="mb-2"><label class="form-label">Event</label><input name="event_name" class="form-control" value="<?php echo htmlspecialchars((string) ($editing['event'] ?? '')); ?>" required></div>

                <div class="mb-2">
                    <label class="form-label">House</label>
                    <select name="house" class="form-select">
                        <?php $houseVal = (string) ($editing['house'] ?? 'A1'); ?>
                        <option <?php echo $houseVal === 'A1' ? 'selected' : ''; ?>>A1</option>
                        <option <?php echo $houseVal === 'A2' ? 'selected' : ''; ?>>A2</option>
                        <option <?php echo $houseVal === 'B1' ? 'selected' : ''; ?>>B1</option>
                        <option <?php echo $houseVal === 'B2' ? 'selected' : ''; ?>>B2</option>
                    </select>
                </div>

                <div class="mb-2"><label class="form-label">Affected Birds</label><input name="count" type="number" min="0" class="form-control" value="<?php echo htmlspecialchars((string) ($editing['count'] ?? 0)); ?>"></div>
                <div class="mb-2"><label class="form-label">Action Taken</label><input name="action_taken" class="form-control" value="<?php echo htmlspecialchars((string) ($editing['action'] ?? '')); ?>"></div>

                <div class="d-grid gap-2">
                    <button class="btn btn-success w-100" type="submit"><?php echo (int) ($editing['id'] ?? 0) > 0 ? 'Update Event' : 'Save Event'; ?></button>
                    <?php if ((int) ($editing['id'] ?? 0) > 0): ?><a class="btn btn-outline-secondary" href="health.php">Cancel Edit</a><?php endif; ?>
                </div>
            </form>
        </section>
    </div>
    <?php endif; ?>
</div>

<section class="panel-card mt-3">
    <h6 class="mb-3">Recent Worker Health Submissions</h6>
    <?php if (empty($workerHealthLogs)): ?>
        <p class="mb-0 text-secondary">No health submissions from workers yet.</p>
    <?php else: ?>
        <div class="d-grid gap-2">
            <?php foreach ($workerHealthLogs as $log): ?>
                <div class="border rounded p-2">
                    <div class="small text-secondary"><?php echo htmlspecialchars((string) $log['worker_email']); ?> | <?php echo htmlspecialchars((string) $log['logged_at']); ?></div>
                    <div><?php echo nl2br(htmlspecialchars((string) $log['summary'])); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

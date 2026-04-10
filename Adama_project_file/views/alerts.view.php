<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="mb-0">Alert Center</h3>
    <form method="post" action="alerts.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
        <input type="hidden" name="action_type" value="mark_all_read">
        <button class="btn btn-outline-secondary" type="submit">Mark All as Read</button>
    </form>
</div>

<section class="panel-card">
    <div class="table-responsive">
        <table class="table table-clean">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Category</th>
                    <th>Message</th>
                    <th>Severity</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($alerts)): ?>
                <tr>
                    <td colspan="5" class="text-center text-secondary">No alerts yet.</td>
                </tr>
                <?php endif; ?>
                <?php foreach ($alerts as $alert): ?>
                <?php $isRead = strtolower((string) ($alert['status'] ?? '')) === 'read'; ?>
                <tr>
                    <td><?php echo htmlspecialchars($alert['time']); ?></td>
                    <td><?php echo htmlspecialchars($alert['category']); ?></td>
                    <td><?php echo htmlspecialchars($alert['message']); ?></td>
                    <td>
                        <span class="chip <?php echo chip_class((string)$alert['severity']); ?>">
                            <?php echo htmlspecialchars($alert['severity']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="chip <?php echo $isRead ? 'chip-read' : 'chip-unread'; ?>">
                            <?php echo $isRead ? 'Read' : 'Unread'; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

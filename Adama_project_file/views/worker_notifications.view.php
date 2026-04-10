<div class="customer-hero mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h3 class="mb-1">Worker Notifications</h3>
        <p class="mb-0 text-secondary">Admin role updates and report feedback alerts.</p>
    </div>

    <form method="post" action="worker_notifications.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
        <input type="hidden" name="action_type" value="mark_all_read">
        <button class="btn btn-outline-secondary" type="submit">Mark All Read</button>
    </form>
</div>

<?php if (empty($alerts)): ?>
    <section class="panel-card">
        <p class="mb-0">No notifications available yet.</p>
    </section>
<?php else: ?>
    <div class="d-grid gap-2">
        <?php foreach ($alerts as $note): ?>
            <section class="panel-card">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <h6 class="mb-1"><?php echo htmlspecialchars((string) ($note['title'] ?? 'Update')); ?></h6>
                    <div class="d-flex gap-2 align-items-center">
                        <?php if ((int) ($note['is_read'] ?? 0) === 0): ?>
                            <span class="badge text-bg-warning">Unread</span>
                        <?php endif; ?>
                        <span class="badge text-bg-<?php echo htmlspecialchars((string) ($note['type'] ?? 'info')); ?>"><?php echo ucfirst(htmlspecialchars((string) ($note['type'] ?? 'info'))); ?></span>
                    </div>
                </div>
                <p class="mb-1"><?php echo htmlspecialchars((string) ($note['message'] ?? '')); ?></p>
                <small class="text-secondary"><?php echo htmlspecialchars((string) ($note['created_at'] ?? '')); ?></small>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

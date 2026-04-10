<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="mb-0">System Settings</h3>
    <span class="badge text-bg-primary">Database Connected</span>
</div>

<div class="row g-3">

    <!-- FARM PROFILE FORM -->
    <div class="col-lg-6">
        <section class="panel-card">
            <h6 class="mb-3">Farm Profile</h6>
            <form method="post" action="settings.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">

                <div class="mb-2">
                    <label class="form-label">Farm Name</label>
                    <input name="farm_name" class="form-control" value="<?php echo htmlspecialchars((string) $settings['farm_name']); ?>" required>
                </div>

                <div class="mb-2">
                    <label class="form-label">Location</label>
                    <input name="location" class="form-control" value="<?php echo htmlspecialchars((string) $settings['location']); ?>" required>
                </div>

                <div class="mb-2">
                    <label class="form-label">Timezone</label>
                    <select name="timezone" class="form-select">
                        <?php foreach ($timezoneOptions as $timezoneOption): ?>
                            <option value="<?php echo htmlspecialchars($timezoneOption); ?>" <?php echo (string) $settings['timezone'] === $timezoneOption ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($timezoneOption); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <h6 class="mt-4 mb-2">Notification Preferences</h6>

                <div class="form-check mb-2">
                    <input class="form-check-input" name="sms_critical" type="checkbox" <?php echo (int) $settings['sms_critical'] === 1 ? 'checked' : ''; ?>>
                    <label class="form-check-label">SMS for critical alerts</label>
                </div>

                <div class="form-check mb-2">
                    <input class="form-check-input" name="email_daily" type="checkbox" <?php echo (int) $settings['email_daily'] === 1 ? 'checked' : ''; ?>>
                    <label class="form-check-label">Email daily summary</label>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" name="push_warning" type="checkbox" <?php echo (int) $settings['push_warning'] === 1 ? 'checked' : ''; ?>>
                    <label class="form-check-label">Push warning alerts</label>
                </div>

                <h6 class="mt-4 mb-2">Customer Portal Maintenance</h6>

                <div class="form-check mb-2">
                    <input class="form-check-input" name="customer_maintenance_mode" type="checkbox" <?php echo (int) ($settings['customer_maintenance_mode'] ?? 0) === 1 ? 'checked' : ''; ?>>
                    <label class="form-check-label">Enable maintenance mode for customer pages only</label>
                </div>

                <div class="mb-2">
                    <label class="form-label">Maintenance Title</label>
                    <input name="customer_maintenance_title" class="form-control" value="<?php echo htmlspecialchars((string) ($settings['customer_maintenance_title'] ?? 'Scheduled Maintenance')); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Maintenance Message</label>
                    <textarea name="customer_maintenance_message" class="form-control" rows="4"><?php echo htmlspecialchars((string) ($settings['customer_maintenance_message'] ?? 'The customer portal is temporarily unavailable while maintenance is in progress. Please check back shortly.')); ?></textarea>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Maintenance Start</label>
                        <input name="customer_maintenance_start_at" type="datetime-local" class="form-control" value="<?php echo !empty($settings['customer_maintenance_start_at']) ? htmlspecialchars(date('Y-m-d\TH:i', strtotime((string) $settings['customer_maintenance_start_at']))) : ''; ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Maintenance End</label>
                        <input name="customer_maintenance_end_at" type="datetime-local" class="form-control" value="<?php echo !empty($settings['customer_maintenance_end_at']) ? htmlspecialchars(date('Y-m-d\TH:i', strtotime((string) $settings['customer_maintenance_end_at']))) : ''; ?>">
                    </div>
                </div>

                <div class="form-check mt-3 mb-2">
                    <input class="form-check-input" name="customer_maintenance_notify_customers" type="checkbox" <?php echo (int) ($settings['customer_maintenance_notify_customers'] ?? 0) === 1 ? 'checked' : ''; ?>>
                    <label class="form-check-label">Email customers 3 days before the maintenance start</label>
                </div>

                <?php if (!empty($settings['customer_maintenance_notice_sent_at'])): ?>
                    <p class="small text-secondary mb-3">Last notice sent: <?php echo htmlspecialchars((string) $settings['customer_maintenance_notice_sent_at']); ?></p>
                <?php endif; ?>

                <button class="btn btn-success w-100" type="submit">Save Changes</button>
            </form>
        </section>
    </div>

    <!-- BACKEND STATUS -->
    <div class="col-lg-6">
        <section class="panel-card">
            <h6 class="mb-3">Backend Status</h6>
            <p class="mb-2">Authentication: <span class="chip ok">Active</span></p>
            <p class="mb-2">CSRF Protection: <span class="chip ok">Enabled</span></p>
            <p class="mb-2">Database Write Handlers: <span class="chip ok">Enabled</span></p>
            <p class="mb-0">Session User: <strong><?php echo htmlspecialchars((string) (current_user()['email'] ?? '')); ?></strong></p>
        </section>
    </div>

</div>

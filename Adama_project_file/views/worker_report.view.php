<div class="worker-page worker-page--report">
<div class="worker-page-hero worker-page-hero--report mb-3">
    <p class="worker-page-hero__eyebrow mb-1">Report</p>
    <h3 class="mb-1">Generate Daily/Shift Report</h3>
    <p class="text-muted mb-0">Complete the shift record with the main checks and actions taken.</p>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<section class="panel-card worker-page-panel worker-page-panel--report">
    <form method="post" action="worker_report.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label">Report Date *</label>
                <input type="date" name="report_date" class="form-control" value="<?php echo htmlspecialchars($reportDate); ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Shift</label>
                <select name="shift_label" class="form-select">
                    <?php foreach (['Day', 'Night', 'Morning', 'Evening'] as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo $shiftLabel === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Health Summary *</label>
            <textarea name="health_summary" class="form-control" rows="3" required><?php echo htmlspecialchars($healthSummary); ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Environment Summary *</label>
            <textarea name="environment_summary" class="form-control" rows="3" required><?php echo htmlspecialchars($environmentSummary); ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Water Summary *</label>
            <textarea name="water_summary" class="form-control" rows="3" required><?php echo htmlspecialchars($waterSummary); ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Flock Summary *</label>
            <textarea name="flock_summary" class="form-control" rows="3" required><?php echo htmlspecialchars($flockSummary); ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Issues Observed</label>
            <textarea name="issues" class="form-control" rows="3"><?php echo htmlspecialchars($issues); ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Actions Taken</label>
            <textarea name="actions_taken" class="form-control" rows="3"><?php echo htmlspecialchars($actionsTaken); ?></textarea>
        </div>

        <button class="btn btn-success" type="submit">Send to Admin</button>
    </form>
</section>
</div>

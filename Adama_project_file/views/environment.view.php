<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="mb-0">Environment Control</h3>
    <?php if (!empty($canManageEnvironment)): ?>
        <span class="badge text-bg-success">Worker-Owned</span>
    <?php endif; ?>
</div>

<div class="row g-3">
    <div class="<?php echo !empty($canManageEnvironment) ? 'col-lg-7' : 'col-lg-12'; ?>">
        <section class="panel-card mb-3">
            <h6 class="mb-3">Climate Targets</h6>
            <div class="table-responsive">
                <table class="table table-clean">
                    <thead><tr><th>Age Range</th><th>Temp Target</th><th>Humidity</th><th>Airflow</th></tr></thead>
                    <tbody>
                        <tr><td>Day 1-7</td><td>32-34 degC</td><td>60-70%</td><td>Low</td></tr>
                        <tr><td>Day 8-21</td><td>28-31 degC</td><td>55-65%</td><td>Medium</td></tr>
                        <tr><td>Day 22-42</td><td>24-28 degC</td><td>50-60%</td><td>High</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if (!empty($canManageEnvironment)): ?>
        <section class="panel-card">
            <h6 class="mb-3">Log New Reading</h6>
            <form method="post" action="environment.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label">House</label><input name="house" class="form-control" placeholder="A1" required></div>
                    <div class="col-md-4"><label class="form-label">Temp (degC)</label><input type="number" step="0.1" min="0" name="temp" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">Humidity (%)</label><input type="number" min="0" max="100" name="humidity" class="form-control" required></div>
                </div>
                <div class="row g-2 mt-1">
                    <div class="col-md-6"><label class="form-label">Ammonia (ppm)</label><input type="number" step="0.1" min="0" name="ammonia_ppm" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Fan Speed (%)</label><input type="number" min="0" max="100" name="fan_speed" class="form-control" required></div>
                </div>
                <button class="btn btn-success mt-3" type="submit">Save Reading</button>
            </form>
        </section>
        <?php endif; ?>
    </div>

    <div class="<?php echo !empty($canManageEnvironment) ? 'col-lg-5' : 'col-lg-12'; ?>">
        <section class="panel-card">
            <h6 class="mb-3">Current Sensor Data</h6>
            <?php if (!empty($environmentRows)): ?>
                <?php foreach ($environmentRows as $row): ?>
                <div class="border rounded p-2 mb-2">
                    <p class="mb-1"><strong>House <?php echo htmlspecialchars($row['name']); ?></strong></p>
                    <p class="mb-1">Temp: <strong><?php echo number_format((float)$row['temp'], 1); ?> degC</strong></p>
                    <p class="mb-1">Humidity: <strong><?php echo (int)$row['humidity']; ?>%</strong></p>
                    <p class="mb-1">Ammonia: <strong><?php echo number_format((float)$row['ammonia_ppm'], 1); ?> ppm</strong></p>
                    <p class="mb-0">Fan Speed: <strong><?php echo (int)$row['fan_speed']; ?>%</strong></p>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <?php $first = $houses[0]; ?>
                <p class="mb-1">Temp: <strong><?php echo number_format((float)$first['temp'], 1); ?> degC</strong></p>
                <p class="mb-1">Humidity: <strong><?php echo (int)$first['humidity']; ?>%</strong></p>
                <p class="mb-1">Ammonia: <strong>14 ppm</strong></p>
                <p class="mb-0">Fan Speed: <strong>72%</strong></p>
            <?php endif; ?>
        </section>
    </div>
</div>

<section class="panel-card mt-3">
    <h6 class="mb-3">Recent Worker Environment Submissions</h6>
    <?php if (empty($workerEnvironmentLogs)): ?>
        <p class="mb-0 text-secondary">No environment submissions from workers yet.</p>
    <?php else: ?>
        <div class="d-grid gap-2">
            <?php foreach ($workerEnvironmentLogs as $log): ?>
                <div class="border rounded p-2">
                    <div class="small text-secondary"><?php echo htmlspecialchars((string) $log['worker_email']); ?> | <?php echo htmlspecialchars((string) $log['logged_at']); ?></div>
                    <div><?php echo nl2br(htmlspecialchars((string) $log['summary'])); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

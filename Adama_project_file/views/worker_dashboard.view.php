<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h3 class="mb-1">Worker Dashboard</h3>
        <p class="text-muted mb-0">Monitor and process customer orders efficiently.</p>
    </div>
    <a href="worker_orders.php" class="btn btn-success btn-sm">Manage Orders</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <p class="muted-label mb-1">Active Orders</p>
            <p class="metric-value"><?php echo $counts['active']; ?></p>
            <p class="metric-trend text-success">Need attention</p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <p class="muted-label mb-1">Pending</p>
            <p class="metric-value"><?php echo $counts['pending']; ?></p>
            <p class="metric-trend text-warning">New requests</p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <p class="muted-label mb-1">Ready</p>
            <p class="metric-value"><?php echo $counts['ready']; ?></p>
            <p class="metric-trend text-success">Ready for pickup</p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <p class="muted-label mb-1">Collected</p>
            <p class="metric-value"><?php echo $counts['collected']; ?></p>
            <p class="metric-trend text-secondary">Awaiting completion</p>
        </div>
    </div>
</div>

<section class="panel-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0">Today's Pickup Queue</h6>
        <a href="worker_completed.php" class="btn btn-outline-secondary btn-sm">Completed Orders</a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Qty</th>
                <th>Pickup Time</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($todayPickups)): ?>
                <tr><td colspan="6" class="text-center">No pickups scheduled today.</td></tr>
            <?php else: ?>
                <?php foreach ($todayPickups as $order): ?>
                    <tr>
                        <td><?php echo (int) $order['id']; ?></td>
                        <td><?php echo htmlspecialchars((string) $order['customer_name']); ?></td>
                        <td><?php echo htmlspecialchars((string) $order['customer_phone']); ?></td>
                        <td><?php echo (int) $order['quantity']; ?></td>
                        <td><?php echo htmlspecialchars(format_time_ampm((string) $order['pickup_time'])); ?></td>
                        <td><?php echo htmlspecialchars((string) $order['status']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

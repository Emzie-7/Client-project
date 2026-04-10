<div class="mb-3 d-flex justify-content-between align-items-center">
    <div>
        <h3 class="mb-1">Completed Orders</h3>
        <p class="text-muted mb-0">Archive of finalized customer pickups.</p>
    </div>
    <a href="worker_orders.php" class="btn btn-success btn-sm">Back to Active Orders</a>
</div>

<section class="panel-card">
<div class="table-responsive">
<table class="table table-bordered">
<thead>
<tr>
    <th>#</th>
    <th>Name</th>
    <th>Phone</th>
    <th>Pickup</th>
    <th>Qty</th>
    <th>Notes</th>
</tr>
</thead>
<tbody>
<?php if (empty($orders)): ?>
<tr><td colspan="6" class="text-center">No completed orders yet.</td></tr>
<?php else: ?>
<?php foreach ($orders as $order): ?>
<tr>
    <td><?php echo (int) $order['id']; ?></td>
    <td><?php echo htmlspecialchars((string) $order['customer_name']); ?></td>
    <td><?php echo htmlspecialchars((string) $order['customer_phone']); ?></td>
    <td><?php echo htmlspecialchars((string) $order['pickup_date']) . ' ' . htmlspecialchars(format_time_ampm((string) $order['pickup_time'])); ?></td>
    <td><?php echo (int) $order['quantity']; ?></td>
    <td><?php echo htmlspecialchars((string) ($order['notes'] ?? '')); ?></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>
</section>

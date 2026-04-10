<div class="mb-3">
    <h3>Worker Order Desk</h3>
    <p class="text-muted">Review customer demand, check availability, and send status responses.</p>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<section class="panel-card">
<div class="table-responsive">
<table class="table table-bordered">
<thead>
<tr>
    <th>Name</th>
    <th>Phone</th>
    <th>Qty</th>
    <th>Pickup</th>
    <th>Status</th>
    <th>Notes</th>
    <th>Action</th>
</tr>
</thead>
<tbody>

<?php if (empty($orders)): ?>
<tr>
    <td colspan="7" class="text-center">No active orders</td>
</tr>
<?php endif; ?>

<?php foreach ($orders as $order): ?>
<tr>
<td><?php echo htmlspecialchars((string) $order['customer_name']); ?></td>
<td><?php echo htmlspecialchars((string) $order['customer_phone']); ?></td>
<td><?php echo (int) $order['quantity']; ?></td>
<td><?php echo htmlspecialchars((string) $order['pickup_date']) . ' ' . htmlspecialchars(format_time_ampm((string) $order['pickup_time'])); ?></td>

<form method="post" action="worker.php">
<td>
    <select name="status" class="form-select">
        <?php foreach (['Received', 'Checking', 'Available', 'Not Available', 'Confirmed', 'Ready', 'Collected', 'Completed'] as $statusOption): ?>
            <option value="<?php echo $statusOption; ?>" <?php echo (($order['status'] ?? '') === $statusOption) ? 'selected' : ''; ?>>
                <?php echo $statusOption; ?>
            </option>
        <?php endforeach; ?>
    </select>
</td>

<td>
    <input type="text" name="notes" class="form-control" value="<?php echo htmlspecialchars((string) ($order['notes'] ?? '')); ?>">
</td>

<td>
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
    <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
    <button class="btn btn-sm btn-success" type="submit">Update</button>
</td>
</form>
</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>
</section>

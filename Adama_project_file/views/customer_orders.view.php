<?php
$totalOrders = count($orders);
$activeOrders = 0;
$readyOrders = 0;
$reviewOrders = 0;

foreach ($orders as $order) {
    $statusValue = strtolower((string) ($order['status'] ?? ''));
    if (in_array($statusValue, ['received', 'checking', 'available', 'confirmed', 'ready'], true)) {
        $activeOrders++;
    }
    if (in_array($statusValue, ['ready', 'collected'], true)) {
        $readyOrders++;
    }
    if (in_array($statusValue, ['received', 'checking'], true)) {
        $reviewOrders++;
    }
}

$orderSteps = [
    'Received' => ['received'],
    'Checking' => ['checking'],
    'Confirmed' => ['available', 'confirmed'],
    'Ready' => ['ready', 'collected', 'completed'],
];
?>

<section class="customer-orders-hero mb-4">
    <div class="customer-orders-hero__content">
        <p class="customer-orders-hero__eyebrow mb-2">My Orders</p>
        <h1 class="customer-orders-hero__title mb-3">Track every broiler order from review to pickup readiness.</h1>
        <p class="customer-orders-hero__text mb-4">See which requests are under review, which ones are confirmed, and which orders are ready for the next step.</p>
        <div class="customer-orders-hero__actions">
            <a href="customer_order.php" class="btn btn-success">Place New Order</a>
            <a href="customer_notifications.php" class="btn btn-outline-light">View Notifications</a>
        </div>
    </div>
</section>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>
<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<section class="customer-orders-summary mb-4">
    <div class="row g-3">
        <div class="col-md-4">
            <article class="customer-orders-summary-card h-100">
                <p class="customer-orders-summary-card__label mb-2">Total Orders</p>
                <h2 class="customer-orders-summary-card__value mb-1"><?php echo $totalOrders; ?></h2>
                <p class="customer-orders-summary-card__text mb-0">All requests you have placed through VIP FARM.</p>
            </article>
        </div>
        <div class="col-md-4">
            <article class="customer-orders-summary-card customer-orders-summary-card--active h-100">
                <p class="customer-orders-summary-card__label mb-2">Active Orders</p>
                <h2 class="customer-orders-summary-card__value mb-1"><?php echo $activeOrders; ?></h2>
                <p class="customer-orders-summary-card__text mb-0">Orders that are still moving through review, confirmation, or preparation.</p>
            </article>
        </div>
        <div class="col-md-4">
            <article class="customer-orders-summary-card customer-orders-summary-card--ready h-100">
                <p class="customer-orders-summary-card__label mb-2">Ready For Pickup</p>
                <h2 class="customer-orders-summary-card__value mb-1"><?php echo $readyOrders; ?></h2>
                <p class="customer-orders-summary-card__text mb-0">Orders that are marked ready and waiting for collection planning.</p>
            </article>
        </div>
    </div>
</section>

<?php if (empty($orders)): ?>
    <section class="customer-orders-empty-state">
        <div class="customer-orders-empty-state__inner">
            <p class="customer-orders-empty-state__eyebrow mb-2">No Orders Yet</p>
            <h2 class="customer-orders-empty-state__title mb-3">Your tracking dashboard will appear here after your first request.</h2>
            <p class="customer-orders-empty-state__text mb-4">Place an order to start monitoring availability, confirmation, and pickup readiness from one customer space.</p>
            <div class="customer-orders-empty-state__actions">
                <a href="customer_order.php" class="btn btn-success">Place First Order</a>
                <a href="customer_available.php" class="btn btn-outline-secondary">View Available Birds</a>
            </div>
        </div>
    </section>
<?php else: ?>
    <section class="customer-orders-list-section mb-4">
        <div class="customer-orders-list-section__header">
            <p class="customer-orders-list-section__eyebrow mb-2">Order Tracking</p>
            <h2 class="customer-orders-list-section__title mb-0">Follow each request with a clearer status view.</h2>
        </div>

        <div class="customer-orders-list">
            <?php foreach ($orders as $order): ?>
                <?php
                $status = trim((string) ($order['status'] ?? 'Received'));
                $statusKey = strtolower($status);
                $statusClass = 'customer-order-status--received';
                $statusMessage = 'Your order has been received and is waiting for the next review step.';
                $statusToneClass = 'customer-order-card__message--info';

                if ($statusKey === 'not available') {
                    $statusClass = 'customer-order-status--unavailable';
                    $statusMessage = 'Requested birds are not currently available. You will receive guidance on the next available option.';
                    $statusToneClass = 'customer-order-card__message--warning';
                } elseif (in_array($statusKey, ['available', 'confirmed'], true)) {
                    $statusClass = 'customer-order-status--confirmed';
                    $statusMessage = 'Your requested birds are available and your order is moving toward pickup planning.';
                    $statusToneClass = 'customer-order-card__message--success';
                } elseif ($statusKey === 'ready') {
                    $statusClass = 'customer-order-status--ready';
                    $statusMessage = 'Your order is ready. Check your pickup details and prepare for collection or payment.';
                    $statusToneClass = 'customer-order-card__message--success';
                } elseif ($statusKey === 'collected') {
                    $statusClass = 'customer-order-status--ready';
                    $statusMessage = 'Your order has been collected and is waiting for final completion confirmation in the farm records.';
                    $statusToneClass = 'customer-order-card__message--success';
                } elseif ($statusKey === 'completed') {
                    $statusClass = 'customer-order-status--confirmed';
                    $statusMessage = 'Your order has been completed successfully. Thank you for ordering from VIP FARM.';
                    $statusToneClass = 'customer-order-card__message--success';
                } elseif ($statusKey === 'checking') {
                    $statusClass = 'customer-order-status--checking';
                    $statusMessage = 'The farm team is currently reviewing availability and confirming the best next step.';
                    $statusToneClass = 'customer-order-card__message--info';
                }

                $canSubmitPayment = in_array($statusKey, ['available', 'confirmed', 'ready'], true) && in_array((string) ($order['payment_status'] ?? 'Pending'), ['Pending', 'Rejected'], true);
                $paymentStatus = (string) ($order['payment_status'] ?? 'Pending');
                $receiptReference = trim((string) ($order['receipt_reference'] ?? ''));
                $receiptNote = trim((string) ($order['receipt_note'] ?? ''));
                $collectionDate = resolve_order_collection_date($order);
                $collectionTime = resolve_order_collection_time($order);
                $receiptLines = $receiptReference !== '' ? build_order_receipt_lines($order, $receiptReference) : [];

                $currentStep = 1;
                if ($statusKey === 'checking') {
                    $currentStep = 2;
                } elseif (in_array($statusKey, ['available', 'confirmed'], true)) {
                    $currentStep = 3;
                } elseif (in_array($statusKey, ['ready', 'collected', 'completed'], true)) {
                    $currentStep = 4;
                }
                ?>
                <article class="customer-order-card">
                    <div class="customer-order-card__top">
                        <div>
                            <p class="customer-order-card__eyebrow mb-2">Order Tracking</p>
                            <h3 class="customer-order-card__title mb-1">Order #<?php echo (int) $order['id']; ?></h3>
                            <p class="customer-order-card__subtitle mb-0">Pickup planned for <?php echo htmlspecialchars((string) $order['pickup_date']); ?> at <?php echo htmlspecialchars(format_time_ampm((string) $order['pickup_time'])); ?>.</p>
                        </div>
                        <span class="customer-order-status <?php echo $statusClass; ?>"><?php echo htmlspecialchars($status); ?></span>
                    </div>

                    <div class="customer-order-card__details">
                        <div class="customer-order-card__detail">
                            <span class="customer-order-card__detail-label">Quantity</span>
                            <strong class="customer-order-card__detail-value"><?php echo (int) $order['quantity']; ?> birds</strong>
                        </div>
                        <div class="customer-order-card__detail">
                            <span class="customer-order-card__detail-label">Pickup Date</span>
                            <strong class="customer-order-card__detail-value"><?php echo htmlspecialchars((string) $order['pickup_date']); ?></strong>
                        </div>
                        <div class="customer-order-card__detail">
                            <span class="customer-order-card__detail-label">Pickup Time</span>
                            <strong class="customer-order-card__detail-value"><?php echo htmlspecialchars(format_time_ampm((string) $order['pickup_time'])); ?></strong>
                        </div>
                        <div class="customer-order-card__detail">
                            <span class="customer-order-card__detail-label">Orders In Review</span>
                            <strong class="customer-order-card__detail-value"><?php echo $reviewOrders; ?></strong>
                        </div>
                    </div>

                    <div class="customer-order-card__notes">
                        <span class="customer-order-card__notes-label">Special Notes</span>
                        <p class="customer-order-card__notes-text mb-0"><?php echo htmlspecialchars((string) ($order['notes'] ?? 'No notes yet.')); ?></p>
                    </div>

                    <div class="customer-order-card__progress" aria-label="Order progress">
                        <?php $stepIndex = 0; ?>
                        <?php foreach ($orderSteps as $stepLabel => $stepStatuses): ?>
                            <?php $stepIndex++; ?>
                            <?php $stateClass = $stepIndex < $currentStep ? 'is-complete' : ($stepIndex === $currentStep ? 'is-current' : ''); ?>
                            <div class="customer-order-progress-step <?php echo $stateClass; ?>">
                                <span class="customer-order-progress-step__marker"><?php echo str_pad((string) $stepIndex, 2, '0', STR_PAD_LEFT); ?></span>
                                <span class="customer-order-progress-step__label"><?php echo htmlspecialchars($stepLabel); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="customer-order-card__message <?php echo $statusToneClass; ?>">
                        <?php echo htmlspecialchars($statusMessage); ?>
                    </div>

                    <section class="customer-order-card__payment">
                        <div class="customer-order-card__payment-header">
                            <div>
                                <p class="customer-order-card__payment-eyebrow mb-2">Payment Desk</p>
                                <h4 class="customer-order-card__payment-title mb-1">Submit payment and wait for receipt confirmation.</h4>
                                <p class="customer-order-card__payment-text mb-0">Once the earnings officer confirms your payment, your receipt will appear here and should be shown on pickup day.</p>
                            </div>
                            <span class="customer-order-status <?php echo $paymentStatus === 'Paid' ? 'customer-order-status--confirmed' : ($paymentStatus === 'Submitted' ? 'customer-order-status--checking' : ($paymentStatus === 'Rejected' ? 'customer-order-status--unavailable' : 'customer-order-status--received')); ?>">
                                <?php echo htmlspecialchars($paymentStatus); ?>
                            </span>
                        </div>

                        <div class="customer-order-card__details customer-order-card__details--payment">
                            <div class="customer-order-card__detail">
                                <span class="customer-order-card__detail-label">Amount Submitted</span>
                                <strong class="customer-order-card__detail-value"><?php echo number_format((float) ($order['amount_paid'] ?? 0), 2); ?></strong>
                            </div>
                            <div class="customer-order-card__detail">
                                <span class="customer-order-card__detail-label">Method</span>
                                <strong class="customer-order-card__detail-value"><?php echo htmlspecialchars((string) ($order['payment_method'] ?? 'Not selected')); ?></strong>
                            </div>
                            <div class="customer-order-card__detail">
                                <span class="customer-order-card__detail-label">Reference</span>
                                <strong class="customer-order-card__detail-value"><?php echo htmlspecialchars((string) ($order['payment_reference'] ?? 'Awaiting submission')); ?></strong>
                            </div>
                            <div class="customer-order-card__detail">
                                <span class="customer-order-card__detail-label">Receipt</span>
                                <strong class="customer-order-card__detail-value"><?php echo $receiptReference !== '' ? htmlspecialchars($receiptReference) : 'Pending receipt'; ?></strong>
                            </div>
                        </div>

                        <?php if ($canSubmitPayment): ?>
                            <form method="post" action="customer_orders.php" class="customer-order-payment-form">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                <input type="hidden" name="action_type" value="submit_payment">
                                <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">

                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Payment Method</label>
                                        <select name="payment_method" class="form-select" required>
                                            <option value="">Select method</option>
                                            <?php foreach ($paymentMethods as $method): ?>
                                                <option value="<?php echo htmlspecialchars($method); ?>"><?php echo htmlspecialchars($method); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Account Name</label>
                                        <input type="text" name="payment_account_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Transaction Reference</label>
                                        <input type="text" name="payment_reference" class="form-control" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Amount Paid</label>
                                        <input type="number" step="0.01" min="0.01" name="payment_amount" class="form-control" value="<?php echo htmlspecialchars((string) ($order['amount_paid'] ?? '')); ?>" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Payment Details</label>
                                        <textarea name="payment_note" class="form-control" rows="3" placeholder="Add the sender number, bank account, deposit note, or any detail the earnings officer should verify."></textarea>
                                    </div>
                                </div>

                                <div class="customer-order-payment-form__actions">
                                    <button type="submit" class="btn btn-success">Submit Payment</button>
                                </div>
                            </form>
                        <?php elseif ($paymentStatus === 'Submitted'): ?>
                            <div class="customer-order-card__message customer-order-card__message--info">
                                Your payment details were submitted and are waiting for confirmation from the earnings officer.
                            </div>
                        <?php elseif ($paymentStatus === 'Paid'): ?>
                            <div class="customer-order-card__message customer-order-card__message--success">
                                Payment confirmed. Receipt reference: <?php echo htmlspecialchars($receiptReference !== '' ? $receiptReference : 'Generated'); ?>. Show this on pickup day.
                                <?php if ($receiptNote !== ''): ?>
                                    <?php echo ' ' . htmlspecialchars($receiptNote); ?>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($receiptLines)): ?>
                                <div class="customer-order-card__details customer-order-card__details--payment mt-3">
                                    <div class="customer-order-card__detail">
                                        <span class="customer-order-card__detail-label">Company</span>
                                        <strong class="customer-order-card__detail-value">VIP FARM</strong>
                                    </div>
                                    <div class="customer-order-card__detail">
                                        <span class="customer-order-card__detail-label">Receipt ID</span>
                                        <strong class="customer-order-card__detail-value"><?php echo htmlspecialchars($receiptReference); ?></strong>
                                    </div>
                                    <div class="customer-order-card__detail">
                                        <span class="customer-order-card__detail-label">Order Date</span>
                                        <strong class="customer-order-card__detail-value"><?php echo htmlspecialchars(format_display_date((string) ($order['created_at'] ?? ''))); ?></strong>
                                    </div>
                                    <div class="customer-order-card__detail">
                                        <span class="customer-order-card__detail-label">Collection Date</span>
                                        <strong class="customer-order-card__detail-value"><?php echo htmlspecialchars(trim(format_display_date($collectionDate) . ($collectionTime !== '' ? ' at ' . format_time_ampm($collectionTime) : ''))); ?></strong>
                                    </div>
                                    <div class="customer-order-card__detail">
                                        <span class="customer-order-card__detail-label">Quantity</span>
                                        <strong class="customer-order-card__detail-value"><?php echo (int) ($order['quantity'] ?? 0); ?> birds</strong>
                                    </div>
                                    <div class="customer-order-card__detail">
                                        <span class="customer-order-card__detail-label">Amount Paid</span>
                                        <strong class="customer-order-card__detail-value"><?php echo number_format((float) ($order['amount_paid'] ?? 0), 2); ?></strong>
                                    </div>
                                </div>
                                <div class="customer-order-card__message customer-order-card__message--info mt-2">
                                    Keep this receipt ID safe. The pickup team will verify it on collection day.
                                </div>
                            <?php endif; ?>
                        <?php elseif ($paymentStatus === 'Rejected'): ?>
                            <div class="customer-order-card__message customer-order-card__message--warning">
                                Your last payment submission needs attention. Update the payment details and submit again.
                            </div>
                        <?php elseif ($statusKey === 'not available'): ?>
                            <div class="customer-order-card__message customer-order-card__message--warning">
                                Payment is not available for this order because the requested birds are currently not available.
                            </div>
                        <?php elseif (in_array($statusKey, ['received', 'checking'], true)): ?>
                            <div class="customer-order-card__message customer-order-card__message--info">
                                Payment will open here after the farm confirms the birds are available for your order.
                            </div>
                        <?php elseif (in_array($statusKey, ['collected', 'completed'], true)): ?>
                            <div class="customer-order-card__message customer-order-card__message--success">
                                This order has already moved beyond payment review. Keep your receipt details for your records.
                            </div>
                        <?php else: ?>
                            <div class="customer-order-card__message customer-order-card__message--info">
                                Payment becomes available here once your order is marked available or confirmed.
                            </div>
                        <?php endif; ?>
                    </section>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="customer-final-cta customer-final-cta--orders">
    <div class="customer-final-cta__content">
        <p class="customer-final-cta__eyebrow mb-2">Need Another Order?</p>
        <h2 class="customer-final-cta__title mb-3">Keep your next request moving with the same clear tracking flow.</h2>
        <p class="customer-final-cta__text mb-4">Place another broiler order, then return here to monitor review progress, confirmation, and readiness in one place.</p>
        <div class="customer-final-cta__actions">
            <a href="customer_order.php" class="btn btn-success">Place Order</a>
            <a href="customer_available.php" class="btn btn-outline-light">View Available Birds</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../templates/customer_footer.php'; ?>

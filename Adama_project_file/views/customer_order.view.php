<section class="customer-order-hero mb-4">
    <div class="customer-order-hero__content">
        <p class="customer-order-hero__eyebrow mb-2">Place Order</p>
        <h1 class="customer-order-hero__title mb-3">Reserve your next broiler order with a process you can follow clearly.</h1>
        <p class="customer-order-hero__text mb-4">Choose your quantity, set your pickup plan, and submit an order request that moves smoothly into review and confirmation.</p>
        <div class="customer-order-hero__actions">
            <a href="#customer-order-form" class="btn btn-success">Start Order</a>
            <a href="customer_available.php" class="btn btn-outline-light">View Available Birds</a>
        </div>
    </div>
</section>

<section class="customer-order-highlights mb-4">
    <div class="row g-3">
        <?php foreach ($orderHighlights as $highlight): ?>
            <div class="col-md-6 col-xl-3">
                <article class="customer-order-highlight-card h-100">
                    <img src="<?php echo htmlspecialchars((string) $highlight['icon']); ?>" alt="" class="customer-order-highlight-card__icon">
                    <h3 class="customer-order-highlight-card__title"><?php echo htmlspecialchars((string) $highlight['title']); ?></h3>
                    <p class="customer-order-highlight-card__text mb-0"><?php echo htmlspecialchars((string) $highlight['text']); ?></p>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="customer-order-form-section mb-4" id="customer-order-form">
    <div class="row g-4 align-items-start">
        <div class="col-xl-8">
            <article class="customer-order-form-card">
                <div class="customer-order-form-card__header">
                    <p class="customer-order-form-card__eyebrow mb-2">Order Form</p>
                    <h2 class="customer-order-form-card__title mb-0">Share the details for your broiler reservation.</h2>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <?php foreach ($errors as $error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>

                <?php if (!$success): ?>
                    <form action="customer_order.php" method="post" class="customer-order-form">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['token']); ?>">

                        <div class="customer-order-form__intro">
                            <div class="customer-order-form__intro-item">
                                <span class="customer-order-form__intro-label">Customer Details</span>
                                <strong class="customer-order-form__intro-value">Step 1</strong>
                            </div>
                            <div class="customer-order-form__intro-item">
                                <span class="customer-order-form__intro-label">Pickup Plan</span>
                                <strong class="customer-order-form__intro-value">Step 2</strong>
                            </div>
                            <div class="customer-order-form__intro-item">
                                <span class="customer-order-form__intro-label">Special Notes</span>
                                <strong class="customer-order-form__intro-value">Step 3</strong>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Batch *</label>
                                <select name="batch_id" class="form-select" required>
                                    <option value="">Select batch</option>
                                    <?php foreach ($availableBatches as $batch): ?>
                                        <?php $optionBatchId = (string) ($batch['batch_id'] ?? ''); ?>
                                        <option value="<?php echo htmlspecialchars($optionBatchId); ?>" <?php echo $batchId === $optionBatchId ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($optionBatchId . ' - ' . ((string) ($batch['breed'] ?? 'Unknown')) . ' - ' . ((int) ($batch['remaining_birds'] ?? 0)) . ' birds - ' . format_xaf((float) ($batch['price_xaf'] ?? 0)) . ' / ' . format_usd_from_xaf((float) ($batch['price_xaf'] ?? 0))); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input name="name" type="text" class="form-control" value="<?php echo htmlspecialchars($name); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email *</label>
                                <input name="email" type="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone *</label>
                                <input name="phone" type="tel" class="form-control" value="<?php echo htmlspecialchars($phone); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Quantity (birds) *</label>
                                <input name="quantity" type="number" min="1" class="form-control" value="<?php echo (int) $quantity; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pickup Date *</label>
                                <input name="date" type="date" class="form-control" value="<?php echo htmlspecialchars($date); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pickup Time *</label>
                                <input name="time" type="text" class="form-control" value="<?php echo htmlspecialchars(format_time_ampm($time)); ?>" placeholder="2:30 PM" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Special Notes</label>
                                <textarea name="notes" class="form-control" rows="5" placeholder="Add delivery needs, event quantities, or any timing note that helps planning."><?php echo htmlspecialchars($notes); ?></textarea>
                            </div>
                        </div>

                        <div class="customer-order-form__actions">
                            <button type="submit" class="btn btn-success">Submit Order</button>
                            <a href="customer_orders.php" class="btn btn-outline-secondary">My Orders</a>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="customer-order-form-card__success-actions">
                        <a href="customer_orders.php" class="btn btn-success">View My Orders</a>
                        <a href="customer_available.php" class="btn btn-outline-secondary">View Available Birds</a>
                    </div>
                <?php endif; ?>
            </article>
        </div>
        <div class="col-xl-4">
            <article class="customer-order-guidance-card mb-3">
                <div class="customer-order-guidance-card__media"></div>
                <div class="customer-order-guidance-card__body">
                    <p class="customer-order-guidance-card__eyebrow mb-2">Order Guidance</p>
                    <h2 class="customer-order-guidance-card__title mb-3">What happens after you submit the form.</h2>
                    <ul class="customer-order-guidance-card__list mb-0">
                        <?php foreach ($orderGuidance as $item): ?>
                            <li><?php echo htmlspecialchars((string) $item); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </article>

            <article class="customer-order-note-card">
                <p class="customer-order-note-card__eyebrow mb-2">Planning Note</p>
                <h3 class="customer-order-note-card__title mb-3">Use this page for reservations, pickup planning, and delivery coordination.</h3>
                <p class="customer-order-note-card__text mb-0">Prices are shown in Central African CFA franc with an approximate US dollar conversion beside them for quick reference.</p>
            </article>
        </div>
    </div>
</section>

<section class="customer-final-cta customer-final-cta--order">
    <div class="customer-final-cta__content">
        <p class="customer-final-cta__eyebrow mb-2">Ready To Submit?</p>
        <h2 class="customer-final-cta__title mb-3">Move from interest to a confirmed request with one clear order form.</h2>
        <p class="customer-final-cta__text mb-4">Reserve your broilers today, then follow updates as the farm reviews availability and pickup timing.</p>
        <div class="customer-final-cta__actions">
            <a href="#customer-order-form" class="btn btn-success">Start Order</a>
            <a href="customer_available.php" class="btn btn-outline-light">View Available Birds</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../templates/customer_footer.php'; ?>

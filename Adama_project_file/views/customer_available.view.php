<section class="customer-available-hero mb-4">
    <div class="customer-available-hero__slides" aria-hidden="true">
        <span class="customer-available-hero__slide customer-available-hero__slide--1"></span>
        <span class="customer-available-hero__slide customer-available-hero__slide--2"></span>
        <span class="customer-available-hero__slide customer-available-hero__slide--3"></span>
        <span class="customer-available-hero__slide customer-available-hero__slide--4"></span>
        <span class="customer-available-hero__slide customer-available-hero__slide--5"></span>
        <span class="customer-available-hero__slide customer-available-hero__slide--6"></span>
    </div>
    <div class="customer-available-hero__content">
        <p class="customer-available-hero__eyebrow mb-2">Available Birds</p>
        <h1 class="customer-available-hero__title mb-3">See what is ready, what is growing, and what you can order next.</h1>
        <p class="customer-available-hero__text mb-4">Browse current broiler availability by batch and breed, then move straight into reservation or ordering with better visibility.</p>
        <div class="customer-available-hero__actions">
            <a href="customer_order.php" class="btn btn-success">Place Order</a>
            <a href="customer_quality.php" class="btn btn-outline-light">Quality and Care</a>
        </div>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <article class="customer-available-stat-card h-100">
            <p class="customer-available-stat-card__label mb-2">Total Birds</p>
            <p class="customer-available-stat-card__value mb-1"><?php echo number_format($availableBirds); ?></p>
            <p class="customer-available-stat-card__note mb-0">Birds currently visible for customer planning.</p>
        </article>
    </div>
    <div class="col-sm-6 col-xl-3">
        <article class="customer-available-stat-card h-100">
            <p class="customer-available-stat-card__label mb-2">Active Batches</p>
            <p class="customer-available-stat-card__value mb-1"><?php echo (int) $activeFlocks; ?></p>
            <p class="customer-available-stat-card__note mb-0">Current flocks moving through the farm cycle.</p>
        </article>
    </div>
    <div class="col-sm-6 col-xl-3">
        <article class="customer-available-stat-card h-100">
            <p class="customer-available-stat-card__label mb-2">Ready Flocks</p>
            <p class="customer-available-stat-card__value mb-1"><?php echo (int) $readyFlocks; ?></p>
            <p class="customer-available-stat-card__note mb-0">Batches already close to or at market readiness.</p>
        </article>
    </div>
    <div class="col-sm-6 col-xl-3">
        <article class="customer-available-stat-card h-100">
            <p class="customer-available-stat-card__label mb-2">Average Age</p>
            <p class="customer-available-stat-card__value mb-1"><?php echo (int) $averageAge; ?> days</p>
            <p class="customer-available-stat-card__note mb-0">Typical age across the currently active flock view.</p>
        </article>
    </div>
</div>

<section class="customer-available-section mb-4">
    <div class="customer-available-section__header">
        <p class="customer-available-section__eyebrow mb-2">Batch Overview</p>
        <h2 class="customer-available-section__title mb-0">Bird availability by breed and batch.</h2>
    </div>

    <div class="row g-4">
            <?php foreach ($flocks as $index => $flock): ?>
            <?php
            $ageDays = (int) ($flock['age_days'] ?? 0);
            $readiness = $ageDays >= 30 ? 'Ready for Market' : ($ageDays >= 24 ? 'Near Ready' : 'Growing');
            $remainingBirds = (int) ($flock['remaining_birds'] ?? (int) ($flock['birds'] ?? 0));
            $reservedBirds = (int) ($flock['reserved_birds'] ?? 0);
            $imageVariant = ((int) $index % 6) + 1;
            $statusSlug = strtolower(str_replace(' ', '-', $readiness));
            ?>
            <div class="col-md-6 col-xl-4">
                <article class="customer-bird-card h-100">
                    <div class="customer-bird-card__media customer-bird-card__media--<?php echo $imageVariant; ?>">
                        <div class="customer-bird-card__media-overlay">
                            <span class="customer-bird-card__status customer-bird-card__status--<?php echo $statusSlug; ?>">
                                <?php echo htmlspecialchars($readiness); ?>
                            </span>
                            <div class="customer-bird-card__price-badge">
                                <span><?php echo htmlspecialchars(format_xaf((float) ($flock['price_xaf'] ?? 0))); ?></span>
                                <small><?php echo htmlspecialchars(format_usd_from_xaf((float) ($flock['price_xaf'] ?? 0))); ?></small>
                            </div>
                        </div>
                    </div>
                    <div class="customer-bird-card__top">
                        <div>
                            <p class="customer-bird-card__batch mb-1"><?php echo htmlspecialchars((string) ($flock['batch_id'] ?? '')); ?></p>
                            <h3 class="customer-bird-card__breed mb-0"><?php echo htmlspecialchars((string) ($flock['breed'] ?? 'Unknown')); ?></h3>
                        </div>
                        <div class="customer-bird-card__availability">
                            <strong><?php echo number_format($remainingBirds); ?></strong>
                            <span>birds ready to reserve</span>
                        </div>
                    </div>
                    <p class="customer-bird-card__summary mb-0">
                        <?php echo htmlspecialchars((string) ($flock['breed'] ?? 'Broiler')); ?> batch from house <?php echo htmlspecialchars((string) ($flock['house'] ?? 'N/A')); ?> with live stock visibility and current batch pricing.
                    </p>
                    <div class="customer-bird-card__details">
                        <div>
                            <span class="customer-bird-card__meta-label">House</span>
                            <strong><?php echo htmlspecialchars((string) ($flock['house'] ?? '')); ?></strong>
                        </div>
                        <div>
                            <span class="customer-bird-card__meta-label">Birds</span>
                            <strong><?php echo number_format($remainingBirds); ?> available</strong>
                        </div>
                        <div>
                            <span class="customer-bird-card__meta-label">Age</span>
                            <strong><?php echo $ageDays; ?> days</strong>
                        </div>
                        <div>
                            <span class="customer-bird-card__meta-label">Reserved</span>
                            <strong><?php echo number_format($reservedBirds); ?></strong>
                        </div>
                        <div>
                            <span class="customer-bird-card__meta-label">Price</span>
                            <strong><?php echo htmlspecialchars(format_xaf((float) ($flock['price_xaf'] ?? 0))); ?> / <?php echo htmlspecialchars(format_usd_from_xaf((float) ($flock['price_xaf'] ?? 0))); ?></strong>
                        </div>
                    </div>
                    <div class="customer-bird-card__insight-strip">
                        <span>Pickup planning ready</span>
                        <span>Live batch pricing</span>
                        <span><?php echo $reservedBirds > 0 ? htmlspecialchars(number_format($reservedBirds) . ' already reserved') : 'Fresh open stock'; ?></span>
                    </div>
                    <div class="customer-bird-card__actions">
                        <a href="customer_order.php?batch_id=<?php echo urlencode((string) ($flock['batch_id'] ?? '')); ?>" class="btn btn-success">Order This Batch</a>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="customer-readiness-panel">
    <div class="row g-3 align-items-stretch">
        <div class="col-lg-7">
            <article class="customer-readiness-card h-100">
                <p class="customer-readiness-card__eyebrow mb-2">Readiness Guide</p>
                <h2 class="customer-readiness-card__title mb-3">What the bird stages mean for your next order.</h2>
                <div class="customer-readiness-card__items">
                    <div class="customer-readiness-card__item">
                        <strong>Growing</strong>
                        <span>Birds are still early in the cycle and not yet near market stage.</span>
                    </div>
                    <div class="customer-readiness-card__item">
                        <strong>Near Ready</strong>
                        <span>Batches are progressing well and approaching a suitable order window.</span>
                    </div>
                    <div class="customer-readiness-card__item">
                        <strong>Ready for Market</strong>
                        <span>Birds are at a stronger stage for confirmed planning and fulfillment.</span>
                    </div>
                </div>
            </article>
        </div>
        <div class="col-lg-5">
            <article class="customer-readiness-note h-100">
                <p class="customer-readiness-note__eyebrow mb-2">Growth Note</p>
                <h3 class="customer-readiness-note__title mb-3">Typical Growth Time</h3>
                <p class="mb-0">Most broilers are market-ready between 30 and 45 days depending on breed, feeding plan, and farm management conditions.</p>
            </article>
        </div>
    </div>
</section>

<section class="customer-quality-snapshot-section">
    <div class="customer-quality-snapshot-section__header">
        <p class="customer-quality-snapshot-section__eyebrow mb-2">Bird Quality Snapshot</p>
        <h2 class="customer-quality-snapshot-section__title mb-0">A quick quality view before you decide what to order.</h2>
    </div>

    <div class="row g-3">
        <div class="col-md-6 col-xl-3">
            <article class="customer-quality-snapshot-card h-100">
                <h3 class="customer-quality-snapshot-card__title">Healthy Growth</h3>
                <p class="customer-quality-snapshot-card__text mb-0">Birds are tracked through their growth stages so customers can order with more confidence.</p>
            </article>
        </div>
        <div class="col-md-6 col-xl-3">
            <article class="customer-quality-snapshot-card h-100">
                <h3 class="customer-quality-snapshot-card__title">Batch Visibility</h3>
                <p class="customer-quality-snapshot-card__text mb-0">Breed, age, house, and readiness are visible to support better order planning.</p>
            </article>
        </div>
        <div class="col-md-6 col-xl-3">
            <article class="customer-quality-snapshot-card h-100">
                <h3 class="customer-quality-snapshot-card__title">Readiness Clarity</h3>
                <p class="customer-quality-snapshot-card__text mb-0">Clear readiness labels make it easier to understand which flocks are still growing and which are near market stage.</p>
            </article>
        </div>
        <div class="col-md-6 col-xl-3">
            <article class="customer-quality-snapshot-card h-100">
                <h3 class="customer-quality-snapshot-card__title">Order Confidence</h3>
                <p class="customer-quality-snapshot-card__text mb-0">The page is designed to help customers move from checking birds to placing an informed order.</p>
            </article>
        </div>
    </div>
</section>

<section class="customer-final-cta">
    <div class="customer-final-cta__content">
        <p class="customer-final-cta__eyebrow mb-2">Ready To Reserve?</p>
        <h2 class="customer-final-cta__title mb-3">Choose the birds that fit your next order and move forward with confidence.</h2>
        <p class="customer-final-cta__text mb-4">Use the batch overview, readiness guide, and quality snapshot to plan better, then place your request when you are ready.</p>
        <div class="customer-final-cta__actions">
            <a href="customer_order.php" class="btn btn-success">Place Order</a>
            <a href="customer_quality.php" class="btn btn-outline-light">Quality and Care</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../templates/customer_footer.php'; ?>

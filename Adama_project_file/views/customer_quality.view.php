<section class="customer-quality-hero mb-4">
    <div class="customer-quality-hero__content">
        <p class="customer-quality-hero__eyebrow mb-2">Quality and Care</p>
        <h1 class="customer-quality-hero__title mb-3">See how feeding, health checks, and careful handling support every order.</h1>
        <p class="customer-quality-hero__text mb-4">This page gives customers a clearer view of the care standards behind growth, bird condition, and final order quality.</p>
        <div class="customer-quality-hero__actions">
            <a href="customer_order.php" class="btn btn-success">Place Order</a>
            <a href="customer_available.php" class="btn btn-outline-light">View Available Birds</a>
        </div>
    </div>
</section>

<section class="customer-quality-summary mb-4">
    <div class="row g-3">
        <div class="col-md-6 col-xl-3">
            <article class="customer-quality-summary-card h-100">
                <h3 class="customer-quality-summary-card__title">Feed Management</h3>
                <p class="customer-quality-summary-card__text mb-0">Birds move through feeding stages designed to support steady growth and stronger final quality.</p>
            </article>
        </div>
        <div class="col-md-6 col-xl-3">
            <article class="customer-quality-summary-card h-100">
                <h3 class="customer-quality-summary-card__title">Health Monitoring</h3>
                <p class="customer-quality-summary-card__text mb-0">Routine checks help the farm track bird condition and respond early to concerns.</p>
            </article>
        </div>
        <div class="col-md-6 col-xl-3">
            <article class="customer-quality-summary-card h-100">
                <h3 class="customer-quality-summary-card__title">House Hygiene</h3>
                <p class="customer-quality-summary-card__text mb-0">Water access, cleanliness, and handling practices support safer and cleaner flock management.</p>
            </article>
        </div>
        <div class="col-md-6 col-xl-3">
            <article class="customer-quality-summary-card h-100">
                <h3 class="customer-quality-summary-card__title">Quality Handling</h3>
                <p class="customer-quality-summary-card__text mb-0">The farm uses careful handling and inspection steps before birds move into fulfillment.</p>
            </article>
        </div>
    </div>
</section>

<section class="customer-feed-program-section mb-4">
    <div class="customer-feed-program-section__header">
        <p class="customer-feed-program-section__eyebrow mb-2">Feed Program</p>
        <h2 class="customer-feed-program-section__title mb-0">Growth stages supported by the right feeding focus.</h2>
    </div>

    <div class="row g-3 align-items-stretch">
        <div class="col-lg-5">
            <article class="customer-feed-program-media h-100">
                <img src="../assets/quality-feed.jpg.jpg" alt="Feed program" class="customer-quality-media-img">
            </article>
        </div>
        <div class="col-lg-7">
            <div class="row g-3">
                <?php foreach ($feedProgram as $row): ?>
                    <div class="col-md-4">
                        <article class="customer-feed-stage-card h-100">
                            <p class="customer-feed-stage-card__stage mb-2"><?php echo htmlspecialchars((string) $row['stage']); ?></p>
                            <p class="customer-feed-stage-card__age mb-2"><?php echo htmlspecialchars((string) $row['age']); ?></p>
                            <p class="customer-feed-stage-card__text mb-0"><?php echo htmlspecialchars((string) $row['focus']); ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section class="customer-quality-checks-section mb-4">
    <div class="row g-3">
        <div class="col-lg-6">
            <article class="customer-quality-check-card h-100">
                <div class="customer-quality-check-card__image">
                    <img src="../assets/quality-care-check.jpg.jpg" alt="Live bird care checks" class="customer-quality-media-img">
                </div>
                <div class="customer-quality-check-card__body">
                    <p class="customer-quality-check-card__eyebrow mb-2">Live Bird Care</p>
                    <h2 class="customer-quality-check-card__title mb-3">Quality checks while birds are still on the farm.</h2>
                    <ul class="customer-quality-check-card__list mb-0">
                        <?php foreach ($liveChecks as $check): ?>
                            <li><?php echo htmlspecialchars((string) $check); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </article>
        </div>
        <div class="col-lg-6">
            <article class="customer-quality-check-card h-100">
                <div class="customer-quality-check-card__image">
                    <img src="../assets/quality-handling.jpg.jpg" alt="Quality handling" class="customer-quality-media-img">
                </div>
                <div class="customer-quality-check-card__body">
                    <p class="customer-quality-check-card__eyebrow mb-2">Handling Standards</p>
                    <h2 class="customer-quality-check-card__title mb-3">Quality checks around final handling and preparation.</h2>
                    <ul class="customer-quality-check-card__list mb-0">
                        <?php foreach ($processedChecks as $check): ?>
                            <li><?php echo htmlspecialchars((string) $check); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="customer-care-promise-section">
    <div class="row g-3 align-items-stretch">
        <div class="col-lg-5">
            <article class="customer-care-promise-media h-100">
                <img src="../assets/quality-live-birds.jpg.jpg" alt="Healthy live birds" class="customer-quality-media-img">
            </article>
        </div>
        <div class="col-lg-7">
            <article class="customer-care-promise-card h-100">
                <p class="customer-care-promise-card__eyebrow mb-2">Care Promise</p>
                <h2 class="customer-care-promise-card__title mb-3">A clearer customer view of how bird quality is supported every day.</h2>
                <p class="customer-care-promise-card__text mb-3">From feed planning to health monitoring and careful handling, VIP FARM is designed to help customers understand the standards behind each order.</p>
                <p class="customer-care-promise-card__text mb-0">That means more confidence when comparing batches, judging readiness, and deciding when to place an order.</p>
            </article>
        </div>
    </div>
</section>

<section class="customer-final-cta">
    <div class="customer-final-cta__content">
        <p class="customer-final-cta__eyebrow mb-2">Ready To Order?</p>
        <h2 class="customer-final-cta__title mb-3">Move from quality checks to a confirmed broiler order with confidence.</h2>
        <p class="customer-final-cta__text mb-4">Use the care and quality information above to decide what fits your needs, then place your order when you are ready.</p>
        <div class="customer-final-cta__actions">
            <a href="customer_order.php" class="btn btn-success">Place Order</a>
            <a href="customer_available.php" class="btn btn-outline-light">View Available Birds</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../templates/customer_footer.php'; ?>

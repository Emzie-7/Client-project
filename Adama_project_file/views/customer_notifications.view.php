<section class="customer-notifications-hero mb-4">
    <div class="customer-notifications-hero__content">
        <p class="customer-notifications-hero__eyebrow mb-2">Notifications</p>
        <h1 class="customer-notifications-hero__title mb-3">Your live order signal center for updates that matter most.</h1>
        <p class="customer-notifications-hero__text mb-4">Track confirmations, payment decisions, receipt notices, and pickup reminders through one clear notification space built to keep you ready for the next step.</p>
        <div class="customer-notifications-hero__actions">
            <a href="customer_orders.php" class="btn btn-success">My Orders</a>
            <a href="customer_order.php" class="btn btn-outline-light">Place Order</a>
        </div>
    </div>
</section>

<section class="customer-notifications-summary mb-4">
    <div class="row g-3">
        <div class="col-md-3">
            <article class="customer-notifications-summary-card h-100">
                <p class="customer-notifications-summary-card__label mb-2">Total Updates</p>
                <h2 class="customer-notifications-summary-card__value mb-1"><?php echo (int) ($summary['total'] ?? 0); ?></h2>
                <p class="customer-notifications-summary-card__text mb-0">Everything currently visible in your notification feed.</p>
            </article>
        </div>
        <div class="col-md-3">
            <article class="customer-notifications-summary-card customer-notifications-summary-card--new h-100">
                <p class="customer-notifications-summary-card__label mb-2">New Alerts</p>
                <h2 class="customer-notifications-summary-card__value mb-1"><?php echo (int) ($summary['new'] ?? 0); ?></h2>
                <p class="customer-notifications-summary-card__text mb-0">Fresh updates that need your attention right now.</p>
            </article>
        </div>
        <div class="col-md-3">
            <article class="customer-notifications-summary-card customer-notifications-summary-card--payment h-100">
                <p class="customer-notifications-summary-card__label mb-2">Payment Updates</p>
                <h2 class="customer-notifications-summary-card__value mb-1"><?php echo (int) ($summary['payment'] ?? 0); ?></h2>
                <p class="customer-notifications-summary-card__text mb-0">Messages related to payment review, receipt, and confirmation.</p>
            </article>
        </div>
        <div class="col-md-3">
            <article class="customer-notifications-summary-card customer-notifications-summary-card--reminder h-100">
                <p class="customer-notifications-summary-card__label mb-2">Pickup Reminders</p>
                <h2 class="customer-notifications-summary-card__value mb-1"><?php echo (int) ($summary['reminders'] ?? 0); ?></h2>
                <p class="customer-notifications-summary-card__text mb-0">Upcoming reminders connected to pickup timing.</p>
            </article>
        </div>
    </div>
</section>

<?php if (empty($notifications)): ?>
    <section class="customer-notifications-empty-state">
        <div class="customer-notifications-empty-state__inner">
            <p class="customer-notifications-empty-state__eyebrow mb-2">No Notifications Yet</p>
            <h2 class="customer-notifications-empty-state__title mb-3">Your order updates and reminders will appear here.</h2>
            <p class="customer-notifications-empty-state__text mb-4">Once you place an order, VIP FARM will keep you updated about review, payment confirmation, receipt delivery, and pickup timing.</p>
            <div class="customer-notifications-empty-state__actions">
                <a href="customer_order.php" class="btn btn-success">Place Order</a>
                <a href="customer_available.php" class="btn btn-outline-secondary">View Available Birds</a>
            </div>
        </div>
    </section>
<?php else: ?>
    <section class="customer-notifications-list-section mb-4">
        <div class="customer-notifications-list-section__header">
            <p class="customer-notifications-list-section__eyebrow mb-2">Activity Feed</p>
            <h2 class="customer-notifications-list-section__title mb-0">A cleaner stream of what changed and what to do next.</h2>
        </div>

        <div class="customer-notifications-list">
            <?php foreach ($notifications as $note): ?>
                <?php
                $type = (string) ($note['type'] ?? 'info');
                $isNew = !empty($note['is_new']);
                $cardClass = 'customer-notification-card--info';
                if ($type === 'success') {
                    $cardClass = 'customer-notification-card--success';
                } elseif ($type === 'warning') {
                    $cardClass = 'customer-notification-card--warning';
                } elseif ($type === 'danger') {
                    $cardClass = 'customer-notification-card--danger';
                }
                ?>
                <article class="customer-notification-card <?php echo $cardClass; ?> <?php echo $isNew ? 'is-new' : ''; ?>">
                    <div class="customer-notification-card__icon-wrap">
                        <img src="../assets/p7.png" alt="Notification alert" class="customer-notification-card__icon <?php echo $isNew ? 'customer-notification-card__icon--vibrate' : ''; ?>">
                        <?php if ($isNew): ?>
                            <span class="customer-notification-card__new-badge">New</span>
                        <?php endif; ?>
                    </div>

                    <div class="customer-notification-card__body">
                        <div class="customer-notification-card__top">
                            <div>
                                <h3 class="customer-notification-card__title mb-1"><?php echo htmlspecialchars((string) $note['title']); ?></h3>
                                <p class="customer-notification-card__meta mb-0"><?php echo htmlspecialchars((string) $note['meta']); ?></p>
                            </div>
                            <span class="customer-notification-card__type customer-notification-card__type--<?php echo htmlspecialchars($type); ?>">
                                <?php echo ucfirst(htmlspecialchars($type)); ?>
                            </span>
                        </div>

                        <p class="customer-notification-card__message mb-0"><?php echo nl2br(htmlspecialchars((string) $note['message'])); ?></p>

                        <div class="customer-notification-card__actions">
                            <a href="customer_orders.php" class="btn btn-outline-secondary btn-sm">View Order</a>
                            <a href="customer_notifications.php" class="btn btn-light btn-sm">Stay Here</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="customer-final-cta customer-final-cta--notifications">
    <div class="customer-final-cta__content">
        <p class="customer-final-cta__eyebrow mb-2">Keep Following Updates</p>
        <h2 class="customer-final-cta__title mb-3">Move from alert to action without losing track of your next step.</h2>
        <p class="customer-final-cta__text mb-4">Use your notifications together with order tracking to confirm payment, keep your receipt ready, and follow pickup timing with less confusion.</p>
        <div class="customer-final-cta__actions">
            <a href="customer_orders.php" class="btn btn-success">My Orders</a>
            <a href="customer_order.php" class="btn btn-outline-light">Place Order</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../templates/customer_footer.php'; ?>

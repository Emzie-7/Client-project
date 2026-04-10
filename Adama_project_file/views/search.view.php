<section class="search-page">
    <div class="search-page__hero mb-4">
        <p class="search-page__eyebrow mb-2">Search Center</p>
        <h3 class="mb-2">Find what you need faster</h3>
        <?php if ($query === ''): ?>
            <p class="mb-0 text-secondary">Use the navbar search to explore <?php echo htmlspecialchars((string) $searchContextLabel); ?>.</p>
        <?php else: ?>
            <p class="mb-0 text-secondary">Showing matches for "<?php echo htmlspecialchars($query); ?>" across <?php echo htmlspecialchars((string) $searchContextLabel); ?>.</p>
        <?php endif; ?>

        <?php if (!empty($searchTips)): ?>
            <div class="search-page__tips">
                <?php foreach ($searchTips as $tip): ?>
                    <span class="search-page__tip"><?php echo htmlspecialchars((string) $tip); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($query !== ''): ?>
        <?php
        $hasResults = false;
        $totalResults = 0;
        foreach ($sections as $section) {
            $totalResults += count($section['items']);
            if (!empty($section['items'])) {
                $hasResults = true;
                break;
            }
        }
        ?>
        <?php if (!$hasResults): ?>
            <section class="panel-card search-empty-state">
                <p class="search-empty-state__eyebrow mb-2">No Match Yet</p>
                <h4 class="mb-2">Nothing matched "<?php echo htmlspecialchars($query); ?>"</h4>
                <p class="mb-3 text-secondary">Try a simpler word, an order number, an email, a date, or one of the quick hints above.</p>
                <div class="search-page__tips">
                    <?php foreach ($searchTips as $tip): ?>
                        <span class="search-page__tip"><?php echo htmlspecialchars((string) $tip); ?></span>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php else: ?>
            <div class="search-page__summary">
                <strong><?php echo (int) $totalResults; ?></strong> result<?php echo $totalResults === 1 ? '' : 's'; ?> found
            </div>
            <div class="row g-3">
                <?php foreach ($sections as $section): ?>
                    <?php if (empty($section['items'])) { continue; } ?>
                    <div class="col-lg-6">
                        <section class="panel-card search-results-card h-100">
                            <div class="search-results-card__header">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars((string) $section['title']); ?></h6>
                                    <?php if (!empty($section['description'])): ?>
                                        <p class="mb-0 text-secondary"><?php echo htmlspecialchars((string) $section['description']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <span class="search-results-card__count"><?php echo count($section['items']); ?></span>
                            </div>
                            <div class="d-grid gap-2">
                                <?php foreach ($section['items'] as $item): ?>
                                    <a class="search-result-item text-decoration-none" href="<?php echo htmlspecialchars((string) $item['link']); ?>">
                                        <strong class="d-block"><?php echo htmlspecialchars((string) $item['title']); ?></strong>
                                        <?php if (!empty($item['meta'])): ?>
                                            <div class="small text-secondary"><?php echo htmlspecialchars((string) $item['meta']); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($item['detail'])): ?>
                                            <div class="small text-secondary"><?php echo htmlspecialchars((string) $item['detail']); ?></div>
                                        <?php endif; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

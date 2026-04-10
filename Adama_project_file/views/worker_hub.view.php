<div class="worker-page worker-page--hub">
<div class="worker-page-hero worker-page-hero--hub mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <p class="worker-page-hero__eyebrow mb-1">Workspace</p>
        <h3 class="mb-1"><?php echo htmlspecialchars((string) ($workspaceLabel ?? 'Operations Hub')); ?></h3>
        <p class="text-muted mb-0"><?php echo htmlspecialchars((string) ($hubConfig['hero'] ?? '')); ?></p>
    </div>
    <span class="badge worker-page-badge"><?php echo htmlspecialchars($workerRole); ?></span>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <section class="panel-card worker-page-panel worker-page-panel--hub h-100">
            <h6 class="mb-3"><?php echo htmlspecialchars((string) ($hubConfig['update_title'] ?? 'Send Specialty Update To Admin')); ?></h6>
            <form method="post" action="worker_hub.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <input type="hidden" name="action_type" value="submit_update">
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label">Work Date</label>
                        <input type="date" name="work_date" class="form-control" value="<?php echo htmlspecialchars(date('Y-m-d')); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?php echo htmlspecialchars((string) ($hubConfig['update_title_label'] ?? 'Update Title')); ?></label>
                        <input name="title" class="form-control" placeholder="<?php echo htmlspecialchars((string) ($hubConfig['update_title_placeholder'] ?? '')); ?>" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-4">
                        <label class="form-label"><?php echo htmlspecialchars((string) ($hubConfig['house_label'] ?? 'House')); ?></label>
                        <input name="related_house" class="form-control" placeholder="<?php echo htmlspecialchars((string) ($hubConfig['house_placeholder'] ?? '')); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label"><?php echo htmlspecialchars((string) ($hubConfig['batch_label'] ?? 'Batch / Ref')); ?></label>
                        <input name="related_batch" class="form-control" placeholder="<?php echo htmlspecialchars((string) ($hubConfig['batch_placeholder'] ?? '')); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label"><?php echo htmlspecialchars((string) ($hubConfig['metric_label'] ?? 'Metric')); ?></label>
                        <input name="metric_value" class="form-control" placeholder="<?php echo htmlspecialchars((string) ($hubConfig['metric_placeholder'] ?? '')); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label"><?php echo htmlspecialchars((string) ($hubConfig['unit_label'] ?? 'Unit')); ?></label>
                        <input name="unit" class="form-control" placeholder="<?php echo htmlspecialchars((string) ($hubConfig['unit_placeholder'] ?? '')); ?>">
                    </div>
                </div>
                <?php if (!empty($dependentRoles) && $requiresLinkedInput): ?>
                    <div class="mb-2">
                        <label class="form-label">Link Required Worker Inputs</label>
                        <div class="border rounded p-2" style="max-height:180px; overflow:auto;">
                            <?php if (empty($respondedRequests)): ?>
                                <div class="text-secondary small">No responses received yet. This role needs at least one worker response before sending to admin.</div>
                            <?php else: ?>
                                <?php foreach ($respondedRequests as $request): ?>
                                    <label class="d-block small mb-2">
                                        <input type="checkbox" name="linked_request_ids[]" value="<?php echo (int) $request['id']; ?>">
                                        <strong><?php echo htmlspecialchars((string) $request['target_worker_role']); ?></strong>:
                                        <?php echo htmlspecialchars((string) $request['topic']); ?>
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label"><?php echo htmlspecialchars((string) ($hubConfig['summary_label'] ?? 'What did you do?')); ?></label>
                    <textarea name="summary" class="form-control" rows="5" placeholder="<?php echo htmlspecialchars((string) ($hubConfig['summary_placeholder'] ?? '')); ?>" required></textarea>
                </div>
                <button class="btn btn-success" type="submit">Send To Admin</button>
            </form>
        </section>
    </div>
</div>

<div class="row g-3">
    <?php if (!empty($dependentRoles)): ?>
    <div class="col-lg-6">
        <section class="panel-card worker-page-panel worker-page-panel--hub h-100">
            <h6 class="mb-3">Requests Waiting For Your Response</h6>
            <?php if (empty($incomingRequests)): ?>
                <p class="text-secondary mb-0">Nothing needs your response right now.</p>
            <?php else: ?>
                <div class="d-grid gap-3">
                    <?php foreach ($incomingRequests as $request): ?>
                        <div class="border rounded p-3 worker-page-item worker-page-item--hub">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <strong><?php echo htmlspecialchars((string) $request['requester_role']); ?> asked: <?php echo htmlspecialchars((string) $request['topic']); ?></strong>
                                <span class="badge <?php echo (($request['status'] ?? '') === 'Responded') ? 'text-bg-success' : 'text-bg-warning'; ?>">
                                    <?php echo htmlspecialchars((string) $request['status']); ?>
                                </span>
                            </div>
                            <div class="small text-secondary mb-2"><?php echo htmlspecialchars((string) $request['request_message']); ?></div>
                            <?php if (($request['status'] ?? '') === 'Responded'): ?>
                                <div class="alert alert-info mb-0">
                                    <strong>Your response:</strong> <?php echo nl2br(htmlspecialchars((string) ($request['response_message'] ?? ''))); ?>
                                </div>
                            <?php else: ?>
                                <form method="post" action="worker_hub.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="action_type" value="respond_request">
                                    <input type="hidden" name="request_id" value="<?php echo (int) $request['id']; ?>">
                                    <textarea name="response_message" class="form-control mb-2" rows="3" placeholder="Reply with the requested data or update." required></textarea>
                                    <button class="btn btn-sm btn-outline-success" type="submit">Send Response</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <?php endif; ?>
    <div class="<?php echo !empty($dependentRoles) ? 'col-lg-6' : 'col-lg-12'; ?>">
        <section class="panel-card worker-page-panel worker-page-panel--hub h-100">
            <h6 class="mb-3">My Specialty Updates</h6>
            <?php if (empty($myUpdates)): ?>
                <p class="text-secondary mb-0">Your recent work entries will appear here.</p>
            <?php else: ?>
                <div class="d-grid gap-3">
                    <?php foreach ($myUpdates as $update): ?>
                        <div class="border rounded p-3 worker-page-item worker-page-item--hub">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <strong><?php echo htmlspecialchars((string) $update['title']); ?></strong>
                                <span class="badge text-bg-secondary"><?php echo htmlspecialchars((string) $update['admin_review_status']); ?></span>
                            </div>
                            <div class="small text-secondary mb-2">
                                <?php echo htmlspecialchars((string) $update['work_date']); ?>
                                <?php if (!empty($update['related_house'])): ?> | House: <?php echo htmlspecialchars((string) $update['related_house']); ?><?php endif; ?>
                                <?php if (!empty($update['related_batch'])): ?> | Batch: <?php echo htmlspecialchars((string) $update['related_batch']); ?><?php endif; ?>
                            </div>
                            <p class="mb-2"><?php echo nl2br(htmlspecialchars((string) $update['summary'])); ?></p>
                            <?php if (!empty($update['collaboration_summary'])): ?>
                                <div class="alert alert-light border mb-2">
                                    <strong>Linked coworker input:</strong><br>
                                    <?php echo nl2br(htmlspecialchars((string) $update['collaboration_summary'])); ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($update['admin_note'])): ?>
                                <div class="alert alert-info mb-0">
                                    <strong>Admin feedback:</strong> <?php echo nl2br(htmlspecialchars((string) $update['admin_note'])); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
</div>

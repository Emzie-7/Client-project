<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_role('worker');

$page_title = 'Worker Hub';
$active_page = 'worker_hub';

$worker = current_user();
$workerEmail = (string) ($worker['email'] ?? '');
$workerRole = (string) (current_worker_role() ?? 'General Worker');
$workspaceLabel = worker_workspace_label($workerRole);
$specialtyKey = worker_specialty_key($workerRole);
$dependentRoles = worker_role_dependencies($workerRole);
$requiresLinkedInput = worker_role_requires_linked_input($workerRole);

$hubConfigs = [
    'General Worker' => [
        'hero' => 'Capture cross-team operational work and send a complete field update to admin.',
        'request_title' => 'Request Support Information',
        'request_topic_placeholder' => 'What do you need from the other worker?',
        'request_message_placeholder' => 'Ask for the exact data, observation, or confirmation you need.',
        'update_title' => 'Send Operations Update To Admin',
        'update_title_label' => 'Update Title',
        'update_title_placeholder' => 'Shift operations summary',
        'house_label' => 'House / Area',
        'house_placeholder' => 'A1',
        'batch_label' => 'Batch / Reference',
        'batch_placeholder' => 'BR-2401',
        'metric_label' => 'Metric',
        'metric_placeholder' => '12',
        'unit_label' => 'Unit',
        'unit_placeholder' => 'kg',
        'summary_label' => 'What did you do?',
        'summary_placeholder' => 'Describe inspections, issues found, actions taken, and anything admin should know.',
        'tips' => ['Cover the main field activity for the shift.', 'Mention any support you needed from other workers.', 'Flag anything admin must decide on next.'],
    ],
    'Flock Supervisor' => [
        'hero' => 'Record the latest flock work for each batch with the key field details that matter.',
        'request_title' => 'Request Flock Support Data',
        'request_topic_placeholder' => 'Need health, water, or feed confirmation?',
        'request_message_placeholder' => 'Example: Please confirm mortality follow-up in House A1 before I send the flock update.',
        'update_title' => 'Send Flock Update To Admin',
        'update_title_label' => 'Flock Update Title',
        'update_title_placeholder' => 'Morning flock review for Batch BR-2401',
        'house_label' => 'House',
        'house_placeholder' => 'A1',
        'batch_label' => 'Batch ID',
        'batch_placeholder' => 'BR-2401',
        'metric_label' => 'Bird Count / Mortality',
        'metric_placeholder' => '600',
        'unit_label' => 'Unit',
        'unit_placeholder' => 'birds',
        'summary_label' => 'Flock Work Summary',
        'summary_placeholder' => 'Describe growth, mortality, behavior, flock readiness, and the actions you took.',
        'tips' => ['State current bird condition and any risk signs.', 'Mention readiness for market if relevant.', 'Link responses from health, environment, or inventory workers before sending.'],
    ],
    'Health and Biosecurity Officer' => [
        'hero' => 'Record disease risks, treatment actions, and biosecurity controls with clear escalation notes.',
        'request_title' => 'Request Health-Related Input',
        'request_topic_placeholder' => 'Need flock symptoms or environmental context?',
        'request_message_placeholder' => 'Example: Share bird behavior changes from House B1 before I finalize this health alert.',
        'update_title' => 'Send Health Update To Admin',
        'update_title_label' => 'Health Update Title',
        'update_title_placeholder' => 'Biosecurity check for House B1',
        'house_label' => 'House / Risk Zone',
        'house_placeholder' => 'B1',
        'batch_label' => 'Treatment / Batch Ref',
        'batch_placeholder' => 'BR-2402',
        'metric_label' => 'Cases / Losses',
        'metric_placeholder' => '4',
        'unit_label' => 'Unit',
        'unit_placeholder' => 'birds',
        'summary_label' => 'Health Work Summary',
        'summary_placeholder' => 'Describe symptoms, treatment steps, containment actions, and urgent risks.',
        'tips' => ['Note treatment already given.', 'Be clear about disease risk level.', 'Request flock confirmation before final admin escalation when needed.'],
    ],
    'Environment and Water Officer' => [
        'hero' => 'Track house climate and water conditions, then send admin a clean operational update with exceptions.',
        'request_title' => 'Request Environment / Water Context',
        'request_topic_placeholder' => 'Need flock or inventory context?',
        'request_message_placeholder' => 'Example: Confirm whether feed stress was observed in House A2 while pressure dropped.',
        'update_title' => 'Send Environment And Water Update',
        'update_title_label' => 'Environment Update Title',
        'update_title_placeholder' => 'Humidity and water pressure review for House A2',
        'house_label' => 'House',
        'house_placeholder' => 'A2',
        'batch_label' => 'Line / Batch Ref',
        'batch_placeholder' => 'Line B',
        'metric_label' => 'Reading',
        'metric_placeholder' => '29.8',
        'unit_label' => 'Unit',
        'unit_placeholder' => 'degC',
        'summary_label' => 'Environment And Water Summary',
        'summary_placeholder' => 'Describe temperature, humidity, ammonia, pressure, quality issues, and corrective actions.',
        'tips' => ['Include the critical reading that triggered concern.', 'Explain whether the issue is stable or worsening.', 'Request flock or inventory context if the reading affected birds or supply.'],
    ],
    'Inventory and Feed Officer' => [
        'hero' => 'Monitor stock, feed flow, and supply risks before passing the full position to admin.',
        'request_title' => 'Request Inventory Support Information',
        'request_topic_placeholder' => 'Need flock demand or environment usage context?',
        'request_message_placeholder' => 'Example: Confirm today feed consumption pattern in House A1 before I send shortage risk to admin.',
        'update_title' => 'Send Inventory Update To Admin',
        'update_title_label' => 'Inventory Update Title',
        'update_title_placeholder' => 'Feed stock review for Batch BR-2401',
        'house_label' => 'Store / House',
        'house_placeholder' => 'Feed Store A',
        'batch_label' => 'Feed / Batch Ref',
        'batch_placeholder' => 'Feed Lot 12',
        'metric_label' => 'Stock Level',
        'metric_placeholder' => '18',
        'unit_label' => 'Unit',
        'unit_placeholder' => 'bags',
        'summary_label' => 'Inventory And Feed Summary',
        'summary_placeholder' => 'Describe stock level, consumption trend, shortages, and any action taken to manage supply.',
        'tips' => ['State current stock and expected risk window.', 'Mention any support requested from flock or environment teams.', 'Tell admin what needs approval or replenishment.'],
    ],
    'Order Fulfillment Officer' => [
        'hero' => 'Coordinate order readiness using availability data from other workers before sending the final update to admin.',
        'request_title' => 'Request Fulfillment Information',
        'request_topic_placeholder' => 'Need readiness or stock confirmation?',
        'request_message_placeholder' => 'Example: Confirm birds available for customer pickup tomorrow morning before I notify admin.',
        'update_title' => 'Send Fulfillment Update To Admin',
        'update_title_label' => 'Fulfillment Update Title',
        'update_title_placeholder' => 'Pickup readiness update for customer orders',
        'house_label' => 'Pickup / House',
        'house_placeholder' => 'Dispatch Area',
        'batch_label' => 'Order / Batch Ref',
        'batch_placeholder' => 'Order #102',
        'metric_label' => 'Quantity Ready',
        'metric_placeholder' => '40',
        'unit_label' => 'Unit',
        'unit_placeholder' => 'birds',
        'summary_label' => 'Fulfillment Summary',
        'summary_placeholder' => 'Describe order readiness, customer timing, availability checks, and blockers.',
        'tips' => ['Mention whether birds are confirmed available.', 'Link flock or inventory replies before sending.', 'Make the admin handoff clear and actionable.'],
    ],
    'Reporting and Compliance Officer' => [
        'hero' => 'Collect validated inputs from multiple workers and convert them into a clean admin-ready operational brief.',
        'request_title' => 'Request Reporting Inputs',
        'request_topic_placeholder' => 'Which missing input do you need?',
        'request_message_placeholder' => 'Example: Please send the final water exception summary for today so I can close the shift report.',
        'update_title' => 'Send Compliance Update To Admin',
        'update_title_label' => 'Report Title',
        'update_title_placeholder' => 'End-of-shift compliance brief',
        'house_label' => 'Section / Area',
        'house_placeholder' => 'Whole Farm',
        'batch_label' => 'Reference',
        'batch_placeholder' => 'Shift PM',
        'metric_label' => 'Key Figure',
        'metric_placeholder' => '5',
        'unit_label' => 'Unit',
        'unit_placeholder' => 'issues',
        'summary_label' => 'Compliance Summary',
        'summary_placeholder' => 'Summarize the combined worker findings, exceptions, policy concerns, and admin decisions required.',
        'tips' => ['This role should combine several worker inputs before sending.', 'Be explicit about unresolved issues.', 'Present the update as a decision-ready summary for admin.'],
    ],
];

$hubConfig = $hubConfigs[$workerRole] ?? $hubConfigs['General Worker'];

$success = null;
$errors = [];
$availableWorkers = [];
$incomingRequests = [];
$sentRequests = [];
$respondedRequests = [];
$myUpdates = [];

$pdo = db_connection();
if ($pdo) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string) ($_POST['csrf_token'] ?? '');
        $actionType = (string) ($_POST['action_type'] ?? '');

        if (!verify_csrf_token($token)) {
            $errors[] = 'Invalid request token.';
        } elseif ($actionType === 'request_info') {
            $targetWorkerEmail = strtolower(trim((string) ($_POST['target_worker_email'] ?? '')));
            $topic = trim((string) ($_POST['topic'] ?? ''));
            $requestMessage = trim((string) ($_POST['request_message'] ?? ''));

            if ($targetWorkerEmail === '' || $topic === '' || $requestMessage === '') {
                $errors[] = 'Target worker, topic, and request message are required.';
            } elseif ($targetWorkerEmail === $workerEmail) {
                $errors[] = 'You cannot request information from yourself.';
            } else {
                $targetStmt = $pdo->prepare("SELECT email, COALESCE(worker_role, 'General Worker') AS worker_role FROM users WHERE email = ? AND role = 'worker' AND is_active = 1 LIMIT 1");
                $targetStmt->execute([$targetWorkerEmail]);
                $target = $targetStmt->fetch(PDO::FETCH_ASSOC);

                if (!$target) {
                    $errors[] = 'Selected worker was not found.';
                } else {
                    $saved = $pdo->prepare(
                        'INSERT INTO worker_info_requests (requester_email, requester_role, target_worker_email, target_worker_role, topic, request_message)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    )->execute([
                        $workerEmail,
                        $workerRole,
                        $targetWorkerEmail,
                        (string) ($target['worker_role'] ?? 'General Worker'),
                        $topic,
                        $requestMessage,
                    ]);

                    if ($saved) {
                        create_worker_alert(
                            $pdo,
                            $targetWorkerEmail,
                            'Information Request',
                            $workerRole . ' requested input from you: ' . $topic,
                            'info'
                        );
                        $success = 'Information request sent to coworker.';
                    } else {
                        $errors[] = 'Unable to send information request.';
                    }
                }
            }
        } elseif ($actionType === 'respond_request') {
            $requestId = (int) ($_POST['request_id'] ?? 0);
            $responseMessage = trim((string) ($_POST['response_message'] ?? ''));

            if ($requestId <= 0 || $responseMessage === '') {
                $errors[] = 'A response message is required.';
            } else {
                $requestStmt = $pdo->prepare('SELECT requester_email FROM worker_info_requests WHERE id = ? AND target_worker_email = ? LIMIT 1');
                $requestStmt->execute([$requestId, $workerEmail]);
                $requestRow = $requestStmt->fetch(PDO::FETCH_ASSOC);

                if (!$requestRow) {
                    $errors[] = 'Request not found for this worker.';
                } else {
                    $saved = $pdo->prepare(
                        "UPDATE worker_info_requests
                         SET response_message = ?, status = 'Responded', responded_at = NOW()
                         WHERE id = ? AND target_worker_email = ?"
                    )->execute([
                        $responseMessage,
                        $requestId,
                        $workerEmail,
                    ]);

                    if ($saved) {
                        create_worker_alert(
                            $pdo,
                            (string) ($requestRow['requester_email'] ?? ''),
                            'Information Response Received',
                            'A coworker responded to your information request #' . $requestId . '.',
                            'info'
                        );
                        $success = 'Response sent to requesting worker.';
                    } else {
                        $errors[] = 'Unable to save response.';
                    }
                }
            }
        } elseif ($actionType === 'submit_update') {
            $workDate = trim((string) ($_POST['work_date'] ?? date('Y-m-d')));
            $title = trim((string) ($_POST['title'] ?? ''));
            $relatedHouse = trim((string) ($_POST['related_house'] ?? ''));
            $relatedBatch = trim((string) ($_POST['related_batch'] ?? ''));
            $metricValue = trim((string) ($_POST['metric_value'] ?? ''));
            $unit = trim((string) ($_POST['unit'] ?? ''));
            $summary = trim((string) ($_POST['summary'] ?? ''));
            $selectedRequestIds = array_values(array_filter(array_map('intval', (array) ($_POST['linked_request_ids'] ?? []))));

            if ($workDate === '' || $title === '' || $summary === '') {
                $errors[] = 'Work date, title, and summary are required.';
            }

            $collaborationSummary = '';
            if (empty($errors) && $requiresLinkedInput) {
                if (empty($selectedRequestIds)) {
                    $errors[] = 'This worker role must first request and receive input from at least one related worker before sending to admin.';
                } else {
                    $placeholders = implode(',', array_fill(0, count($selectedRequestIds), '?'));
                    $params = array_merge([$workerEmail], $selectedRequestIds);
                    $responseStmt = $pdo->prepare(
                        "SELECT target_worker_role, target_worker_email, topic, response_message
                         FROM worker_info_requests
                         WHERE requester_email = ? AND status = 'Responded' AND id IN ($placeholders)"
                    );
                    $responseStmt->execute($params);
                    $linkedResponses = $responseStmt->fetchAll(PDO::FETCH_ASSOC);

                    if (count($linkedResponses) !== count($selectedRequestIds)) {
                        $errors[] = 'One or more selected collaboration responses are invalid.';
                    } else {
                        $parts = [];
                        foreach ($linkedResponses as $response) {
                            $parts[] = (string) ($response['target_worker_role'] ?? 'Worker')
                                . ' (' . (string) ($response['target_worker_email'] ?? '') . ')'
                                . ' on "' . (string) ($response['topic'] ?? '') . '": '
                                . (string) ($response['response_message'] ?? '');
                        }
                        $collaborationSummary = implode("\n", $parts);
                    }
                }
            }

            if (empty($errors)) {
                $saved = $pdo->prepare(
                    'INSERT INTO worker_specialty_updates (
                        worker_email, worker_role, specialty_key, work_date, title, related_house, related_batch, metric_value, unit, summary, linked_request_ids, collaboration_summary
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $workerEmail,
                    $workerRole,
                    $specialtyKey,
                    $workDate,
                    $title,
                    $relatedHouse === '' ? null : $relatedHouse,
                    $relatedBatch === '' ? null : $relatedBatch,
                    $metricValue === '' ? null : $metricValue,
                    $unit === '' ? null : $unit,
                    $summary,
                    empty($selectedRequestIds) ? null : implode(',', $selectedRequestIds),
                    $collaborationSummary === '' ? null : $collaborationSummary,
                ]);

                if ($saved) {
                    $success = 'Specialty update sent to admin successfully.';
                } else {
                    $errors[] = 'Unable to send update to admin.';
                }
            }
        }
    }

    $workerListSql = "SELECT email, name, COALESCE(worker_role, 'General Worker') AS worker_role
        FROM users
        WHERE role = 'worker' AND is_active = 1 AND email <> ?";
    $params = [$workerEmail];
    if (!empty($dependentRoles)) {
        $workerListSql .= ' AND worker_role IN (' . implode(',', array_fill(0, count($dependentRoles), '?')) . ')';
        $params = array_merge($params, $dependentRoles);
    }
    $workerListSql .= ' ORDER BY worker_role ASC, name ASC';
    $workerStmt = $pdo->prepare($workerListSql);
    $workerStmt->execute($params);
    $availableWorkers = $workerStmt->fetchAll(PDO::FETCH_ASSOC);

    $incomingStmt = $pdo->prepare('SELECT * FROM worker_info_requests WHERE target_worker_email = ? ORDER BY id DESC LIMIT 12');
    $incomingStmt->execute([$workerEmail]);
    $incomingRequests = $incomingStmt->fetchAll(PDO::FETCH_ASSOC);

    $sentStmt = $pdo->prepare('SELECT * FROM worker_info_requests WHERE requester_email = ? ORDER BY id DESC LIMIT 12');
    $sentStmt->execute([$workerEmail]);
    $sentRequests = $sentStmt->fetchAll(PDO::FETCH_ASSOC);

    $respondedStmt = $pdo->prepare("SELECT * FROM worker_info_requests WHERE requester_email = ? AND status = 'Responded' ORDER BY responded_at DESC, id DESC LIMIT 12");
    $respondedStmt->execute([$workerEmail]);
    $respondedRequests = $respondedStmt->fetchAll(PDO::FETCH_ASSOC);

    $updateStmt = $pdo->prepare('SELECT * FROM worker_specialty_updates WHERE worker_email = ? ORDER BY id DESC LIMIT 12');
    $updateStmt->execute([$workerEmail]);
    $myUpdates = $updateStmt->fetchAll(PDO::FETCH_ASSOC);
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/worker_hub.view.php';
include __DIR__ . '/../templates/footer.php';

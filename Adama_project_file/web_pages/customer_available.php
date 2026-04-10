<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/data.php';
require_once __DIR__ . '/../app/helpers.php';
require_role('customer');

$page_title = 'Available Birds';
$active_page = 'customer_available';

$data = app_data();
$pdo = db_connection();
$flocks = $pdo ? fetch_live_flocks($pdo) : $data['flocks'];
$reservedByBatch = [];
if ($pdo) {
    ensure_customer_orders_table($pdo);
    $reservedStmt = $pdo->query(
        "SELECT batch_id, COALESCE(SUM(quantity), 0) AS reserved_total
         FROM customer_orders
         WHERE batch_id IS NOT NULL
           AND batch_id <> ''
           AND status NOT IN ('Cancelled', 'Completed')
         GROUP BY batch_id"
    );
    $reservedRows = $reservedStmt ? $reservedStmt->fetchAll(PDO::FETCH_ASSOC) : [];
    foreach ($reservedRows as $reservedRow) {
        $reservedByBatch[(string) ($reservedRow['batch_id'] ?? '')] = (int) ($reservedRow['reserved_total'] ?? 0);
    }
}

$birdTypes = [];
$availableBirds = 0;
$activeFlocks = 0;
$readyFlocks = 0;
$totalAge = 0;
$ageCount = 0;
foreach ($flocks as $flock) {
    $breed = (string) ($flock['breed'] ?? 'Unknown');
    $birds = (int) ($flock['birds'] ?? 0);
    $ageDays = (int) ($flock['age_days'] ?? 0);
    $status = (string) ($flock['status'] ?? 'Active');
    $batchId = (string) ($flock['batch_id'] ?? '');
    $reservedBirds = (int) ($reservedByBatch[$batchId] ?? 0);
    $remainingBirds = max(0, $birds - $reservedBirds);
    $flock['reserved_birds'] = $reservedBirds;
    $flock['remaining_birds'] = $remainingBirds;
    $flock['price_xaf'] = (float) ($flock['price_xaf'] ?? 0);
    $flock['price_usd'] = xaf_to_usd((float) ($flock['price_xaf'] ?? 0));

    if (strtolower($status) === 'active') {
        $availableBirds += $remainingBirds;
        $activeFlocks++;
        $totalAge += $ageDays;
        $ageCount++;
        if ($ageDays >= 30) {
            $readyFlocks++;
        }
    }

    if (!isset($birdTypes[$breed])) {
        $birdTypes[$breed] = [
            'breed' => $breed,
            'birds' => 0,
            'remaining_birds' => 0,
            'avg_age' => 0,
            'count' => 0,
            'status' => $status,
        ];
    }

    $birdTypes[$breed]['birds'] += $birds;
    $birdTypes[$breed]['remaining_birds'] += $remainingBirds;
    $birdTypes[$breed]['avg_age'] += $ageDays;
    $birdTypes[$breed]['count'] += 1;
    $flocksWithStock[] = $flock;
}

foreach ($birdTypes as $k => $item) {
    $cnt = max(1, (int) ($item['count'] ?? 1));
    $birdTypes[$k]['avg_age'] = (int) round(((int) $item['avg_age']) / $cnt);
}

$averageAge = $ageCount > 0 ? (int) round($totalAge / $ageCount) : 0;
$growingFlocks = max(0, $activeFlocks - $readyFlocks);
$flocks = $flocksWithStock ?? $flocks;

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/customer_available.view.php';
include __DIR__ . '/../templates/footer.php';

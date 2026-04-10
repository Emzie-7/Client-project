<?php
require_once __DIR__ . '/../app/auth.php';
require_role('customer');

$page_title = 'Quality and Care';
$active_page = 'customer_quality';

$feedProgram = [
    ['stage' => 'Starter', 'age' => 'Day 1 - Day 14', 'focus' => 'Strong immunity and early growth'],
    ['stage' => 'Grower', 'age' => 'Day 15 - Day 28', 'focus' => 'Balanced growth and bone development'],
    ['stage' => 'Finisher', 'age' => 'Day 29 - Market', 'focus' => 'Weight gain and meat quality'],
];

$liveChecks = [
    'Daily health observation by farm staff',
    'Scheduled vaccination and biosecurity routines',
    'Continuous water availability and house hygiene',
];

$processedChecks = [
    'Clean slaughter and handling process',
    'Safe packaging and storage standards',
    'Quality inspection before dispatch',
];

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/customer_quality.view.php';
include __DIR__ . '/../templates/footer.php';

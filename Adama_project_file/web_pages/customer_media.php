<?php
require_once __DIR__ . '/../app/auth.php';
require_role('customer');

$page_title = 'Media';
$active_page = 'customer_media';

$videos = [
    ['title' => 'Farm Tour', 'description' => 'A quick look at housing and daily bird care.', 'url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ'],
    ['title' => 'Processing and Packaging', 'description' => 'How birds are handled and packaged for customers.', 'url' => 'https://www.youtube.com/embed/aqz-KE-bpKQ'],
];

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/customer_media.view.php';
include __DIR__ . '/../templates/footer.php';

<?php
// Module owner: Ng Shao Wei. Loopback-only fixture for the real cURL consumer.
if (($_GET['scenario'] ?? '') === 'invalid') {
    header('Content-Type: application/json');
    echo '{broken';
    return;
}
if (($_GET['scenario'] ?? '') === 'failure') {
    http_response_code(503);
    echo 'Unavailable';
    return;
}
header('Content-Type: application/json');
echo json_encode([
    'data' => [
        [
            'id' => 'HTTP-TEST-001',
            'name' => 'Lost umbrella',
            'category' => 'Accessories',
            'colour' => 'Blue',
            'location' => 'Library',
            'lost_date' => date('Y-m-d'),
            'description' => 'A wooden-handled umbrella.',
        ],
    ],
]);

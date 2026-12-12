<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Module-to-module API configuration (IFA endpoints and shared secret).
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

$apiKey = env('API_KEY');

return [
    'api_key' => is_string($apiKey) && preg_match('/^[\x21-\x7e]{32,512}$/D', $apiKey) ? $apiKey : '',
    'allowed_modules' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('API_ALLOWED_MODULES', 'module1,module2,module3,module4,postman'))
    ))),
    'mode' => 'http',
    'timeout' => (int) env('INTEGRATION_TIMEOUT', 3),
    'found_item' => [
        'base_url' => env('FOUND_ITEM_API_BASE_URL', \Shared\Settings::publicUrl()),
        'path' => env('FOUND_ITEM_API_PATH', '/api/team/found-items/{id}'),
    ],
    'notification' => [
        'base_url' => env('NOTIFICATION_API_BASE_URL', \Shared\Settings::publicUrl()),
        'path' => env('NOTIFICATION_API_PATH', '/api/team/notifications'),
    ],
];

<?php
// Module owner: Liew Zheng Hao.

/**
 * TULFMS — Ownership Claim Verification and Handover Management
 * Application configuration.
 *
 * Author: [Your Full Name]
 * Module: BMIT3173 Integrative Programming — Module 4
 */

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'TULFMS — Ownership Claim Verification & Handover'),
    'env' => env('APP_ENV', 'local'),
    'debug' => env_bool('APP_DEBUG', true),
    'url' => env('APP_URL', ''),
    'timezone' => env('APP_TIMEZONE', 'Asia/Kuala_Lumpur'),
    'key' => env('APP_KEY', ''),
    'upload' => [
        'max_files' => (int) env('UPLOAD_MAX_FILES', 3),
        'max_bytes' => (int) env('UPLOAD_MAX_BYTES', 5242880),
        'max_width' => 6000,
        'max_height' => 6000,
        'max_pixels' => 24000000,
        'allowed' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ],
    ],
];

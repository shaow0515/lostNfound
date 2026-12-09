<?php
return [
    'database' => [
        'driver' => 'mysql',
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'tulfms',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
    ],
    'app' => [
        'timezone' => 'Asia/Kuala_Lumpur',
        // Demo sign-in is only permitted for requests from this computer.
        'demo_mode' => true,
        'session_name' => 'TULFMS_SESSION',
        'user_session_key' => 'tulfms_user_id',
        // Used only when demo_mode=false and the shared login has no session.
        // Supply an absolute path such as /tulfms/public/login.php on integration.
        'login_url' => '',
    ],
    'password_reset' => [
        // Set a long random secret only in ignored local configuration when delivery is configured.
        'throttle_secret' => '',
    ],
    'services' => [
        // Generated during SETUP.bat. Share only with your trusted teammate.
        'lost_api_key' => '',
        // Configure module-specific server-side keys only in ignored config/local.php.
        // Example: ['lost_reporting' => '', 'found_item' => '', 'ownership_claims' => '']
        'notification_api_keys' => [],
        // Set SHARED_USER_API_KEY in the server environment or ignored root .env.
        // Use a dedicated key with at least 32 printable non-space characters.
        // SHARED_USER_API_URL optionally overrides the TEAM GET api/users endpoint.
        'user_api_url' => '',
        'user_api_key' => '',
    ],
];

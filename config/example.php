<?php
// Generated educational scaffold. Contributor: ChatGPT; student author to review.
return [
    'database' => [
        'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
        'database' => 'tulfms', 'username' => 'root', 'password' => '',
        'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '',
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
    'services' => [
        // Generated during SETUP.bat. Share only with your trusted teammate.
        'lost_api_key' => '',
        // Set to your teammate's GET user endpoint when demo_mode=false.
        // The client appends userId and requestID as query parameters.
        'user_api_url' => '',
        'user_api_key' => '',
    ],
];

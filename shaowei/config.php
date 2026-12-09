<?php
// Module owner: Ng Shao Wei. Local demonstration configuration, not university policy.
return [
    'demo_mode' => filter_var(\Shared\Settings::get('FOUND_DEMO_MODE'), FILTER_VALIDATE_BOOLEAN),
    'store' => storage_path('app/private/found-items.json'),
    'retention_days' => max(
        1,
        min(3650, (int) \Shared\Settings::get('FOUND_RETENTION_DAYS', '30')),
    ),
    'api_token' => \Shared\Settings::get('FOUND_API_TOKEN', ''),
    'lost_api_url' => \Shared\Settings::get('LOST_ITEM_API_URL', ''),
    'lost_api_token' => \Shared\Settings::get('LOST_ITEM_API_TOKEN', ''),
    'categories' => [
        'Electronics',
        'Bags',
        'Wallets',
        'Keys',
        'Clothing',
        'Books',
        'Accessories',
        'Other',
    ],
    'locations' => [
        'Library',
        'Cafeteria',
        'Lecture Hall',
        'Sports Complex',
        'Student Centre',
        'Car Park',
        'Other',
    ],
];

<?php
// Module owner: Ng Shao Wei. Live HTTP contract check, no database.
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$client = new App\Integrations\LostItemApiClient();
config(['found.lost_api_url' => 'http://127.0.0.1:18888/']);
$reports = $client->getReports();
if (($reports[0]['id'] ?? '') !== 'HTTP-TEST-001') {
    throw new RuntimeException('Live consumer failed.');
}
echo "PASS real cURL + JSON consumption\n";
foreach (['invalid', 'failure'] as $scenario) {
    config([
        'found.lost_api_url' =>
            'http://127.0.0.1:18888/?scenario=' . $scenario,
    ]);
    try {
        $client->getReports();
        throw new LogicException(
            'Expected upstream error for ' . $scenario,
        );
    } catch (RuntimeException $expected) {
        echo 'PASS upstream ' . $scenario . " rejection\n";
    }
}

<?php

declare(strict_types=1);

use Shared\UserProfileApiClient;
use Shared\UserProfileApiFailure;

if (PHP_SAPI === 'cli-server' && getenv('TULFMS_USER_API_TEST') === '1') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path === '/__demo-login') {
        require dirname(__DIR__) . '/shared/team/bootstrap.php';
        $GLOBALS['config']['app']['demo_mode'] = true;
        if (isset($_GET['probe'])) {
            echo userId() ?? 'none';
            return;
        }
        try {
            (new App\Controllers\UserController())->login();
        } catch (App\Core\HttpException $error) {
            http_response_code($error->status);
        }
        return;
    }

    require_once dirname(__DIR__) . '/shared/UserProfileApiClient.php';
    header('Content-Type: application/json');
    $expected = (string) getenv('SHARED_USER_API_KEY');
    if (!UserProfileApiClient::validKey($expected)
        || !hash_equals('Bearer ' . $expected, $_SERVER['HTTP_AUTHORIZATION'] ?? '')
    ) {
        http_response_code(401);
        echo '{}';
        return;
    }

    $mode = trim((string) file_get_contents((string) getenv('TULFMS_USER_API_TEST_MODE')));
    if ($mode === 'timeout') {
        sleep(6);
    }
    if ($mode === 'unavailable') {
        http_response_code(503);
        echo '{}';
        return;
    }
    if ($mode === 'bad-json') {
        echo '{';
        return;
    }
    echo json_encode([
        'status' => 'S',
        'requestID' => $_GET['requestID'] ?? null,
        'timeStamp' => date('Y-m-d H:i:s'),
        'userDetails' => [
            'userId' => $mode === 'mismatch' ? 'QA_MISMATCH' : ($_GET['userId'] ?? null),
            'userName' => 'HTTP Fixture ' . ($_GET['userId'] ?? ''),
        ],
    ], JSON_THROW_ON_ERROR);
    return;
}

if (PHP_SAPI !== 'cli' || getenv('TULFMS_USER_API_TEST') !== '1') {
    http_response_code(404);
    exit(2);
}

require dirname(__DIR__) . '/shared/load.php';
require_once dirname(__DIR__) . '/shared/UserProfileApiClient.php';

function requireTest(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function isolatedDatabase(string $module): PDO
{
    $expected = 'tulfms_user_api_test_' . $module;
    $config = Shared\Database::config($module);
    requireTest($config['host'] === '127.0.0.1' && $config['port'] !== 3306
        && $config['database'] === $expected, 'Unexpected test database configuration');
    $db = Shared\Database::pdo($module);
    $target = $db->query('SELECT DATABASE(), @@port, @@datadir')->fetch(PDO::FETCH_NUM);
    $normalize = static fn(string $path): string => strtolower(rtrim(str_replace('\\', '/', $path), '/'));
    $dataDir = (string) getenv('TULFMS_USER_API_TEST_DATADIR');
    requireTest($dataDir !== '' && $target[0] === $expected && (int) $target[1] === $config['port']
        && $normalize($target[2]) === $normalize($dataDir), 'Connected MySQL server is not disposable');
    return $db;
}

/** @return array{0: int, 1: string, 2: array<string, string>} */
function request(string $url, string $method = 'GET', ?array $form = null, array $headers = [], string $session = ''): array
{
    static $handles = [];
    if ($session === '') {
        $curl = curl_init();
    } else {
        $curl = $handles[$session] ??= curl_init();
        curl_reset($curl);
    }

    $replyHeaders = [];
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_COOKIEFILE => '',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$replyHeaders): int {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $replyHeaders[strtolower($name)] = trim($value);
            }
            return strlen($line);
        },
    ]);
    if ($form !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($form));
    }
    $body = curl_exec($curl);
    requireTest(is_string($body), 'HTTP connection failed');
    return [(int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $body, $replyHeaders];
}

function token(string $body, string $field): string
{
    preg_match('/name="' . preg_quote($field, '/') . '"\s+value="([^"]+)"/', $body, $match);
    requireTest(isset($match[1]), 'Form token missing');
    return $match[1];
}

function test(string $label, Closure $run): void
{
    try {
        $run();
        $GLOBALS['passed']++;
        echo 'PASS ', $label, PHP_EOL;
    } catch (Throwable $error) {
        $GLOBALS['failed']++;
        echo 'FAIL ', $label, ' (', $error instanceof RuntimeException && !$error instanceof PDOException
            ? $error->getMessage() : get_class($error), ')', PHP_EOL;
    }
}

foreach (['TEAM', 'WEB', 'FIXTURE', 'CLOSED'] as $target) {
    $urls[$target] = (string) getenv('TULFMS_USER_API_TEST_' . $target);
    requireTest(preg_match('~^http://127\.0\.0\.1:[1-9][0-9]{3,4}$~D', $urls[$target]) === 1, 'Expected test loopback URL');
}
$team = isolatedDatabase('team');
$claims = isolatedDatabase('claims');
$modeFile = (string) getenv('TULFMS_USER_API_TEST_MODE');
requireTest(is_file($modeFile) && basename($modeFile) === 'profile-response-mode', 'Fixture mode file is missing');
$key = (string) getenv('SHARED_USER_API_KEY');
$bearer = ['Authorization: Bearer ' . $key];
$testPassword = bin2hex(random_bytes(16));
$users = [
    ['QA_STUDENT', 'Database Student', 'Student', 'Active'],
    ['QA_ADMIN', 'Database Admin', 'Administrator', 'Active'],
    ['QA_SUSPENDED', 'Database Suspended', 'Student', 'Suspended'],
];
$insert = $team->prepare('INSERT INTO users (user_id, full_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?)');
foreach ($users as [$id, $name, $role, $status]) {
    $insert->execute([$id, $name, strtolower($id) . '@example.invalid', password_hash($testPassword, PASSWORD_DEFAULT), $role, $status]);
}

$passed = $failed = 0;
$endpoint = $urls['TEAM'] . '/team/index.php?route=api/users';
$provider = static fn(array $query, array $headers, string $method = 'GET'): array => request(
    $endpoint . '&' . http_build_query($query), $method, null, $headers,
);
$valid = ['userId' => 'QA_STUDENT', 'requestID' => 'profile_qa_1'];
test('provider returns minimal active profile and tracks the request', static function () use ($provider, $valid, $bearer): void {
    [$code, $body, $headers] = $provider($valid, $bearer);
    $data = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
    requireTest($code === 200 && $data['status'] === 'S' && $data['requestID'] === $valid['requestID']
        && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $data['timeStamp'])
        && count($data) === 4 && $data['userDetails'] === ['userId' => 'QA_STUDENT', 'userName' => 'Database Student']
        && !isset($headers['set-cookie']) && $headers['cache-control'] === 'no-store', 'Unexpected provider response');
});

foreach ([
    ['invalid user ID', ['userId' => ['QA_STUDENT'], 'requestID' => 'ok'], $bearer, 'GET', 422],
    ['invalid request ID', ['userId' => 'QA_STUDENT', 'requestID' => 'bad id'], $bearer, 'GET', 422],
    ['missing request ID', ['userId' => 'QA_STUDENT'], $bearer, 'GET', 422],
    ['missing Bearer key', $valid, [], 'GET', 401],
    ['incorrect Bearer key', $valid, ['Authorization: Bearer ' . str_repeat('z', 32)], 'GET', 401],
    ['unknown user', ['userId' => 'QA_UNKNOWN', 'requestID' => 'ok'], $bearer, 'GET', 404],
    ['suspended user', ['userId' => 'QA_SUSPENDED', 'requestID' => 'ok'], $bearer, 'GET', 404],
    ['wrong method', $valid, $bearer, 'POST', 405],
] as [$label, $query, $headers, $method, $expected]) {
    test('provider rejects ' . $label, static function () use ($provider, $query, $headers, $method, $expected): void {
        [$code, $body, $responseHeaders] = $provider($query, $headers, $method);
        $data = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        requireTest($code === $expected && $data['status'] === 'F' && !isset($data['userDetails'])
            && ($expected !== 405 || $responseHeaders['allow'] === 'GET'), 'Unexpected error status or body');
    });
}

test('shared HTTP client reads actual TEAM endpoint', static function () use ($endpoint, $key): void {
    $profile = (new UserProfileApiClient($endpoint, $key))->fetch('QA_STUDENT');
    requireTest($profile['userName'] === 'Database Student', 'Unexpected provider profile');
});
$fixture = $urls['FIXTURE'] . '/profile';
foreach (['bad-json' => 502, 'mismatch' => 502, 'unavailable' => 503, 'timeout' => 503, 'closed-port' => 503] as $mode => $expected) {
    test('consumer handles ' . $mode, static function () use ($mode, $modeFile, $expected, $fixture, $urls, $key): void {
        file_put_contents($modeFile, $mode);
        $start = microtime(true);
        try {
            (new UserProfileApiClient($mode === 'closed-port' ? $urls['CLOSED'] . '/profile' : $fixture, $key))->fetch('QA_STUDENT');
        } catch (UserProfileApiFailure $error) {
            requireTest($error->getCode() === $expected && microtime(true) - $start < 5.8, 'Unexpected client error or timeout');
            return;
        }
        throw new RuntimeException('Client accepted an invalid response');
    });
}

$web = $urls['WEB'];
$route = static fn(string $route): string => $web . '/team/index.php?route=' . $route;
$login = static function (string $session, string $id) use ($route, $testPassword): void {
    [$code, $body] = request($route('login'), session: $session);
    requireTest($code === 200, 'Login page unavailable');
    [$code] = request($route('login'), 'POST', [
        'csrf' => token($body, 'csrf'), 'identifier' => $id, 'password' => $testPassword,
    ], session: $session);
    requireTest(in_array($code, [302, 303], true), 'Password login did not redirect');
    requireTest(request($route('profile'), session: $session)[0] === 200, 'Protected profile unavailable');
};

file_put_contents($modeFile, 'unavailable');
test('student and administrator can log in while profile service is unavailable', static function () use ($login): void {
    $login('student', 'QA_STUDENT');
    $login('admin', 'QA_ADMIN');
});
test('Lost Reporting and Found browsing work during API outage', static function () use ($route, $web): void {
    requireTest(request($route('reports'), session: 'student')[0] === 200
        && request($web . '/found-items', session: 'student')[0] === 200, 'Browsing failed');
});
[$lostPage, $lostForm] = request($route('reports/create'), session: 'student');
$lost = [
    'csrf' => token($lostForm, 'csrf'), 'title' => 'Disposable lost item', 'category' => 'Electronics',
    'description' => 'User service acceptance fixture.', 'location' => 'Library', 'lost_date' => '2025-01-01',
];
test('Lost Reporting does not save when the profile API fails', static function () use ($route, $lost, $team): void {
    [$code, $body, $headers] = request($route('reports/create'), 'POST', $lost, session: 'student');
    requireTest($code === 503 && !isset($headers['location'])
        && str_contains($body, 'The user service is unavailable.')
        && str_contains($body, 'Disposable lost item')
        && !str_contains($body, 'data-report-save-success'), 'Expected 503, retained form, and no success feedback');
    foreach (['lost_reports', 'lost_reporters', 'lost_report_events', 'notifications'] as $table) {
        requireTest((int) $team->query("SELECT COUNT(*) FROM $table")->fetchColumn() === 0,
            'User API outage changed ' . $table);
    }
});

file_put_contents($modeFile, 'success');
test('Lost Reporting creates and edits a report using the HTTP name', static function () use ($route, $lost, $team): void {
    [$code, $body, $headers] = request($route('reports/create'), 'POST', $lost, session: 'student');
    requireTest(in_array($code, [302, 303], true) && isset($headers['location'])
        && !str_contains($body, 'data-report-save-success'), 'Expected redirect before displaying success');
    $report = $team->query('SELECT id FROM lost_reports')->fetchColumn();
    requireTest($report && $team->query('SELECT name FROM lost_reporters')->fetchColumn() === 'HTTP Fixture QA_STUDENT',
        'Lost reporter snapshot did not originate from HTTP');
    $detail = $route('reports/show') . '&id=' . $report;
    requireTest(str_contains(request($detail, session: 'student')[1], 'data-report-save-success'),
        'Committed report did not show its confirmation');
    requireTest(!str_contains(request($detail, session: 'student')[1], 'data-report-save-success'),
        'Report confirmation was displayed twice');
    $edit = $route('reports/edit') . '&id=' . $report;
    [, $body] = request($edit, session: 'student');
    $data = array_replace($lost, ['csrf' => token($body, 'csrf'), 'title' => 'Edited disposable lost item']);
    requireTest(in_array(request($edit, 'POST', $data, session: 'student')[0], [302, 303], true)
        && $team->query('SELECT title FROM lost_reports')->fetchColumn() === $data['title'], 'Lost report was not edited');
});

$found = [
    'name' => 'Disposable found item', 'category' => 'Electronics',
    'description' => 'User service acceptance fixture.', 'location' => 'Library',
    'location_detail' => 'Front desk', 'storage_location' => 'Test storage',
    'found_date' => '2025-01-01',
];
$foundState = static function (PDO $db): array {
    $row = $db->query('SELECT f.id, f.status, f.item_name, d.payload FROM found_items f JOIN found_item_details d ON d.found_item_id=f.id')->fetch();
    requireTest(is_array($row), 'Found item fixture missing');
    return $row + ['details' => json_decode($row['payload'], true, flags: JSON_THROW_ON_ERROR)];
};
test('Found Item writes use the API history name, preserve ownership, and stop during outage', static function () use ($web, $modeFile, $found, $foundState, $claims): void {
    [, $body] = request($web . '/found-items/create', session: 'student');
    $data = $found + ['_token' => token($body, '_token')];
    file_put_contents($modeFile, 'unavailable');
    $code = request($web . '/found-items', 'POST', $data, session: 'student')[0];
    requireTest($code === 503 && (int) $claims->query('SELECT COUNT(*) FROM found_items')->fetchColumn() === 0,
        'Expected 503 and no saved found item');
    file_put_contents($modeFile, 'success');
    $code = request($web . '/found-items', 'POST', $data, session: 'student')[0];
    requireTest(in_array($code, [302, 303], true), 'Found item creation did not redirect');
    $row = $foundState($claims);
    requireTest($row['details']['history'][0]['by'] === 'HTTP Fixture QA_STUDENT', 'Found item name did not originate from HTTP');
    $item = $web . '/found-items/' . $row['id'];
    [, $body] = request($item . '/edit', session: 'student');
    $edit = array_replace($data, ['_token' => token($body, '_token'), '_method' => 'PUT', 'version' => 1, 'name' => 'Edited disposable found item']);
    requireTest(in_array(request($item, 'POST', $edit, session: 'student')[0], [302, 303], true), 'Found item edit did not redirect');
    $row = $foundState($claims);
    requireTest($row['item_name'] === $edit['name'] && end($row['details']['history'])['by'] === 'HTTP Fixture QA_STUDENT',
        'Found item edit did not persist the HTTP name');
});
test('Unclaimed archive and restore use the HTTP Administrator name', static function () use ($web, $foundState, $claims): void {
    $row = $foundState($claims);
    $item = $web . '/found-items/' . $row['id'];
    [, $studentBody] = request($item . '/edit', session: 'student');
    $requestData = ['_token' => token($studentBody, '_token'), 'version' => $row['details']['version'], 'reason' => 'Disposable acceptance action'];
    requireTest(request($item . '/archive', 'POST', $requestData, session: 'student')[0] === 403, 'Student could archive the item');
    foreach (['archive' => 'archived', 'restore' => 'unclaimed'] as $action => $expected) {
        [, $body] = request($item, session: 'admin');
        $data = array_replace($requestData, ['_token' => token($body, '_token'), 'version' => $row['details']['version']]);
        $code = request($item . '/' . $action, 'POST', $data, session: 'admin')[0];
        requireTest(in_array($code, [302, 303], true), 'Administrator lifecycle action failed: ' . $action);
        $row = $foundState($claims);
        requireTest($row['status'] === $expected && end($row['details']['history'])['by'] === 'HTTP Fixture QA_ADMIN',
            'Lifecycle status or HTTP history name is incorrect: ' . $action);
    }
});

foreach (['DEMO001', 'DEMO002', 'QA_STUDENT'] as $id) {
    test('demo login scope: ' . $id, static function () use ($id, $urls): void {
        $url = $urls['FIXTURE'] . '/__demo-login';
        [, $body] = request($url, session: $id);
        [$code] = request($url, 'POST', ['csrf' => token($body, 'csrf'), 'demo_user_id' => $id], session: $id);
        [, $signedIn] = request($url . '?probe=1', session: $id);
        if (str_starts_with($id, 'DEMO')) {
            requireTest(in_array($code, [302, 303], true) && $signedIn === $id, 'Demo fixture could not sign in');
        } else {
            requireTest($code === 403 && $signedIn === 'none', 'Non-fixture was allowed through demo sign-in');
        }
    });
}

echo $passed, ' passed, ', $failed, ' failed', PHP_EOL;
exit($failed === 0 ? 0 : 1);

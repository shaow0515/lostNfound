<?php
declare(strict_types=1);

// Include from the disposable User API integration harness after its workflows.
if (PHP_SAPI !== 'cli' || getenv('TULFMS_USER_API_TEST') !== '1' || !function_exists('isolatedDatabase')) {
    exit(2);
}

require_once dirname(__DIR__) . '/shared/NotificationPublisher.php';
$team = isolatedDatabase('team');
$claims = isolatedDatabase('claims');

$count = static function (string $event, string $recipient) use ($team): int {
    $query = $team->prepare('SELECT COUNT(*) FROM notifications WHERE event_type=? AND user_id=?');
    $query->execute([$event, $recipient]);
    return (int) $query->fetchColumn();
};

test('committed Lost, Found, Matching and Unclaimed events reach all eligible roles', static function () use ($count): void {
    foreach (['lost.submitted', 'lost.updated', 'found.registered', 'found.updated',
        'matching.potential_match', 'unclaimed.archived', 'unclaimed.restored'] as $event) {
        requireTest($count($event, 'QA_STUDENT') === 1 && $count($event, 'QA_ADMIN') === 1 && $count($event, 'QA_SUSPENDED') === 0, 'Wrong count or recipient: ' . $event);
    }
    requireTest($count('unclaimed.retention_due', 'QA_ADMIN') === 1
        && $count('unclaimed.retention_due', 'QA_STUDENT') === 1, 'Overdue recipient was incorrect');
});
test('retry and browse do not create duplicate match notifications', static function () use ($count, $foundState, $claims, $team, $web): void {
    $item = $foundState($claims);
    $reportId = (string) $team->query('SELECT id FROM lost_reports')->fetchColumn();
    requireTest(Shared\NotificationPublisher::send(
        'matching', 'matching.potential_match', 'lost_report', $reportId, (string) $item['id'],
    ), 'Retry failed');
    requireTest(request($web . '/found-items/' . $item['id'] . '/matches', session: 'student')[0] === 200,
        'Matching browse failed');
    requireTest($count('matching.potential_match', 'QA_STUDENT') === 1, 'Match was duplicated');
});
test('Claim alerts reach eligible TEAM users without a Claim mirror', static function () use ($count, $team): void {
    $seed = $team->prepare('INSERT INTO users (user_id,full_name,email,password_hash,role,status) VALUES (?,?,?,?,?,?)');
    $seed->execute(['QA_TEAM_ONLY', 'Team Only', 'teamonly@example.invalid', '!', 'Administrator', 'Active']);
    $seed->execute(['QA_ADMIN_OFF', 'Inactive Admin', 'adminoff@example.invalid', '!', 'Administrator', 'Suspended']);
    $seed->execute(['QA_OTHER', 'Other Role', 'other@example.invalid', '!', 'Academic Supervisor', 'Active']);
    for ($i = 0; $i < 2; $i++) {
        requireTest(Shared\NotificationPublisher::send('ownership_claims', 'claim.admin_alert', 'ownership_claim', 'CLM-QA', 'submitted'),
            'Claim broadcast failed');
    }
    requireTest($count('claim.admin_alert', 'QA_TEAM_ONLY') === 1 && $count('claim.admin_alert', 'QA_ADMIN') === 1
        && $count('claim.admin_alert', 'QA_ADMIN_OFF') === 0 && $count('claim.admin_alert', 'QA_STUDENT') === 1 && $count('claim.admin_alert', 'QA_OTHER') === 0, 'Claim admin recipients were incorrect');
});
test('Claim transition reaches all eligible roles', static function () use ($claims, $foundState, $web, $count): void {
    $id = (int) $claims->query("SELECT claim_user_id FROM team_claim_identities WHERE team_user_id='QA_STUDENT'")->fetchColumn();
    $item = $foundState($claims);
    $seed = $claims->prepare('INSERT INTO ownership_claims (claim_reference,found_item_id,claimant_id,status,item_name,item_description,found_location,claimant_description,proof_details,contact_phone) VALUES (?,?,?,?,?,?,?,?,?,?)');
    $seed->execute(['CLM-QA-REVIEW', $item['id'], $id, 'submitted', 'Test item', 'Test item details', 'Library',
        'Disposable claimant description', 'Disposable claim evidence details', '0123456789']);
    $url = $web . '/claim/admin/claims/CLM-QA-REVIEW';
    [$status, $body] = request($url, session: 'admin');
    requireTest($status === 200, 'Claim detail unavailable');
    $code = request($url . '/review', 'POST', ['_token' => token($body, '_token'), 'remarks' => 'Disposable review'], session: 'admin')[0];
    requireTest(in_array($code, [302, 303], true), 'Claim review did not redirect');
    requireTest($count('claim.under_review', 'QA_STUDENT') === 1 && $count('claim.under_review', 'QA_ADMIN') === 1,
        'Claim review was not broadcast');
});
test('provider rejects an event outside the authenticated source', static function (): void {
    requireTest(!Shared\NotificationPublisher::send('lost_reporting', 'claim.admin_alert', 'ownership_claim', 'CLM-QA',
        'test-forbidden'), 'Unauthorized event was accepted');
});
test('maintenance broadcast is preserved and unchanged save does not resend', static function () use ($count, $route): void {
    $url = $route('admin/settings');
    for ($i = 0; $i < 2; $i++) {
        [$code, $body] = request($url, session: 'admin');
        requireTest($code === 200, 'Settings page unavailable');
        $code = request($url, 'POST', [
            'csrf' => token($body, 'csrf'), 'registration_enabled' => '1', 'maintenance_enabled' => '1',
            'maintenance_text' => 'Disposable maintenance announcement',
        ], session: 'admin')[0];
        requireTest(in_array($code, [302, 303], true), 'Settings did not save');
    }
    requireTest($count('maintenance.announcement', 'QA_STUDENT') === 1
        && $count('maintenance.announcement', 'QA_ADMIN') === 1
        && $count('maintenance.announcement', 'QA_ADMIN_OFF') === 0, 'Maintenance notification count is incorrect');
});
test('Notification Centre loads and history is scoped to the signed-in recipient', static function () use ($route): void {
    [$page, $body] = request($route('notifications'), session: 'student');
    requireTest($page === 200 && str_contains($body, 'data-notification-centre'), 'Centre did not render');
    [$code, $body] = request($route('api/notifications/history'), session: 'student');
    $payload = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
    $events = array_column($payload['data'], 'eventType');
    requireTest($code === 200 && in_array('matching.potential_match', $events, true)
        && in_array('claim.under_review', $events, true) && in_array('claim.admin_alert', $events, true),
        'History was incomplete or contained another user’s notification');
});

test('unreachable Notification API returns a safe failure', static function () use ($urls): void {
    $savedUrl = getenv('SHARED_TEAM_URL');
    putenv('SHARED_TEAM_URL=' . $urls['CLOSED'] . '/team');
    try {
        requireTest(!Shared\NotificationPublisher::send(
            'lost_reporting', 'lost.updated', 'lost_report', '1', 'test-offline',
        ), 'Publisher reported a successful delivery while offline');
    } finally {
        putenv($savedUrl === false ? 'SHARED_TEAM_URL' : 'SHARED_TEAM_URL=' . $savedUrl);
    }
});

test('Claim decisions, collection and handover deliver after their state changes', static function () use ($web, $claims, $count): void {
    $url = $web . '/claim/admin/claims/CLM-QA-REVIEW';
    $campus = new DateTimeZone('Asia/Kuala_Lumpur');
    $tomorrow = (new DateTimeImmutable('tomorrow 10:00', $campus))->format('Y-m-d H:i:s');
    $yesterday = (new DateTimeImmutable('yesterday 10:00', $campus))->format('Y-m-d H:i:s');
    foreach ([
        ['decision', '', ['decision' => 'approve', 'remarks' => 'Approved for the disposable test'], 'approved'],
        ['collection', '/collection', ['scheduled_at' => $tomorrow, 'location' => 'Library'], 'collection_arranged'],
        ['handover', '/handover', ['handover_at' => $yesterday, 'received_by_name' => 'Fixture claimant'], 'handed_over'],
    ] as [$action, $form, $input, $expected]) {
        [$code, $body] = request($url . $form, session: 'admin');
        requireTest($code === 200, 'Claim form unavailable: ' . $action);
        $code = request($url . '/' . $action, 'POST', $input + ['_token' => token($body, '_token')], session: 'admin')[0];
        $state = $claims->query("SELECT status FROM ownership_claims WHERE claim_reference='CLM-QA-REVIEW'")->fetchColumn();
        requireTest(in_array($code, [302, 303], true) && $state === $expected, 'Transition did not commit: ' . $action);
        requireTest($count('claim.' . $expected, 'QA_STUDENT') === 1 && $count('claim.' . $expected, 'QA_ADMIN') === 1,
            'Transition did not notify the claimant: ' . $action);
    }
});

test('withdrawn lost report is broadcast', static function () use ($route, $team, $count): void {
    $id = $team->query('SELECT id FROM lost_reports')->fetchColumn();
    [, $body] = request($route('reports/edit') . '&id=' . $id, session: 'student');
    $code = request($route('reports/withdraw') . '&id=' . $id, 'POST', [
        'csrf' => token($body, 'csrf'), 'reason' => 'Disposable withdrawal test',
    ], session: 'student')[0];
    requireTest(in_array($code, [302, 303], true) && $count('lost.withdrawn', 'QA_STUDENT') === 1 && $count('lost.withdrawn', 'QA_ADMIN') === 1,
        'Withdrawal notification missing');
});

test('broadcast copies are independent and read operations are scoped', static function () use ($route, $team): void {
    $rows = $team->query("SELECT id, user_id, read_at, message FROM notifications
        WHERE event_type='lost.submitted' ORDER BY user_id")->fetchAll(PDO::FETCH_ASSOC);
    $copies = array_column($rows, null, 'user_id');
    $student = $copies['QA_STUDENT'];
    $admin = $copies['QA_ADMIN'];
    requireTest($student['id'] !== $admin['id'] && $student['read_at'] === null && $admin['read_at'] === null,
        'Broadcast records must start unread and be independent');
    requireTest($student['message'] === 'A lost report was submitted.', 'Unexpected broadcast text');
    [, $body] = request($route('notifications'), session: 'student');
    $csrf = token($body, 'csrf');
    $read = $route('api/notifications/read');
    requireTest(request($read, 'POST', ['csrf' => $csrf, 'notificationId' => $admin['id']], session: 'student')[0] === 404,
        'Student could mark another recipient copy as read');
    requireTest(request($read, 'POST', ['notificationId' => $student['id']], session: 'student')[0] === 419,
        'Missing CSRF token was accepted');
    requireTest(request($read, 'POST', ['csrf' => $csrf, 'notificationId' => $student['id']], session: 'student')[0] === 200,
        'Student could not mark their own copy as read');
    $query = $team->prepare('SELECT read_at FROM notifications WHERE id=?');
    $query->execute([$student['id']]);
    requireTest($query->fetchColumn() !== null, 'Student copy remained unread');
    $query->execute([$admin['id']]);
    requireTest($query->fetchColumn() === null, 'Administrator copy was marked read');
});

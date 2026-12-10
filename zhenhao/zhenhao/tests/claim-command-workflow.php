<?php

/**
 * TULFMS - Module 4: isolated regression checks for the Command workflow.
 * Author: Liew Zheng Hao
 * Run from the project root: php zhenhao/tests/claim-command-workflow.php
 * Uses in-memory SQLite and a recording notifier; no application data or HTTP calls.
 */

declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\Database;
use App\Core\HttpException;
use App\Integration\Models\User;
use App\Integration\Models\FoundItem;
use App\Models\ClaimStatusHistory;
use App\Models\CollectionArrangement;
use App\Models\Handover;
use App\Models\OwnershipClaim;
use App\Patterns\Command\ApproveClaimCommand;
use App\Patterns\Command\ClaimCommandInvoker;
use App\Patterns\Command\InvalidClaimActionException;
use App\Services\ClaimNotifier;
use App\Services\ClaimWorkflow;

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/Core/Autoloader.php';
Autoloader::register();
require BASE_PATH . '/Core/helpers.php';
date_default_timezone_set('Asia/Kuala_Lumpur');

class RecordingClaimNotifier extends ClaimNotifier
{
    public array $messages = [];

    public function __construct()
    {
    }

    public function notify(
        User $user,
        string $title,
        string $message,
        string $type,
        ?string $relatedReference = null,
        ?string $transition = null
    ): void {
        check(!Database::connection()->inTransaction(), 'Notifications must be sent after the database transaction commits.');
        $this->messages[] = [$user->id, $title, $message, $type, $relatedReference];
    }
}

$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
(new ReflectionProperty(Database::class, 'connection'))->setValue(null, $pdo);
$pdo->exec(<<<'SQL'
PRAGMA foreign_keys = ON;
CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, role TEXT);
INSERT INTO users VALUES (1, 'Student', 'student@example.test', 'student');
INSERT INTO users VALUES (2, 'Reviewer', 'reviewer@example.test', 'admin');
INSERT INTO users VALUES (3, 'Admin claimant', 'claimant@example.test', 'admin');
CREATE TABLE found_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT, status TEXT, created_at TEXT, updated_at TEXT
);
CREATE TABLE ownership_claims (
    id INTEGER PRIMARY KEY AUTOINCREMENT, claim_reference TEXT, found_item_id INTEGER REFERENCES found_items(id),
    claimant_id INTEGER REFERENCES users(id), status TEXT, item_name TEXT, verified_by INTEGER REFERENCES users(id),
    verified_at TEXT, decision_remarks TEXT, created_at TEXT, updated_at TEXT
);
CREATE TABLE claim_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT, claim_id INTEGER REFERENCES ownership_claims(id), from_status TEXT,
    to_status TEXT, changed_by INTEGER REFERENCES users(id), remarks TEXT, created_at TEXT, updated_at TEXT
);
CREATE TABLE collection_arrangements (
    id INTEGER PRIMARY KEY AUTOINCREMENT, claim_id INTEGER UNIQUE REFERENCES ownership_claims(id),
    scheduled_at TEXT, location TEXT, instructions TEXT, status TEXT, arranged_by INTEGER REFERENCES users(id),
    created_at TEXT, updated_at TEXT
);
CREATE TABLE handovers (
    id INTEGER PRIMARY KEY AUTOINCREMENT, claim_id INTEGER UNIQUE REFERENCES ownership_claims(id),
    collection_arrangement_id INTEGER UNIQUE REFERENCES collection_arrangements(id),
    handed_over_by INTEGER REFERENCES users(id), received_by_name TEXT, received_by_id_number TEXT,
    handover_at TEXT, remarks TEXT, created_at TEXT, updated_at TEXT
);
SQL);

$checks = 0;
function check(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $checks++;
}

function expectException(string $class, callable $action, string $message = ''): void
{
    try {
        $action();
    } catch (Throwable $exception) {
        check($exception instanceof $class, 'Expected ' . $class . ', got ' . $exception::class);
        if ($message !== '') {
            check(str_contains($exception->getMessage(), $message), 'Unexpected error: ' . $exception->getMessage());
        }
        if ($exception instanceof HttpException) {
            check($exception->statusCode === 403, 'Unauthorized commands must return HTTP 403.');
        }
        return;
    }
    throw new RuntimeException('Expected ' . $class . ' but the action succeeded.');
}

function fixture(string $status = 'submitted', int $claimantId = 1): array
{
    $itemStatus = match ($status) { 'approved', 'collection_arranged' => 'reserved', 'handed_over' => 'claimed', default => 'unclaimed' };
    $item = FoundItem::create(['status' => $itemStatus]);
    $claim = OwnershipClaim::create([
        'claim_reference' => 'TEST-' . $item->id,
        'found_item_id' => $item->id,
        'claimant_id' => $claimantId,
        'status' => $status,
        'item_name' => 'Test wallet',
    ]);
    $notifier = new RecordingClaimNotifier();
    return [new ClaimWorkflow($claim, User::find(2), $notifier), $notifier];
}

$actions = [
    'submitted' => ['begin_review', 'approve', 'reject'],
    'under_review' => ['approve', 'reject'],
    'approved' => ['arrange_collection'],
    'rejected' => [],
    'collection_arranged' => ['confirm_handover'],
    'handed_over' => [],
];

foreach ($actions as $status => $expected) {
    [$workflow, $notifier] = fixture($status);
    check($workflow->allowedActions() === $expected, 'Incorrect actions for ' . $status);
    check(!$workflow->can('unknown'), 'Unknown commands must be unavailable.');
    foreach (['begin_review', 'approve', 'reject', 'arrange_collection', 'confirm_handover'] as $action) {
        if (in_array($action, $expected, true)) {
            continue;
        }
        expectException(InvalidClaimActionException::class, static fn () => match ($action) {
            'begin_review' => $workflow->beginReview(),
            'approve' => $workflow->approve('Evidence verified'),
            'reject' => $workflow->reject('Insufficient evidence'),
            'arrange_collection' => $workflow->arrangeCollection([]),
            'confirm_handover' => $workflow->confirmHandover([]),
        });
    }
    check($workflow->claim()->status === $status, 'Invalid actions changed claim status.');
    check($workflow->claim()->statusHistory() === [], 'Invalid actions wrote audit history.');
    check($notifier->messages === [], 'Invalid actions requested notifications.');
}

// Full successful lifecycle, including the existing controller-facing methods.
[$workflow, $notifier] = fixture();
$workflow->beginReview();
check($workflow->claim()->status === 'under_review', 'Review did not start.');
check($workflow->allowedActions() === ['approve', 'reject'], 'Availability did not update after review.');
$workflow->approve('  Ownership evidence verified  ');
check(OwnershipClaim::find($workflow->claim()->id)->status === 'approved', 'Approval was not persisted.');
check($workflow->claim()->verified_by === 2, 'Approval reviewer was not saved.');
check($workflow->claim()->decision_remarks === 'Ownership evidence verified', 'Decision remarks were not trimmed.');
check(FoundItem::find($workflow->claim()->found_item_id)->status === 'reserved', 'Approved item was not reserved.');
$collection = $workflow->arrangeCollection([
    'scheduled_at' => date('Y-m-d H:i:s', time() + 86400),
    'location' => '  Student Services  ',
    'instructions' => 'Bring your student ID.',
]);
check($collection instanceof CollectionArrangement, 'Collection command did not return its model.');
check($collection->location === 'Student Services', 'Collection location was not trimmed.');
check($workflow->claim()->status === 'collection_arranged', 'Collection status was not updated.');
$handover = $workflow->confirmHandover([
    'received_by_name' => 'Student',
    'handover_at' => date('Y-m-d H:i:s'),
]);
check($handover instanceof Handover, 'Handover command did not return its model.');
check(OwnershipClaim::find($workflow->claim()->id)->status === 'handed_over', 'Handover status was not saved.');
check(CollectionArrangement::find($collection->id)->status === 'completed', 'Collection was not completed.');
check(FoundItem::find($workflow->claim()->found_item_id)->status === 'claimed', 'Item was not marked claimed.');
check($workflow->allowedActions() === [], 'Completed claims must have no available actions.');
$history = $workflow->claim()->statusHistory();
check(array_map(static fn ($row) => [$row->from_status, $row->to_status], $history) === [
    ['submitted', 'under_review'], ['under_review', 'approved'],
    ['approved', 'collection_arranged'], ['collection_arranged', 'handed_over'],
], 'Incorrect audit trail.');
check(count($notifier->messages) === 4, 'Every successful lifecycle action must notify the claimant.');
check($notifier->messages[3][0] === 1 && $notifier->messages[3][4] === $workflow->claim()->claim_reference,
    'Notification recipient or claim reference changed.');

foreach (['submitted', 'under_review'] as $status) {
    [$workflow, $notifier] = fixture($status);
    expectException(InvalidClaimActionException::class, static fn () => $workflow->approve('  '), 'remarks');
    expectException(InvalidClaimActionException::class, static fn () => $workflow->reject('  '), 'reason');
    check($workflow->claim()->statusHistory() === [], 'Missing remarks must not produce audit entries.');
    $workflow->reject('  Evidence does not match the item  ');
    check($workflow->claim()->status === 'rejected', 'Rejection failed from ' . $status);
    check($workflow->claim()->decision_remarks === 'Evidence does not match the item', 'Rejection reason changed.');
    check(FoundItem::find($workflow->claim()->found_item_id)->status === 'unclaimed', 'Rejection reserved the item.');
    check(count($notifier->messages) === 1, 'Rejection must notify once.');
}

// A command can also be passed to the invoker independently of a controller.
[$workflow] = fixture();
$command = new ApproveClaimCommand($workflow, 'Verified directly');
(new ClaimCommandInvoker())->execute($command);
check($workflow->claim()->status === 'approved', 'Invoker did not execute the supplied command.');
check(!$command->canExecute(), 'A completed approval request must no longer be executable.');
expectException(InvalidClaimActionException::class, static fn () => $command->execute());

// Every permitted action must enforce reviewer authorization, even outside HTTP controllers.
foreach ([['submitted', 'beginReview', null], ['submitted', 'approve', 'Verified'],
    ['under_review', 'reject', 'Rejected'], ['approved', 'arrangeCollection', []],
    ['collection_arranged', 'confirmHandover', []]] as [$status, $method, $payload]) {
    [$workflow] = fixture($status);
    $studentWorkflow = new ClaimWorkflow($workflow->claim(), User::find(1), new RecordingClaimNotifier());
    expectException(HttpException::class, static fn () => $studentWorkflow->$method($payload), 'Only administrators');
    [$ownWorkflow] = fixture($status, 3);
    $ownWorkflow = new ClaimWorkflow($ownWorkflow->claim(), User::find(3), new RecordingClaimNotifier());
    expectException(HttpException::class, static fn () => $ownWorkflow->$method($payload), 'your own');
}

[$workflow, $notifier] = fixture('approved');
$validCollection = ['scheduled_at' => date('Y-m-d H:i:s', time() + 86400), 'location' => 'Student Services'];
foreach ([['scheduled_at' => 'invalid'], ['scheduled_at' => date('Y-m-d H:i:s', time() - 86400)],
    ['location' => ''], ['location' => str_repeat('a', 151)], ['instructions' => str_repeat('a', 1001)]] as $invalid) {
    expectException(DomainException::class, static fn () => $workflow->arrangeCollection(array_replace($validCollection, $invalid)));
}
check($workflow->claim()->collection() === null && $notifier->messages === [], 'Invalid appointments caused side effects.');
$workflow->arrangeCollection($validCollection);
$validHandover = ['received_by_name' => 'Student', 'handover_at' => date('Y-m-d H:i:s')];
foreach ([['received_by_name' => ''], ['received_by_name' => str_repeat('a', 151)],
    ['received_by_id_number' => str_repeat('a', 51)], ['handover_at' => 'invalid'],
    ['handover_at' => date('Y-m-d H:i:s', time() + 3600)], ['remarks' => str_repeat('a', 1001)]] as $invalid) {
    expectException(DomainException::class, static fn () => $workflow->confirmHandover(array_replace($validHandover, $invalid)));
}
check($workflow->claim()->handover() === null, 'Invalid handovers were persisted.');
[$missingCollection] = fixture('collection_arranged');
expectException(DomainException::class, static fn () => $missingCollection->confirmHandover($validHandover), 'appointment');

// Fail during audit persistence: collection insertion and status update must roll back together.
[$workflow, $notifier] = fixture('approved');
$pdo->exec("CREATE TRIGGER fail_history BEFORE INSERT ON claim_status_history BEGIN SELECT RAISE(ABORT, 'Simulated audit failure'); END");
expectException(PDOException::class, static fn () => $workflow->arrangeCollection($validCollection), 'Simulated audit failure');
$pdo->exec('DROP TRIGGER fail_history');
check(OwnershipClaim::find($workflow->claim()->id)->status === 'approved', 'Failed appointment changed persisted status.');
check($workflow->claim()->collection() === null, 'Failed appointment was not rolled back.');
check($workflow->claim()->statusHistory() === [], 'Failed appointment left audit history.');
check($notifier->messages === [], 'Failed appointment requested a notification.');

expectException(InvalidArgumentException::class,
    static fn () => new ClaimWorkflow(new OwnershipClaim(['status' => 'unknown']), User::find(2)));

// A failed transaction must restore the in-memory workflow and permit a valid retry.
check($workflow->claim()->status === 'approved', 'Rolled-back workflow retained an advanced in-memory status.');
check($workflow->can('arrange_collection'), 'Rolled-back workflow could not retry its collection action.');
$workflow->arrangeCollection($validCollection);
check(count($notifier->messages) === 1, 'Retry sent a stale or duplicate notification.');

// A form opened before another decision must not overwrite that decision.
[$workflow, $notifier] = fixture();
$staleWorkflow = new ClaimWorkflow(OwnershipClaim::find($workflow->claim()->id), User::find(2), $notifier);
$workflow->approve('Verified ownership evidence');
expectException(InvalidClaimActionException::class, static fn () => $staleWorkflow->reject('Stale rejection attempt'));
check(OwnershipClaim::find($workflow->claim()->id)->status === 'approved', 'Stale form overwrote approval.');
check(count($workflow->claim()->statusHistory()) === 1, 'Stale form wrote a second audit transition.');
check(count($notifier->messages) === 1, 'Stale form requested a notification.');

// Two different claims must not both reserve the same physical item.
[$winner, $winnerNotifications] = fixture();
$other = OwnershipClaim::create([
    'claim_reference' => 'TEST-CONFLICT-' . $winner->claim()->id,
    'found_item_id' => $winner->claim()->found_item_id, 'claimant_id' => 3,
    'status' => 'submitted', 'item_name' => 'Competing wallet claim',
]);
$loserNotifications = new RecordingClaimNotifier();
$loser = new ClaimWorkflow($other, User::find(2), $loserNotifications);
$winner->approve('First ownership proof verified');
expectException(DomainException::class,
    static fn () => (new ApproveClaimCommand($loser, 'Competing proof checked'))->execute(), 'unavailable');
check(OwnershipClaim::find($other->id)->status === 'submitted', 'Competing claim was approved.');
check($other->statusHistory() === [] && $loserNotifications->messages === [], 'Competing approval caused side effects.');

// Repeat review requests must check persisted status, even with a stale object.
[$workflow, $notifier] = fixture();
$staleWorkflow = new ClaimWorkflow(OwnershipClaim::find($workflow->claim()->id), User::find(2), $notifier);
$workflow->beginReview();
expectException(InvalidClaimActionException::class, static fn () => $staleWorkflow->beginReview());
check(count($workflow->claim()->statusHistory()) === 1, 'Duplicate review created another audit entry.');

// Cancelled/missed appointments and unavailable item mirrors must stop handover.
[$workflow, $notifier] = fixture('approved');
$collection = $workflow->arrangeCollection($validCollection);
foreach (['cancelled', 'missed', 'completed'] as $collectionStatus) {
    $collection->status = $collectionStatus;
    $collection->save();
    expectException(DomainException::class,
        static fn () => $workflow->confirmHandover($validHandover), 'scheduled collection');
    check($workflow->claim()->handover() === null, 'An inactive appointment was handed over.');
}
check(count($notifier->messages) === 1, 'Invalid handover requested a status notification.');
[$workflow] = fixture('approved');
$unavailableItem = FoundItem::find($workflow->claim()->found_item_id);
$unavailableItem->status = 'archived';
$unavailableItem->save();
expectException(DomainException::class,
    static fn () => $workflow->arrangeCollection($validCollection), 'reserved');
check($workflow->claim()->collection() === null, 'An archived item received a collection appointment.');


Database::disconnect();
echo 'PASS: ' . $checks . " claim-command checks.\n";

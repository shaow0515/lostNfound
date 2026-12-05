<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/HttpException.php';
require dirname(__DIR__) . '/app/Services/NotificationValidator.php';

use App\Core\HttpException;
use App\Services\NotificationValidator;

$validator = new NotificationValidator();
$valid = $validator->create([
    'requestID' => 'claim-101', 'recipientUserId' => '25WMR09877', 'sourceEventId' => 'claim:101:approved',
    'eventType' => 'claim.approved', 'title' => 'Claim approved', 'message' => 'Your claim was approved.',
    'referenceType' => 'claim', 'referenceId' => '101',
]);
if ($valid['user_id'] !== '25WMR09877' || $valid['reference_id'] !== '101') {
    throw new RuntimeException('Expected valid notification request data.');
}
try {
    $validator->create([
        'requestID' => 'bad id!', 'recipientUserId' => '25WMR09877', 'sourceEventId' => '',
        'eventType' => 'bad', 'title' => '', 'message' => '',
    ]);
    throw new RuntimeException('Invalid notification request was accepted.');
} catch (HttpException $error) {
    if ($error->status !== 422) { throw $error; }
}
echo "Notification validation checks passed.\n";

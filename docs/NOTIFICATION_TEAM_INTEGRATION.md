# Notification API team integration

**Project:** TULFMS – TAR UMT Lost and Found Management System  
**Module owner:** Lim Zhan Li – User Management and Notification Management

This guide is for backend-to-backend notification senders only. The implemented Notification Centre is an **in-app** feature: it does not send email, SMS, or push notifications.

## What is implemented now

- `POST index.php?route=api/notifications` creates an in-app notification for one active TULFMS user.
- The `notifications` table is owned by Notification Management. Other modules must not insert into it directly.
- Notification Centre users can list only their own notifications, see their unread count, and mark their own records read through their authenticated browser session.
- A unique database constraint and service-level check prevent duplicate `(source_module, source_event_id)` pairs.

The event names suggested below are **integration proposals**. They do not change any teammate module by themselves.

## Sender endpoint

```text
POST /index.php?route=api/notifications
```

For a local server, build the full URL from the same base URL used by the TULFMS application, for example:

```text
http://localhost/<tulfms-public-path>/index.php?route=api/notifications
```

### Required and recommended headers

```http
Authorization: Bearer <server-side-module-key>
Content-Type: application/json
```

`Authorization` and `Content-Type` are required. `Accept: application/json` is recommended, and is used in the cURL example, but is not validated by the current controller. The body must be non-empty and no larger than 65,536 bytes. `Content-Type` must begin with `application/json`.

### Required JSON body

```json
{
  "requestID": "claim-101-approved",
  "recipientUserId": "USER001",
  "sourceEventId": "claim:101:approved:USER001",
  "eventType": "claim.approved",
  "title": "Claim approved",
  "message": "Your ownership claim has been approved.",
  "referenceType": "claim",
  "referenceId": "101"
}
```

| Field | Required | Implemented validation |
| --- | --- | --- |
| `requestID` | Yes | 1–64 characters: letters, digits, `_`, `-` |
| `recipientUserId` | Yes | 1–64 characters: letters, digits, `_`, `-`; must be an active record in `users` |
| `sourceEventId` | Yes | 1–100 characters: letters, digits, `.`, `_`, `:`, `-` |
| `eventType` | Yes | 3–64 characters; lowercase, starts with a letter; allowed letters, digits, `.`, `_`, `-` |
| `title` | Yes | 1–160 characters |
| `message` | Yes | 1–1,000 characters |
| `referenceType` | Together with `referenceId` | 2–50 characters; lowercase, starts with a letter; allowed letters, digits, `.`, `_`, `-` |
| `referenceId` | Together with `referenceType` | 1–100 characters: letters, digits, `.`, `_`, `:`, `-` |

`referenceType` and `referenceId` are optional, but they must either both be supplied or both be omitted. Do **not** send `sourceModule` in JSON: the controller does not read it, and derives the stored module only from the validated Bearer key.

## Authentication and sender configuration

The API authenticates sender modules with a server-side Bearer key. In `config/local.php` (which is ignored by Git), a project maintainer should add a unique random key for each sender module:

```php
return [
    'services' => [
        'notification_api_keys' => [
            'lost_reporting' => '<generate-a-unique-random-key-at-least-32-characters>',
            'found_item' => '<generate-a-different-random-key-at-least-32-characters>',
            'ownership_claims' => '<generate-a-different-random-key-at-least-32-characters>',
        ],
    ],
];
```

Merge this into the existing local configuration; do not replace unrelated database or session settings. Never place these values in JavaScript, browser storage, committed PHP files, screenshots, or chat messages. The configured key names must be lowercase module names matching `[a-z][a-z0-9_-]{1,49}`. Keys shorter than 32 characters are rejected.

The server derives the stored `source_module` from the matching configuration key:

| Team module | Recommended configuration key | Stored `source_module` |
| --- | --- | --- |
| Yang Ji Yuan – Lost Item Reporting | `lost_reporting` | `lost_reporting` |
| Ng Shao Wei – Found Item Management and matching | `found_item` | `found_item` |
| Liew Zheng Hao – Ownership Claim Verification and Handover | `ownership_claims` | `ownership_claims` |

Use the key only from the teammate module’s trusted PHP backend. It is not a browser API and does not use the user’s TULFMS session.

## Response contract

A new notification returns HTTP **201**:

```json
{
  "status": "S",
  "requestID": "claim-101-approved",
  "duplicate": false,
  "data": {
    "notificationId": 42,
    "eventType": "claim.approved",
    "title": "Claim approved",
    "message": "Your ownership claim has been approved.",
    "referenceType": "claim",
    "referenceId": "101",
    "deliveryStatus": "Delivered",
    "deliveredAt": "2026-12-05 14:30:00",
    "readAt": null,
    "createdAt": "2026-12-05 14:30:00"
  },
  "timeStamp": "2026-12-05 14:30:00"
}
```

Repeating the same authenticated `source_module` and `sourceEventId` returns HTTP **200**, `status: "S"`, `duplicate: true`, and the original notification data. This is success, not an error.

The public response deliberately does not expose the recipient user ID, API key, source module, or source event ID.

## Idempotency rules

The idempotency key is the database-unique pair:

```text
(source_module derived from Bearer key, source_event_id)
```

Use a stable event ID for retries of the *same* business event. For example, a retry after a timeout must reuse the exact same `sourceEventId`, so the API returns `duplicate: true` instead of creating a second notification.

The unique pair does **not** include `recipientUserId`. Therefore, if one source event notifies multiple recipients, make the event ID recipient-specific:

```text
claim:101:approved:<recipient-user-id-a>
claim:101:approved:<recipient-user-id-b>
```

Recommended pattern:

```text
<entity>:<entity-id>:<business-transition>:<recipient-user-id>
```

Do not use timestamps alone as the identifier: retrying with a new timestamp defeats idempotency.

## Recommended events by module

These event types are proposals that comply with the implemented validator.

### Yang Ji Yuan — Lost Item Reporting Management

| Event type | Suggested `sourceEventId` | Recipient | Suggested reference |
| --- | --- | --- | --- |
| `lost_report.created` | `lost-report:<report-id>:created:<user-id>` | reporter | `lost_report` / report ID |
| `lost_report.updated` | `lost-report:<report-id>:updated:<event-id>:<user-id>` | reporter | `lost_report` / report ID |
| `lost_report.withdrawn` | `lost-report:<report-id>:withdrawn:<user-id>` | reporter | `lost_report` / report ID |

### Ng Shao Wei — Found Item Management and matching

| Event type | Suggested `sourceEventId` | Recipient | Suggested reference |
| --- | --- | --- | --- |
| `match.potential` | `match:<match-id>:potential:<user-id>` | affected lost-report owner | `match` / match ID |
| `match.updated` | `match:<match-id>:updated:<event-id>:<user-id>` | affected user | `match` / match ID |
| `found_item.status_changed` | `found-item:<item-id>:<status>:<user-id>` | relevant reporter/owner | `found_item` / item ID |

### Liew Zheng Hao — Ownership Claim Verification and Handover Management

| Event type | Suggested `sourceEventId` | Recipient | Suggested reference |
| --- | --- | --- | --- |
| `claim.approved` | `claim:<claim-id>:approved:<user-id>` | claimant | `claim` / claim ID |
| `claim.rejected` | `claim:<claim-id>:rejected:<user-id>` | claimant | `claim` / claim ID |
| `handover.scheduled` | `handover:<handover-id>:scheduled:<user-id>` | claimant and/or staff, separately | `handover` / handover ID |
| `handover.completed` | `handover:<handover-id>:completed:<user-id>` | claimant and/or staff, separately | `handover` / handover ID |

## PHP cURL sender example

This belongs in a teammate module’s trusted PHP backend. Replace the placeholders locally; do not commit a real key.

```php
<?php

$endpoint = 'http://localhost/<tulfms-public-path>/index.php?route=api/notifications';
$apiKey = '<read-from-ignored-local-configuration>';

$payload = [
    'requestID' => 'claim-101-approved',
    'recipientUserId' => $claimantUserId,
    'sourceEventId' => 'claim:101:approved:' . $claimantUserId,
    'eventType' => 'claim.approved',
    'title' => 'Claim approved',
    'message' => 'Your ownership claim has been approved.',
    'referenceType' => 'claim',
    'referenceId' => '101',
];

$json = json_encode($payload, JSON_THROW_ON_ERROR);
$curl = curl_init($endpoint);
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json',
        'Accept: application/json',
    ],
    CURLOPT_POSTFIELDS => $json,
]);

$body = curl_exec($curl);
if ($body === false) {
    throw new RuntimeException('Notification request failed: ' . curl_error($curl));
}
$httpStatus = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
curl_close($curl);

$response = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
if (!in_array($httpStatus, [200, 201], true) || ($response['status'] ?? null) !== 'S') {
    throw new RuntimeException('Notification API rejected the request.');
}

if (($response['duplicate'] ?? false) === true) {
    // A previous attempt already created this exact source event.
} else {
    // The notification was newly created.
}
```

## Error handling

| HTTP status | Meaning | Sender action |
| --- | --- | --- |
| `200` | Existing notification returned for a duplicate source event | Treat as successful idempotent completion. |
| `201` | Notification created | Record normal success. |
| `401` | Missing, invalid, or too-short Bearer key | Check ignored local configuration and the Authorization header; do not retry blindly. |
| `404` | Recipient does not exist or is inactive | Re-check the authoritative TULFMS user ID; do not retry until corrected. |
| `405` | HTTP method is not allowed for the route | Use `POST` for the sender endpoint. |
| `415` | Content type is not JSON | Send `Content-Type: application/json`. |
| `422` | Invalid body, JSON, field value, or reference pair | Correct the request data before retrying. |
| `500` | Unexpected server failure | Log the request ID and retry only with the same `sourceEventId` after investigating. |

Responses include a `timeStamp`; successful creation also includes the sender-provided `requestID`. Do not log API keys. Avoid logging notification messages if they may contain sensitive claim details.

## Safe local integration test

1. A project maintainer adds a different locally generated random key for the sender module in ignored `config/local.php`.
2. Use an existing active test user ID as `recipientUserId`; do not create a user solely for this request.
3. Send a valid request with a clearly temporary, recipient-specific `sourceEventId`, such as `manual-test:claim-101:approved:<user-id>`.
4. Confirm HTTP `201`, `status: "S"`, and `duplicate: false`.
5. Sign in as that same user and confirm the Notification Centre badge and history show the notification.
6. Repeat the exact same request. Confirm HTTP `200` and `duplicate: true`, with no second notification shown.
7. Mark the notification read in the Notification Centre and confirm the unread count changes.
8. Remove the temporary test notification only through an agreed development cleanup procedure after testing; never delete production or another module’s records.

## Existing browser endpoints (not sender APIs)

These endpoints are used by the implemented Notification Centre and require the recipient’s authenticated TULFMS session. Sender modules should not use them to create notifications.

| Method | Route | Purpose |
| --- | --- | --- |
| `GET` | `api/notifications` | Current user’s notifications; optional `page` 1–10,000, `limit` 1–100, and `filter` (`all`, `unread`, `read`); default filter `unread` |
| `GET` | `api/notifications/history` | Current user’s paginated history; same optional filters, with default filter `all` |
| `GET` | `api/notifications/unread-count` | Current user’s unread count |
| `POST` | `api/notifications/read` | Mark one owned notification read; requires form `csrf`, `notificationId`, optional `requestID` |
| `POST` | `api/notifications/read-all` | Mark all current user notifications read; requires form `csrf`, optional `requestID` |

An invalid or missing CSRF token on either browser `POST` endpoint returns HTTP `419`. These browser endpoints do not accept a sender Bearer key in place of the authenticated user session.

# Notification Management API

This module provides in-app notifications only. Sender modules must never write the `notifications` table directly.

## Sender configuration

Configure module-specific Bearer keys in ignored `config/local.php`:

```php
'services' => [
    'notification_api_keys' => [
        'lost_reporting' => 'replace-with-a-server-side-random-key',
        'found_item' => 'replace-with-a-server-side-random-key',
        'ownership_claims' => 'replace-with-a-server-side-random-key',
    ],
],
```

The key determines `source_module`; callers cannot supply or override it in the JSON request.

## Internal sender endpoint

`POST index.php?route=api/notifications`

Headers: `Authorization: Bearer <module-key>`, `Content-Type: application/json`

```json
{
  "requestID": "claim-101-approved",
  "recipientUserId": "25WMR09877",
  "sourceEventId": "claim:101:approved",
  "eventType": "claim.approved",
  "title": "Claim approved",
  "message": "Your ownership claim has been approved.",
  "referenceType": "claim",
  "referenceId": "101"
}
```

Responses include `status`, `timeStamp`, `requestID`, and notification data. Repeating the same source-module/source-event pair returns the existing notification with `duplicate: true`.

## Session endpoints

Authenticated users may call:

| Method | Route | Purpose |
| --- | --- | --- |
| GET | `api/notifications` | List current-user notifications; default filter is unread |
| GET | `api/notifications/history` | List current-user notification history |
| GET | `api/notifications/unread-count` | Get current-user unread count |
| POST | `api/notifications/read` | Mark one owned notification read; form fields `csrf`, `notificationId`, optional `requestID` |
| POST | `api/notifications/read-all` | Mark all current-user unread notifications read; form fields `csrf`, optional `requestID` |

Notification centre UI is intentionally not included in this backend phase.

# Proposed team integration contract — review together

This contract is a proposal for local integration. It has not been agreed with or tested against your teammates' code.

## Identity and shared login

The module does not create real login credentials. In live mode, the User Management module must authenticate the user and populate a server-side PHP session:

- Session name: `TULFMS_SESSION` (configurable).
- Session user ID key: `tulfms_user_id` (configurable).
- Session value: a string matching `[A-Za-z0-9_-]{1,64}`.
- Both modules must share the same origin, cookie path, session handler and session storage. Localhost and 127.0.0.1 are different cookie hosts. Use the same one consistently.
- Different ports share cookies for a host, but cannot by themselves share server-side session storage. Separate servers must agree on a real authentication mechanism rather than passing a userId in a browser request.
- Never set the session user ID from query parameters or from an unverified form value.
- The authenticated login must regenerate the session ID and use the same cookie security settings.
- The sign-out button here clears the shared user ID; adapt the application's overall logout if it also stores roles or other identity fields.

Set `app.demo_mode` to `false`, configure the login URL, and supply the real User API details in `config/local.php`. Demo records can remain labelled as examples in your development database; use a separate database for real data. No automatic cleanup is performed.

The `lost_reporters` table stores a minimal profile snapshot returned by the User API. It is not the authority for authentication. The LostReport model references Reporter through an Eloquent relationship. Discuss the snapshot with your group before merging it with an existing User entity.

## User API consumed by Module 2

Configure `services.user_api_url` to your teammate's complete GET endpoint. Only this configured endpoint is used; browser input cannot choose a remote URL. Set `services.user_api_key` if required. Local HTTP is supported for development; use HTTPS when sending credentials outside the local machine. Redirects are not followed.

Request:

| Parameter | Type | Required | Meaning |
| --- | --- | --- | --- |
| userId | string | Yes | Authenticated session user ID |
| requestID | string | Yes | Random 32-character request identifier |

Header: `Accept: application/json`. When configured, `Authorization: Bearer <user_api_key>`.

Expected HTTP 200 JSON:

```json
{
  "status": "S",
  "timeStamp": "2026-12-02 16:00:00",
  "userDetails": {"userId": "25WMR09877", "userName": "Example Student"}
}
```

Names are limited to 100 characters. The returned user ID must equal the authenticated session ID. Submit and edit requests use this service before saving. Requests fail visibly if it times out, is unavailable, returns invalid JSON or violates the contract; there is no fake-data fallback in live mode. Connect timeout is 2 seconds; overall timeout is 5 seconds. An HTTP profile lookup alone is not authentication.

If your teammate uses different names, adapt `UserApiClient::fetch()` together and update this agreement.

## Lost Reports API exposed by Module 2

Example URL on START.bat server:

`http://127.0.0.1:8000/index.php?route=api/lost-reports&requestID=matching001`

Method: GET. Header: `Authorization: Bearer <lost_api_key>`.

The initial setup generates a random key in `config/local.php`. Copy only the key to your trusted teammate's server-side configuration. Never embed it in browser JavaScript, put it in a URL or commit local.php to Git.

| Parameter | Type | Requirement | Meaning |
| --- | --- | --- | --- |
| requestID | string | Required unless timeStamp supplied | 1–64 letters, numbers, underscores or hyphens |
| timeStamp | string | Required unless requestID supplied | `YYYY-MM-DD HH:MM:SS` |
| reportId | positive integer | Optional | Return one open report |
| page | positive integer | Optional | Default 1, maximum 10000 |
| limit | positive integer | Optional | Default 20, maximum 100 |
| category | string | Optional | One of the application's category labels |

The request ID is a tracking value, not a secret, anti-replay token or authentication credential. List responses are ordered by ID; callers can paginate. Since results can change, callers should tolerate records moving between pages. There is no matching algorithm in this service.

Response example:

```json
{
  "status": "S",
  "requestID": "matching001",
  "data": [
    {
      "reportId": 1,
      "title": "Black laptop sleeve",
      "category": "Electronics",
      "description": "A black sleeve with a small green tag.",
      "location": "Main Library, Level 2",
      "lostDate": "2026-12-01",
      "status": "Open",
      "updatedAt": "2026-12-02 16:00:00"
    }
  ],
  "pagination": {"page": 1, "limit": 20, "total": 1, "pages": 1},
  "timeStamp": "2026-12-02 16:00:00"
}
```

`status` at the response root is S (success), F (client/request failure) or E (server/upstream failure). The nested report `status` is its business state, Open. Response timestamps use Asia/Kuala_Lumpur. An individual report request returns an object in `data` and no `pagination`.

Only Open reports are exposed. Withdrawn reports return 404 on individual lookups. Reporter identities, photograph storage paths, withdrawal reasons and event history are omitted. The service is read-only. Do not call it as though it updates matching, claims or handover status.

HTTP errors: 401 invalid key; 404 unavailable open report; 405 incorrect method; 422 invalid parameters; 500 server error. Error bodies include `status`, `message`, `timeStamp`.

## Development limitation

PHP's built-in server is intended for local development. It normally handles one request at a time. When integrating with a User API hosted in the same PHP process, use Laragon Apache or separate processes/ports to avoid a request waiting on itself. Use a public/ document root and retain private-directory restrictions. This package is a local demonstration, not a production deployment configuration.

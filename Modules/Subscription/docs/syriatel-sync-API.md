# Syriatel Sync API

## Endpoint

`GET /api/checkout/syriatel/sync`

Syriatel sends all values as URL query parameters. The endpoint accepts GET requests only.

## Parameters

| Parameter | Required | Description |
| --- | --- | --- |
| `gsm` | Yes | Eight-digit subscriber number. |
| `status` | Yes | `1` activates the subscriber; `-1` deactivates the subscriber. |
| `username` | Yes | Shared Syriatel provider username. |
| `password` | Yes | Shared Syriatel provider password. |

Example request:

```text
GET /api/checkout/syriatel/sync?gsm=91234567&status=1&username=provider-user&password=provider-password
```

Each valid request overwrites the subscriber's active state. No renewal, grace-period, or suspended-state processing is performed.

## Successful Response

```json
{"sync_status":"OK","prov_description":"The synchronization was completed successfully","prov_error_code":0}
```

## Failure Response

```json
{"sync_status":"FAILED","prov_description":"The synchronization was unsuccessful.","prov_error_code":<code>}
```

| Error code | Description |
| --- | --- |
| `1` | Invalid GSM. |
| `2` | Invalid status value. |
| `3` | Unauthorized username or password. |
```
# Syriatel Callback API

## Endpoint

`GET /api/checkout/syriatel/callback`

Send every value as a URL query parameter. The endpoint accepts only GET requests.

## Parameters

| Parameter | Required | Description |
| --- | --- | --- |
| `transactionId` | Yes | Syriatel transaction identifier. |
| `gsm` | Conditional | Eight-digit subscriber number. Required when `msisdn` is absent. |
| `msisdn` | Conditional | Subscriber number in `9639XXXXXXXX` format. Required when `gsm` is absent. |
| `status` | Conditional | Callback status. Required when `res` is absent. |
| `res` | Conditional | Syriatel result value. Required when `status` is absent. |
| `action` | No | Service action, for example `Act`, `Deact`, or `Status`. |
| `service` | No | Syriatel service identifier. |
| `voucherID` | No | Voucher identifier for charging callbacks. |
| `reason` | No | Failure reason supplied by Syriatel. |

Example request:

```text
GET /api/checkout/syriatel/callback?transactionId=123456789012&msisdn=963912345678&status=SUCCESS
```

## Successful Response

The successful response body and field order are fixed:

```json
{
  "status": "true",
  "message": "Callback received successfully",
  "data": [],
  "token": "",
  "user_status": "true",
  "request_data": []
}
```

## Errors

| HTTP status | Error code | Description |
| --- | --- | --- |
| `422` | `CALLBACK_INVALID_PARAMETERS` | A required parameter is missing or has an invalid format. The response `data.description` gives the validation detail. |

Error response example:

```json
{
  "status": "false",
  "message": "CALLBACK_INVALID_PARAMETERS",
  "data": {
    "description": "The transaction id field is required."
  },
  "token": "",
  "user_status": "true",
  "request_data": []
}
```
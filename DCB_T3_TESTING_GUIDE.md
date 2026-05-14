# DCB T3 API Integration Testing Guide

## Status: ✅ Configuration Verified

Your DCB T3 credentials have been successfully added to the `.env` file:
- **Client Key**: `pHXsNO3Jd9lj00p0uqzdvWEiMpnaghcF`
- **Client Secret**: `VPCEGL4DRhIhgJko`

## Configuration Details

| Setting | Value |
|---------|-------|
| OAuth URL | `https://qaapix.vodacom.co.za/oauth-framework/generateaccesstoken` |
| API Base URL | `https://qaapix.vodacom.co.za` |
| Partner Name | `20250513_ELVIMICHAEL` |
| Service ID | `vc-elvimichael-hidaya-01` |
| Package ID (Trial) | `package:p-elvimichael-hidaya-c-01_TAX_3_8_999_999_999_TRIAL_*_*_false_false_*` |
| Package ID (Standard) | `package:p-elvimichael-hidaya-c-01_TAX_3_8_999_999_999_*_*_*_false_false_*` |

## Available API Endpoints

All endpoints require authentication (Bearer token from OAuth).

### 1. Generate Access Token
**Endpoint**: `POST /api/checkout/dcb-t3/generate-access-token`

**Description**: Obtain an OAuth Bearer token from Vodacom (valid for 24 hours)

**Request**:
```bash
curl -X POST "http://localhost:8000/api/checkout/dcb-t3/generate-access-token" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{}'
```

**Expected Response**:
```json
{
  "status": "true",
  "message": "OAuth Token Generation: SUCCESS",
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLC...",
    "token_type": "Bearer",
    "expires_in": 86400
  }
}
```

---

### 2. Get Service Eligibility
**Endpoint**: `POST /api/checkout/dcb-t3/service-eligibility`

**Description**: Check if the subscriber is eligible for the service

**Required Authentication**: Bearer token (get from generate-access-token)

**Request Body**:
```json
{
  "sourceTransactionId": "550e8400-e29b-41d4-a716-446655440000"
}
```

**Request Example**:
```bash
curl -X POST "http://localhost:8000/api/checkout/dcb-t3/service-eligibility" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -d '{
    "sourceTransactionId": "550e8400-e29b-41d4-a716-446655440000"
  }'
```

---

### 3. Product Offering Qualification (Online)
**Endpoint**: `POST /api/checkout/dcb-t3/product-offering-qualification`

**Description**: Request redirect qualification for online purchase flow

**Required Parameters**:
- `partner_redirect_url` (required, URL): The callback URL after subscription
- `client_txn_id` (required, string): Unique transaction ID
- `sourceTransactionId` (optional, UUID): Transaction identifier
- `with_trial` (optional, boolean): Include trial package (default: true)
- `package_id` (optional, string): Override default package ID

**Request Example**:
```bash
curl -X POST "http://localhost:8000/api/checkout/dcb-t3/product-offering-qualification" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -d '{
    "sourceTransactionId": "550e8400-e29b-41d4-a716-446655440000",
    "partner_redirect_url": "https://yourdomain.com/subscription/callback",
    "client_txn_id": "txn-123456789",
    "with_trial": true
  }'
```

---

### 4. Product Offering Qualification (Offline)
**Endpoint**: `POST /api/checkout/dcb-t3/product-offering-qualification-offline`

**Description**: Request redirect qualification for offline purchase flow

**Required Parameters**:
- `partner_redirect_url` (required, URL): The callback URL
- `client_txn_id` (required, string): Unique transaction ID
- `purchase_frequency` (required, enum): One of: `daily`, `weekly`, `monthly`
- `sourceTransactionId` (optional, UUID): Transaction identifier
- `with_trial` (optional, boolean): Include trial package (default: true)
- `package_id` (optional, string): Override default package ID

**Request Example**:
```bash
curl -X POST "http://localhost:8000/api/checkout/dcb-t3/product-offering-qualification-offline" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -d '{
    "sourceTransactionId": "550e8400-e29b-41d4-a716-446655440000",
    "partner_redirect_url": "https://yourdomain.com/subscription/callback",
    "client_txn_id": "txn-123456789",
    "purchase_frequency": "weekly",
    "with_trial": true
  }'
```

---

### 5. Callback Handler
**Endpoint**: `POST /api/checkout/dcb-t3/callback`

**Description**: Receive and process callback notifications from Vodacom DCB

**Request Body** (Vodacom will send):
```json
{
  "sourceTransactionId": "550e8400-e29b-41d4-a716-446655440000",
  "apiGatewayTransactionId": "gateway-txn-id",
  "status": "completed",
  "subscription-id": "sub-123456",
  "reason": "success"
}
```

---

## Testing with Postman

A Postman collection is available in your project: `Hidaya-API.postman_collection V2.json`

**Setup Steps**:
1. Import the collection into Postman
2. Set the collection variables:
   - `base_url`: Your API server URL (e.g., `http://localhost:8000`)
   - `dcb_t3_token`: Will be automatically set by the generate-access-token test script

**Pre-configured Tests in Collection**:
- The collection has test scripts that automatically extract and save the access token
- Use the token in subsequent requests for service eligibility and qualification checks

---

## Testing Steps

### Step 1: Get Access Token
```bash
# Generate token first
TOKEN_RESPONSE=$(curl -s -X POST "http://localhost:8000/api/checkout/dcb-t3/generate-access-token" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{}')

# Extract token from response
TOKEN=$(echo $TOKEN_RESPONSE | jq -r '.data.access_token')
echo "Access Token: $TOKEN"
```

### Step 2: Test Service Eligibility
```bash
curl -X POST "http://localhost:8000/api/checkout/dcb-t3/service-eligibility" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "sourceTransactionId": "550e8400-e29b-41d4-a716-446655440000"
  }' | jq
```

### Step 3: Test Online Qualification
```bash
curl -X POST "http://localhost:8000/api/checkout/dcb-t3/product-offering-qualification" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "sourceTransactionId": "550e8400-e29b-41d4-a716-446655440000",
    "partner_redirect_url": "https://yourdomain.com/callback",
    "client_txn_id": "test-txn-'$(date +%s)'",
    "with_trial": true
  }' | jq
```

### Step 4: Test Offline Qualification
```bash
curl -X POST "http://localhost:8000/api/checkout/dcb-t3/product-offering-qualification-offline" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "sourceTransactionId": "550e8400-e29b-41d4-a716-446655440000",
    "partner_redirect_url": "https://yourdomain.com/callback",
    "client_txn_id": "test-txn-'$(date +%s)'",
    "purchase_frequency": "weekly",
    "with_trial": true
  }' | jq
```

---

## Response Status Codes

| HTTP Code | Meaning |
|-----------|---------|
| 200 | Success - Operation completed successfully |
| 400 | Bad Request - Invalid parameters |
| 401 | Unauthorized - Missing or invalid authentication |
| 422 | Unprocessable Entity - Validation error |
| 500 | Server Error - Internal error |

---

## Implementation Files

The DCB T3 integration consists of:

1. **Service Class**: `Modules/Subscription/Services/DcbT3.php`
   - Handles OAuth token generation
   - Manages API calls to Vodacom

2. **API Controller**: `Modules/Subscription/Http/Controllers/Api/DcbT3Controller.php`
   - Handles HTTP requests
   - Validates request parameters
   - Returns standardized API responses

3. **Configuration**: `config/dcb_t3.php`
   - OAuth and API URLs
   - Client credentials
   - Package IDs

4. **Routes**: `Modules/Subscription/Routes/api.php`
   - Defines all DCB T3 API endpoints

---

## Troubleshooting

### Issue: "DCB access token is missing from OAuth response"
- **Cause**: OAuth token generation failed or returned empty
- **Solution**: 
  - Verify client key and secret are correct in `.env`
  - Check if Vodacom OAuth endpoint is accessible
  - Verify network connectivity to `https://qaapix.vodacom.co.za`

### Issue: "Invalid JSON response from DCB operation"
- **Cause**: API response is malformed
- **Solution**:
  - Check if the API base URL is correct
  - Verify the Bearer token is still valid (24-hour expiry)
  - Check API request parameters

### Issue: "Service eligibility not found"
- **Cause**: Subscriber not eligible or service ID incorrect
- **Solution**:
  - Verify service ID matches what was registered with Vodacom
  - Check subscriber details with Vodacom

---

## Next Steps

1. **Test with your staging environment** before deploying to production
2. **Implement webhook handlers** for callback notifications
3. **Add subscription lifecycle management** (renewal, cancellation, etc.)
4. **Implement error handling** and retry logic
5. **Set up monitoring** for DCB T3 API calls and failures
6. **Document callback handling** in your application

---

## Support

For issues with the DCB T3 integration, contact:
- **Vodacom Support**: Check with your Vodacom account manager
- **API Reference**: Vodacom DCB T3 API documentation
- **Postman Collection**: Use the provided collection for quick testing

#!/bin/bash

# DCB T3 API Test Script using curl
# This tests the DCB T3 integration by making direct HTTP requests

BASE_URL="http://localhost:8000/api/checkout/dcb-t3"
TOKEN_ENDPOINT="http://localhost:8000/api/checkout/dcb-t3/generate-access-token"

echo ""
echo "🚀 DCB T3 API Integration Tests"
echo "═══════════════════════════════════════════"
echo "Testing endpoints:"
echo "  - Generate Access Token: POST $TOKEN_ENDPOINT"
echo "═══════════════════════════════════════════"
echo ""

# Test 1: Generate Access Token
echo "TEST 1: Generate Access Token"
echo "──────────────────────────────"
echo "→ Sending request to: $TOKEN_ENDPOINT"
echo ""

curl -X POST "$TOKEN_ENDPOINT" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -w "\n\nHTTP Status: %{http_code}\n" \
  -d '{}'

echo ""
echo ""

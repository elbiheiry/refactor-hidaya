<?php

/**
 * DCB T3 API Test Script
 * 
 * This script tests the DCB T3 API integration without needing artisan commands.
 * Run it with: php test_dcb_t3.php
 */

require __DIR__ . '/bootstrap/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Modules\Subscription\Services\DcbT3;
use Illuminate\Http\Request;

echo "\n";
echo "🚀 DCB T3 API Integration Tests\n";
echo "═══════════════════════════════════════════\n";
echo "Configuration:\n";
echo "  OAuth URL: " . config('dcb_t3.oauth_url') . "\n";
echo "  API Base URL: " . config('dcb_t3.api_base_url') . "\n";
echo "  Partner Name: " . config('dcb_t3.partner_name') . "\n";
echo "  Service ID: " . config('dcb_t3.service_id') . "\n";
echo "═══════════════════════════════════════════\n\n";

$dcbT3 = app(DcbT3::class);

// Test 1: Generate Access Token
echo "TEST 1: Generate Access Token\n";
echo "──────────────────────────────\n";
try {
    echo "→ Sending OAuth request to Vodacom...\n";
    $response = $dcbT3->generateAccessToken();

    if (!isset($response['access_token'])) {
        throw new Exception('No access token in response');
    }

    echo "✓ Access Token: " . substr($response['access_token'], 0, 20) . "...\n";
    echo "✓ Token Type: " . ($response['token_type'] ?? 'Bearer') . "\n";
    echo "✓ Expires In: " . ($response['expires_in'] ?? 'N/A') . " seconds\n";
    echo "✅ OAuth Token Generation: SUCCESS\n";
    echo "\n";
} catch (Exception $th) {
    echo "✗ Test Failed: " . $th->getMessage() . "\n";
    echo "\n";
}

// Test 2: Get Service Eligibility
echo "TEST 2: Get Service Eligibility\n";
echo "────────────────────────────────\n";
try {
    echo "→ Requesting service eligibility...\n";
    $request = new Request([
        'sourceTransactionId' => (string) \Illuminate\Support\Str::uuid(),
    ]);

    $response = $dcbT3->getServiceEligibility($request);

    echo "✓ Response received\n";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    echo "✅ Service Eligibility: SUCCESS\n";
    echo "\n";
} catch (Exception $th) {
    echo "✗ Test Failed: " . $th->getMessage() . "\n";
    echo "\n";
}

// Test 3: Product Offering Qualification (Online)
echo "TEST 3: Product Offering Qualification (Online)\n";
echo "───────────────────────────────────────────────\n";
try {
    echo "→ Requesting product offering qualification (online)...\n";
    $request = new Request([
        'sourceTransactionId' => (string) \Illuminate\Support\Str::uuid(),
        'partner_redirect_url' => 'https://example.com/callback',
        'client_txn_id' => 'test-txn-' . time(),
        'with_trial' => true,
    ]);

    $response = $dcbT3->productOfferingQualification($request);

    echo "✓ Response received\n";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    echo "✅ Product Offering Qualification (Online): SUCCESS\n";
    echo "\n";
} catch (Exception $th) {
    echo "✗ Test Failed: " . $th->getMessage() . "\n";
    echo "\n";
}

// Test 4: Product Offering Qualification (Offline)
echo "TEST 4: Product Offering Qualification (Offline)\n";
echo "────────────────────────────────────────────────\n";
try {
    echo "→ Requesting product offering qualification (offline)...\n";
    $request = new Request([
        'sourceTransactionId' => (string) \Illuminate\Support\Str::uuid(),
        'partner_redirect_url' => 'https://example.com/callback',
        'client_txn_id' => 'test-txn-' . time(),
        'with_trial' => true,
        'purchase_frequency' => 'weekly',
    ]);

    $response = $dcbT3->productOfferingQualificationOffline($request);

    echo "✓ Response received\n";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    echo "✅ Product Offering Qualification (Offline): SUCCESS\n";
    echo "\n";
} catch (Exception $th) {
    echo "✗ Test Failed: " . $th->getMessage() . "\n";
    echo "\n";
}

echo "═══════════════════════════════════════════\n";
echo "✅ All tests completed!\n";
echo "═══════════════════════════════════════════\n\n";

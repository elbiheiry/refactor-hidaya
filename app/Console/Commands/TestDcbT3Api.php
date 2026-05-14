<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Subscription\Services\DcbT3;
use Illuminate\Http\Request;

class TestDcbT3Api extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dcb:test {test?}';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Test DCB T3 API integration';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dcbT3 = app(DcbT3::class);
        $testName = $this->argument('test');

        $tests = [
            'token' => 'Generate Access Token',
            'eligibility' => 'Get Service Eligibility',
            'qualification-online' => 'Product Offering Qualification (Online)',
            'qualification-offline' => 'Product Offering Qualification (Offline)',
        ];

        if ($testName && !array_key_exists($testName, $tests)) {
            $this->error("Test '{$testName}' not found. Available tests: " . implode(', ', array_keys($tests)));
            return 1;
        }

        $this->info('🚀 DCB T3 API Integration Tests');
        $this->line('═══════════════════════════════════════════');
        $this->line('Configuration:');
        $this->line('  OAuth URL: ' . config('dcb_t3.oauth_url'));
        $this->line('  API Base URL: ' . config('dcb_t3.api_base_url'));
        $this->line('  Partner Name: ' . config('dcb_t3.partner_name'));
        $this->line('  Service ID: ' . config('dcb_t3.service_id'));
        $this->line('═══════════════════════════════════════════');

        if ($testName) {
            $this->runTest($testName, $tests[$testName], $dcbT3);
        } else {
            foreach ($tests as $key => $label) {
                $this->runTest($key, $label, $dcbT3);
                $this->line('');
            }
        }

        return 0;
    }

    private function runTest($testKey, $testLabel, DcbT3 $dcbT3)
    {
        try {
            $this->info("✓ Testing: $testLabel");

            switch ($testKey) {
                case 'token':
                    $this->testGenerateAccessToken($dcbT3);
                    break;

                case 'eligibility':
                    $this->testGetServiceEligibility($dcbT3);
                    break;

                case 'qualification-online':
                    $this->testProductOfferingQualification($dcbT3, false);
                    break;

                case 'qualification-offline':
                    $this->testProductOfferingQualification($dcbT3, true);
                    break;
            }
        } catch (\Throwable $th) {
            $this->error("✗ Test Failed: " . $th->getMessage());
            $this->line("<fg=red>" . $th->getTraceAsString() . "</>");
        }
    }

    private function testGenerateAccessToken(DcbT3 $dcbT3)
    {
        $this->line('  → Sending OAuth request to Vodacom...');
        $response = $dcbT3->generateAccessToken();

        if (!isset($response['access_token'])) {
            throw new \RuntimeException('No access token in response');
        }

        $this->line("  ✓ Access Token: " . substr($response['access_token'], 0, 20) . '...');
        $this->line("  ✓ Token Type: " . $response['token_type'] ?? 'Bearer');
        $this->line("  ✓ Expires In: " . $response['expires_in'] ?? 'N/A' . " seconds");
        $this->info("✅ OAuth Token Generation: SUCCESS");
    }

    private function testGetServiceEligibility(DcbT3 $dcbT3)
    {
        $this->line('  → Requesting service eligibility...');

        $request = new Request([
            'sourceTransactionId' => \Illuminate\Support\Str::uuid(),
        ]);

        $response = $dcbT3->getServiceEligibility($request);

        $this->line("  ✓ Response received");
        $this->displayResponse($response);
        $this->info("✅ Service Eligibility: SUCCESS");
    }

    private function testProductOfferingQualification(DcbT3 $dcbT3, bool $offline = false)
    {
        $method = $offline ? 'productOfferingQualificationOffline' : 'productOfferingQualification';
        $this->line('  → Requesting product offering qualification (' . ($offline ? 'offline' : 'online') . ')...');

        $request = new Request([
            'sourceTransactionId' => (string) \Illuminate\Support\Str::uuid(),
            'partner_redirect_url' => 'https://example.com/callback',
            'client_txn_id' => 'test-txn-' . time(),
            'with_trial' => true,
        ]);

        if ($offline) {
            $request->merge([
                'purchase_frequency' => 'weekly',
            ]);
        }

        $response = $dcbT3->$method($request);

        $this->line("  ✓ Response received");
        $this->displayResponse($response);
        $this->info("✅ Product Offering Qualification (" . ($offline ? 'Offline' : 'Online') . "): SUCCESS");
    }

    private function displayResponse($response, $indent = 2)
    {
        $json = json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $lines = explode("\n", $json);

        foreach ($lines as $line) {
            $this->line(str_repeat(' ', $indent) . $line);
        }
    }
}

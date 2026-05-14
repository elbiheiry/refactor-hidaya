<?php

namespace Modules\Subscription\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class DcbT3
{
    public function generateAccessToken(): array
    {
        $response = Http::asForm()
            ->withHeaders([
                'Authorization' => 'Basic ' . base64_encode(config('dcb_t3.client_key') . ':' . config('dcb_t3.client_secret')),
            ])
            ->post(config('dcb_t3.oauth_url'), [
                'grant_type' => 'client_credentials',
            ]);

        return $this->decodeOrFail($response->body(), 'generateAccessToken');
    }

    public function getServiceEligibility(Request $request): array
    {
        $payload = [
            'sourceTransactionId' => $request->input('sourceTransactionId', (string) Str::uuid()),
            'name' => 'getServiceEligibility',
            'relatedParty' => $request->input('relatedParty', [
                [
                    'id' => config('dcb_t3.service_id'),
                    '@referredType' => 'service-id',
                ],
            ]),
        ];

        return $this->callDcbApi('getServiceEligibility', $payload, $request);
    }

    public function productOfferingQualification(Request $request): array
    {
        return $this->callProductOfferingQualification($request, false);
    }

    public function productOfferingQualificationOffline(Request $request): array
    {
        return $this->callProductOfferingQualification($request, true);
    }

    private function callProductOfferingQualification(Request $request, bool $offline): array
    {
        // Resolve package ID: caller can override; otherwise default to trial or standard tier
        $defaultPackageId = filter_var($request->input('with_trial', true), FILTER_VALIDATE_BOOLEAN)
            ? config('dcb_t3.package_id_trial')
            : config('dcb_t3.package_id_standard');

        $relatedParty = [
            [
                'id' => $request->input('package_id', $defaultPackageId),
                '@referredType' => 'package-id',
            ],
            [
                'id' => $request->input('partner_name', config('dcb_t3.partner_name')),
                '@referredType' => 'partner-name',
            ],
            [
                'id' => $request->input('partner_redirect_url'),
                '@referredType' => 'partner-redirect-url',
            ],
            [
                'id' => $request->input('client_txn_id'),
                '@referredType' => 'client-txn-id',
            ],
            [
                'id' => $request->input('service_id', config('dcb_t3.service_id')),
                '@referredType' => 'service-id',
            ],
        ];

        if ($offline) {
            $relatedParty[] = [
                'id' => $request->input('purchase_frequency'),
                '@referredType' => 'purchase-frequency',
            ];
        }

        $payload = [
            'sourceTransactionId' => $request->input('sourceTransactionId', (string) Str::uuid()),
            'name' => 'catalogfullpackage',
            'relatedParty' => $relatedParty,
        ];

        return $this->callDcbApi('productOfferingQualification', $payload, $request);
    }

    private function callDcbApi(string $path, array $payload, Request $request): array
    {
        $tokenResponse = $this->generateAccessToken();
        $accessToken = $tokenResponse['access_token'] ?? null;

        if (empty($accessToken)) {
            throw new RuntimeException('DCB access token is missing from OAuth response.');
        }

        $headers = [
            'Authorization' => 'Bearer ' . $accessToken,
            'Content-Type' => 'application/json',
        ];

        $acr = $request->header('X-ACR', $request->input('x_acr'));
        if (!empty($acr)) {
            $acr = trim((string) $acr);

            // Guard against unresolved placeholders and malformed values before hitting partner API.
            if (Str::startsWith($acr, '{{') || Str::endsWith($acr, '}}')) {
                throw new RuntimeException('Invalid X-ACR header: unresolved variable placeholder.');
            }

            if (!ctype_xdigit($acr)) {
                throw new RuntimeException('Invalid X-ACR header: must be a hexadecimal string.');
            }

            $headers['X-ACR'] = $acr;
        }

        $response = Http::withHeaders($headers)
            ->post(rtrim(config('dcb_t3.api_base_url'), '/') . '/v1/productofferingmanagement/' . ltrim($path, '/'), $payload);

        return $this->decodeOrFail($response->body(), $path);
    }

    private function decodeOrFail(string $body, string $operation): array
    {
        $decoded = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            throw new RuntimeException('Invalid JSON response from DCB operation [' . $operation . '].');
        }

        return $decoded;
    }
}

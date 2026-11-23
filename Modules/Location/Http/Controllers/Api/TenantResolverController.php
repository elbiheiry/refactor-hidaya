<?php

namespace Modules\Location\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class TenantResolverController extends ApiController
{
    public function tenants()
    {
        try {
            $tenants = Tenant::query()
                ->select(['id', 'name', 'phone_code', 'short_code', 'url', 'flag', 'free_trial', 'redirection', 'channel_id_flag', 'type_flag', 'default_language'])
                ->where('status', 1)
                ->orderBy('id')
                ->get()
                ->map(function (Tenant $tenant) {
                    return [
                        'id' => $tenant->id,
                        'name' => $tenant->name,
                        'phone_code' => $tenant->phone_code,
                        'short_code' => $tenant->short_code,
                        'url' => $tenant->url,
                        'flag' => $tenant->flag_url,
                        'free_trial' => $tenant->free_trial,
                        'redirection' => $tenant->redirection,
                        'channel_id_flag' => $tenant->channel_id_flag,
                        'type_flag' => $tenant->type_flag,
                        'default_language' => $tenant->default_language,
                    ];
                })
                ->values();

            $this->status = 'true';
            $this->message = 'Tenants retrieved successfully.';
            $this->data = $tenants;
        } catch (\Throwable $exception) {
            $this->status = 'false';
            $this->message = 'Something went wrong while retrieving tenants.';
            $this->data = new \stdClass();
        }

        $this->response();
    }

    /**
     * Retrieve Apple (iOS) app version.
     *
     * @OA\Get(
     *     path="/api/apple-version",
     *     operationId="getAppleVersion",
     *     tags={"Location"},
     *     summary="Get Apple app version",
     *     description="Returns configured iOS version used by the app for force-update checks.",
     *     @OA\Response(
     *         response=200,
     *         description="Apple version retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Apple version retrieved successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="apple_version", type="string", example="9.5")
     *             )
     *         )
     *     )
     * )
     */
    public function appleVersion()
    {
        try {
            $this->status = 'true';
            $this->message = 'Apple version retrieved successfully.';
            $this->data = [
                'apple_version' => (string) 1.0,
            ];
        } catch (\Throwable $exception) {
            $this->status = 'false';
            $this->message = 'Something went wrong while retrieving apple version.';
            $this->data = new \stdClass();
        }

        $this->response();
    }

    /**
     * @OA\Get(
     *     path="/api/tenant/current",
     *     operationId="getCurrentTenant",
     *     tags={"Location"},
     *     summary="Resolve current tenant",
     *     description="Resolves tenant from latitude/longitude first, then from IP address.",
     *     @OA\Parameter(
     *         name="lat",
     *         in="query",
     *         required=false,
     *         description="Latitude (must be sent with lng)",
     *         @OA\Schema(type="number", format="float", example=24.7136)
     *     ),
     *     @OA\Parameter(
     *         name="lng",
     *         in="query",
     *         required=false,
     *         description="Longitude (must be sent with lat)",
     *         @OA\Schema(type="number", format="float", example=46.6753)
     *     ),
     *     @OA\Parameter(
     *         name="ip",
     *         in="query",
     *         required=false,
     *         description="Optional IP address override",
     *         @OA\Schema(type="string", example="8.8.8.8")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tenant resolved response",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Tenant resolved successfully."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="tenant", type="object",
     *                     @OA\Property(property="id", type="integer", example=2),
     *                     @OA\Property(property="name", type="string", example="Saudi Arabia"),
     *                     @OA\Property(property="short_code", type="string", example="ksa"),
     *                     @OA\Property(property="url", type="string", example="ksa.hidaya.me"),
     *                     @OA\Property(property="logo", type="string", nullable=true)
     *                 ),
     *                 @OA\Property(property="resolved_by", type="string", example="lat_lng"),
     *                 @OA\Property(property="geo", type="object",
     *                     @OA\Property(property="country_code", type="string", example="SA"),
     *                     @OA\Property(property="country_name", type="string", example="Saudi Arabia"),
     *                     @OA\Property(property="ip", type="string", example="8.8.8.8", nullable=true),
     *                     @OA\Property(property="lat", type="number", format="float", nullable=true),
     *                     @OA\Property(property="lng", type="number", format="float", nullable=true)
     *                 )
     *             )
     *         )
     *     )
     * )
     *                     @OA\Property(property="name", type="string", example="Syria"),
     *                     @OA\Property(property="country", type="string", example="Syria"),
     *                     @OA\Property(property="phone_code", type="string", example="+963"),
     *                     @OA\Property(property="short_code", type="string", example="sy"),
     *                     @OA\Property(property="url", type="string", example="sy.hidaya.me"),
     *                     @OA\Property(property="logo", type="string", nullable=true),
     *                     @OA\Property(property="flag", type="string", nullable=true, example="Flag-Syria.png"),
     *                     @OA\Property(property="flag_url", type="string", nullable=true, example="https://api.example.com/img/Flag-Syria.png")
     *     tags={"Location"},
     *     summary="Resolve current tenant",
     *     description="Resolves tenant from latitude/longitude first, then from IP address.",
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="lat", type="number", format="float", example=24.7136),
     *             @OA\Property(property="lng", type="number", format="float", example=46.6753),
     *             @OA\Property(property="ip", type="string", example="8.8.8.8")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tenant resolved response"
     *     )
     * )
     */
    public function currentTenant(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'lat' => 'nullable|numeric|between:-90,90|required_with:lng',
            'lng' => 'nullable|numeric|between:-180,180|required_with:lat',
            'ip' => 'nullable|ip',
        ]);

        if (! $this->validate($validator)) {
            $this->status = 'false';
            $this->data = new \stdClass();
            $this->response();
        }

        try {
            $geo = $this->resolveGeo($request);

            if (empty($geo['country_code']) && empty($geo['country_name'])) {
                $this->status = 'false';
                $this->message = 'Could not detect country from coordinates or IP address.';
                $this->data = new \stdClass();
                $this->response();
            }

            $tenant = $this->resolveTenant($geo['country_code'] ?? null, $geo['country_name'] ?? null);

            if (! $tenant) {
                $tenant = $this->getDefaultTenant();
                if (! $tenant) {
                    $this->status = 'false';
                    $this->message = 'No tenant found for the detected location and no default tenant is configured.';
                    $this->data = new \stdClass();
                    $this->response();
                }

                $this->status = 'true';
                $this->message = 'No location-specific tenant found. Returning default tenant.';
                $this->data = [
                    'tenant' => $this->formatTenant($tenant),
                    'resolved_by' => 'default_fallback',
                    'geo' => $geo,
                ];
                $this->response();
            }

            $this->status = 'true';
            $this->message = 'Tenant resolved successfully.';
            $this->data = [
                'tenant' => $this->formatTenant($tenant),
                'resolved_by' => $geo['resolved_by'] ?? 'ip',
                'geo' => $geo,
            ];
        } catch (\Throwable $exception) {
            $this->status = 'false';
            $this->message = 'Something went wrong while resolving tenant.';
            $this->data = new \stdClass();
        }

        $this->response();
    }

    private function resolveGeo(Request $request): array
    {
        $lat = $request->input('lat');
        $lng = $request->input('lng');

        if ($lat !== null && $lng !== null) {
            $country = $this->resolveCountryFromCoordinates((float) $lat, (float) $lng);
            if (! empty($country['country_code']) || ! empty($country['country_name'])) {
                return array_merge($country, ['resolved_by' => 'lat_lng']);
            }
        }

        $ip = $request->input('ip') ?: $request->ip();
        if (! $ip || $this->isLocalIp($ip)) {
            return [
                'country_code' => null,
                'country_name' => null,
                'ip' => $ip,
                'resolved_by' => 'ip',
            ];
        }

        $country = $this->resolveCountryFromIp($ip);

        return array_merge($country, [
            'ip' => $ip,
            'resolved_by' => 'ip',
        ]);
    }

    private function resolveCountryFromCoordinates(float $lat, float $lng): array
    {
        try {
            $timeout = (int) config('tenant_geo.timeout_seconds', 5);
            $response = Http::timeout($timeout)
                ->withHeaders(['User-Agent' => config('app.name', 'Hidaya') . '/tenant-resolver'])
                ->acceptJson()
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'lat' => $lat,
                    'lon' => $lng,
                    'format' => 'jsonv2',
                    'zoom' => 3,
                    'addressdetails' => 1,
                ]);

            if (! $response->successful()) {
                return ['country_code' => null, 'country_name' => null];
            }

            $payload = $response->json();

            return [
                'country_code' => strtoupper(data_get($payload, 'address.country_code', '')) ?: null,
                'country_name' => data_get($payload, 'address.country') ?: null,
                'lat' => $lat,
                'lng' => $lng,
            ];
        } catch (\Throwable $exception) {
            return ['country_code' => null, 'country_name' => null];
        }
    }

    private function resolveCountryFromIp(string $ip): array
    {
        try {
            $timeout = (int) config('tenant_geo.timeout_seconds', 5);
            $template = config('tenant_geo.ip_lookup_url', 'https://ipapi.co/%s/json/');
            $url = sprintf($template, urlencode($ip));

            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get($url);

            if (! $response->successful()) {
                return ['country_code' => null, 'country_name' => null];
            }

            $payload = $response->json();

            return [
                'country_code' => strtoupper(data_get($payload, 'country_code', '')) ?: null,
                'country_name' => data_get($payload, 'country_name') ?: data_get($payload, 'country') ?: null,
            ];
        } catch (\Throwable $exception) {
            return ['country_code' => null, 'country_name' => null];
        }
    }

    private function resolveTenant(?string $countryCode, ?string $countryName): ?Tenant
    {
        $countryCode = $countryCode ? strtoupper(trim($countryCode)) : null;
        $countryName = $countryName ? trim($countryName) : null;

        $countryToTenant = config('tenant_geo.country_to_tenant', []);
        if ($countryCode && isset($countryToTenant[$countryCode])) {
            $mapped = Tenant::query()->where('status', 1)->whereRaw('LOWER(short_code) = ?', [strtolower($countryToTenant[$countryCode])])->first();
            if ($mapped) {
                return $mapped;
            }
        }

        if ($countryCode) {
            $byCode = Tenant::query()->where('status', 1)->whereRaw('LOWER(short_code) = ?', [strtolower($countryCode)])->first();
            if ($byCode) {
                return $byCode;
            }
        }

        if ($countryName) {
            $slug = Str::slug($countryName);

            $byName = Tenant::query()
                ->where('status', 1)
                ->where(function ($query) use ($countryName, $slug) {
                    $query->whereRaw('LOWER(name) = ?', [strtolower($countryName)])
                        ->orWhereRaw('LOWER(short_code) = ?', [strtolower($countryName)])
                        ->orWhereRaw('LOWER(short_code) = ?', [str_replace('-', '', strtolower($slug))]);
                })
                ->first();

            if ($byName) {
                return $byName;
            }
        }

        return null;
    }

    private function getDefaultTenant(): ?Tenant
    {
        $fallbackShortCode = config('tenant_geo.default_tenant_short_code');
        if ($fallbackShortCode) {
            $tenant = Tenant::query()->where('status', 1)->whereRaw('LOWER(short_code) = ?', [strtolower($fallbackShortCode)])->first();
            if ($tenant) {
                return $tenant;
            }
        }

        return Tenant::query()->where('status', 1)->first();
    }

    private function formatTenant(Tenant $tenant): array
    {
        return [
            'id' => $tenant->id,
            'name' => $tenant->name,
            'phone_code' => $tenant->phone_code,
            'short_code' => $tenant->short_code,
            'url' => $tenant->url,
            'logo' => $tenant->logo,
            'flag' => $tenant->flag_url,
            'free_trial' => $tenant->free_trial,
            'redirection' => $tenant->redirection,
        ];
    }

    private function isLocalIp(string $ip): bool
    {
        return in_array($ip, ['127.0.0.1', '::1'], true);
    }
}

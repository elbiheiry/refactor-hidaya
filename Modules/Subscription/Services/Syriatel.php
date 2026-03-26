<?php

namespace Modules\Subscription\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class Syriatel
{
    public function serviceAction(Request $request): array
    {
        $response = Http::timeout((int) config('syriatel.timeout_seconds', 15))
            ->get(config('syriatel.service_url'), [
                'gsm' => $request->input('gsm'),
                'action' => $request->input('action'),
                'service' => $request->input('service', config('syriatel.service_name')),
                'res' => $request->input('res', config('syriatel.default_res', '1')),
            ]);

        return $this->normalizeResponse($response->body());
    }

    public function sendMt(Request $request): array
    {
        $response = Http::timeout((int) config('syriatel.timeout_seconds', 15))
            ->get(config('syriatel.mt_url'), [
                'orig' => $request->input('orig', config('syriatel.mt_orig')),
                'dest' => $request->input('dest'),
                'msg' => $request->input('msg'),
                'type' => $request->input('type', 1),
                'res' => $request->input('res', 'C'),
            ]);

        return $this->normalizeResponse($response->body());
    }

    public function sendNews(Request $request): array
    {
        $response = Http::timeout((int) config('syriatel.timeout_seconds', 15))
            ->get(config('syriatel.news_url'), [
                'agency' => $request->input('agency', config('syriatel.news_agency')),
                'cat' => $request->input('cat', config('syriatel.news_category')),
                'msg' => $request->input('msg'),
                'lang' => $request->input('lang', 'A'),
                'res' => $request->input('res', 'C'),
            ]);

        return $this->normalizeResponse($response->body());
    }

    public function chargeCustomer(Request $request): array
    {
        $response = Http::timeout((int) config('syriatel.timeout_seconds', 15))
            ->get(config('syriatel.charge_url'), [
                'transactionId' => $request->input('transactionId'),
                'username' => $request->input('username', config('syriatel.charge_username')),
                'password' => $request->input('password', config('syriatel.charge_password')),
                'msisdn' => $request->input('msisdn'),
                'voucherID' => $request->input('voucherID'),
            ]);

        return $this->normalizeResponse($response->body());
    }

    private function normalizeResponse(string $body): array
    {
        $decoded = json_decode($body, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        return [
            'raw_response' => trim($body),
        ];
    }
}

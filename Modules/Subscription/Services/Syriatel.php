<?php

namespace Modules\Subscription\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Modules\Subscription\Entities\SyriatelCharge;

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

        return $this->normalizeResponse($response->body(), static fn(string $result): bool => $result === 'Done');
    }

    public function sendMt(Request $request): array
    {
        $response = Http::timeout((int) config('syriatel.timeout_seconds', 15))
            ->get(config('syriatel.mt_url'), [
                'orig' => $request->input('orig', config('syriatel.mt_orig')),
                'dest' => $request->input('dest'),
                'msg' => $request->input('msg'),
                'type' => $request->input('type', 0),
                'res' => $request->input('res', 'C'),
            ]);

        return $this->normalizeResponse($response->body(), static fn(string $result): bool => !in_array($result, ['0', '-1', '-2', '-3', '-4', '-5', '-9'], true));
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

        return $this->normalizeResponse($response->body(), static fn(string $result): bool => $result === '1');
    }

    public function chargeCustomer(Request $request): array
    {
        $transactionId = $request->input('transactionId');
        $existingCharge = SyriatelCharge::where('transaction_id', $transactionId)->first();

        if ($existingCharge) {
            return $existingCharge->response;
        }

        $response = Http::timeout((int) config('syriatel.timeout_seconds', 15))
            ->get(config('syriatel.charge_url'), [
                'transactionId' => $transactionId,
                'username' => $request->input('username', config('syriatel.charge_username')),
                'password' => $request->input('password', config('syriatel.charge_password')),
                'msisdn' => $request->input('msisdn'),
                'voucherID' => $request->input('voucherID'),
            ]);

        $normalizedResponse = $this->normalizeResponse($response->body(), static fn(string $result): bool => $result === '0');

        SyriatelCharge::create([
            'transaction_id' => $transactionId,
            'response' => $normalizedResponse,
        ]);

        return $normalizedResponse;
    }

    private function normalizeResponse(string $body, callable $isSuccessful): array
    {
        $decoded = json_decode($body, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $decoded['successful'] = true;

            return $decoded;
        }

        $result = trim($body);

        return [
            'raw_response' => $result,
            'successful' => $isSuccessful($result),
        ];
    }
}

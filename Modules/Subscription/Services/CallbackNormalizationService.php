<?php

namespace Modules\Subscription\Services;

use Illuminate\Http\Request;
use Modules\Subscription\Entities\PaymentCallback;

class CallbackNormalizationService
{
    private $callbackUserResolver;

    public function __construct(CallbackUserResolver $callbackUserResolver)
    {
        $this->callbackUserResolver = $callbackUserResolver;
    }

    public function store(string $operator, Request $request): PaymentCallback
    {
        $normalized = $this->normalize($operator, $request);
        $userId = $this->callbackUserResolver->resolveUserId($normalized['msisdn'] ?? null);

        return PaymentCallback::create([
            'user_id' => $userId,
            'operator' => $operator,
            'operator_transaction_id' => $normalized['operator_transaction_id'],
            'merchant_reference' => $normalized['merchant_reference'],
            'status' => $normalized['status'],
            'amount' => $normalized['amount'],
            'currency' => $normalized['currency'],
            'msisdn' => $normalized['msisdn'],
            'signature' => $normalized['signature'],
            'raw_payload' => $request->all(),
        ]);
    }

    private function normalize(string $operator, Request $request): array
    {
        switch ($operator) {
            case 'ksa':
                return $this->normalizeMobiMind($request);
            case 'dcb_t3':
                return $this->normalizeDcbT3($request);
            case 'syria':
                return $this->normalizeSyriatel($request);
            case 'vodacom':
                return $this->normalizeVodacom($request);
            default:
                return [
                    'operator_transaction_id' => null,
                    'merchant_reference' => null,
                    'status' => null,
                    'amount' => null,
                    'currency' => null,
                    'msisdn' => null,
                    'signature' => null,
                ];
        }
    }

    private function normalizeMobiMind(Request $request): array
    {
        return [
            'operator_transaction_id' => $request->input('RequestID') ?: $request->input('ClickID'),
            'merchant_reference' => $request->input('RequestID') ?: $request->input('ChannelID'),
            'status' => $request->input('STATUS'),
            'amount' => $this->toDecimal($request->input('Price')),
            'currency' => $request->input('currency') ?: 'SAR',
            'msisdn' => $this->digitsOnly($request->input('MSISDN')),
            'signature' => $request->input('Hash') ?: $request->input('signature'),
        ];
    }

    private function normalizeDcbT3(Request $request): array
    {
        return [
            'operator_transaction_id' => $request->input('apiGatewayTransactionId') ?: $request->input('sourceTransactionId'),
            'merchant_reference' => $request->input('sourceTransactionId') ?: $request->input('traceId') ?: $request->input('echoData'),
            'status' => $request->input('status') ?: $request->input('responseCode'),
            'amount' => $this->toDecimal($request->input('amount') ?: data_get($request->all(), 'data.amount')),
            'currency' => $request->input('currency') ?: data_get($request->all(), 'data.currency'),
            'msisdn' => $this->digitsOnly($request->input('msisdn') ?: data_get($request->all(), 'data.msisdn')),
            'signature' => $request->input('signature'),
        ];
    }

    private function normalizeSyriatel(Request $request): array
    {
        $nestedData = $request->input('data');

        if (is_string($nestedData)) {
            $decoded = json_decode($nestedData, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $nestedData = $decoded;
            }
        }

        $nestedData = is_array($nestedData) ? $nestedData : [];

        return [
            'operator_transaction_id' => $nestedData['payment_id'] ?? $request->input('transactionId'),
            'merchant_reference' => $nestedData['transaction_id'] ?? $request->input('transactionId'),
            'status' => $request->input('status') ?: ($nestedData['status'] ?? $request->input('res')),
            'amount' => $this->toDecimal($nestedData['amount'] ?? $request->input('amount')),
            'currency' => $nestedData['currency'] ?? $request->input('currency'),
            'msisdn' => $this->digitsOnly($request->input('msisdn') ?: $request->input('gsm') ?: ($nestedData['msisdn'] ?? null)),
            'signature' => $request->input('signature'),
        ];
    }

    private function normalizeVodacom(Request $request): array
    {
        return [
            'operator_transaction_id' => data_get($request->all(), 'data.transactionId'),
            'merchant_reference' => data_get($request->all(), 'data.traceId') ?: data_get($request->all(), 'data.echoData'),
            'status' => data_get($request->all(), 'data.responseCode') ?: ($request->boolean('succeeded') ? 'SUCCESS' : 'FAILED'),
            'amount' => $this->toDecimal(data_get($request->all(), 'data.amount')),
            'currency' => data_get($request->all(), 'data.currency'),
            'msisdn' => $this->digitsOnly(data_get($request->all(), 'data.msisdn')),
            'signature' => $request->input('signature'),
        ];
    }

    private function digitsOnly($value): ?string
    {
        if (is_null($value)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits === '' ? null : $digits;
    }

    private function toDecimal($value): ?float
    {
        if (is_null($value) || $value === '') {
            return null;
        }

        return (float) $value;
    }
}

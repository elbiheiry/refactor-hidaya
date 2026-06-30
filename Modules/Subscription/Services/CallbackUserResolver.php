<?php

namespace Modules\Subscription\Services;

use Illuminate\Support\Str;
use Modules\User\Entities\User;

class CallbackUserResolver
{
    public function resolveUserId(?string $msisdn): ?int
    {
        if (empty($msisdn)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $msisdn);
        if (empty($digits)) {
            return null;
        }

        $last9 = Str::substr($digits, -9);
        $last8 = Str::substr($digits, -8);

        $user = User::query()
            ->where('phone_number', $digits)
            ->orWhere('phone_number', $last9)
            ->orWhere('phone_number', $last8)
            ->first();

        return $user?->id;
    }
}

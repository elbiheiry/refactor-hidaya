<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Laravel\Passport\Passport;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        // 'App\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        ResetPassword::createUrlUsing(function ($user, string $token) {
            $parameters = [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ];

            if (!empty($user->phone_number)) {
                $parameters['pn'] = encrypt($user->phone_number);
            }

            return url(route('password.reset', $parameters, false));
        });

        Passport::ignoreMigrations();
        Passport::tokensExpireIn(\Carbon\Carbon::now()->addHours(24));
        Passport::refreshTokensExpireIn(\Carbon\Carbon::now()->addDays(30));
    }
}

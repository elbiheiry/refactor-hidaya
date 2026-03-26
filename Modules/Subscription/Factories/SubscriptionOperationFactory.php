<?php

namespace Modules\Subscription\Factories;

use InvalidArgumentException;
use Modules\Subscription\Services\DcbT3;
use Modules\Subscription\Services\DigiMatrix;
use Modules\Subscription\Services\MobiMind as MobiMindService;
use Modules\Subscription\Services\Syriatel;

class SubscriptionOperationFactory
{
    private $mobiMindService;
    private $digiMatrixService;
    private $dcbT3Service;
    private $syriatelService;

    public function __construct(MobiMindService $mobiMindService, DigiMatrix $digiMatrixService, DcbT3 $dcbT3Service, Syriatel $syriatelService)
    {
        $this->mobiMindService = $mobiMindService;
        $this->digiMatrixService = $digiMatrixService;
        $this->dcbT3Service = $dcbT3Service;
        $this->syriatelService = $syriatelService;
    }

    public function make(string $operation, ?string $tenantShortCode = null): array
    {
        $resolvedTenant = $tenantShortCode ?: $this->resolveTenantShortCode();
        $factoryMap = $this->tenantOperationMap();

        if (!isset($factoryMap[$resolvedTenant])) {
            throw new InvalidArgumentException('Unsupported tenant for subscription factory: ' . $resolvedTenant);
        }

        $operations = $factoryMap[$resolvedTenant];

        if (!isset($operations[$operation])) {
            throw new InvalidArgumentException('Unsupported operation [' . $operation . '] for tenant [' . $resolvedTenant . ']');
        }

        $selected = $operations[$operation];

        return [
            'handler' => [$selected['service'], $selected['handler']],
            'successMessage' => $selected['successMessage'],
            'tenant' => $resolvedTenant,
        ];
    }

    private function resolveTenantShortCode(): string
    {
        $tenant = request()->attributes->get('tenant');
        if (!empty($tenant) && !empty($tenant->short_code)) {
            return strtolower($tenant->short_code);
        }

        $headerTenantShortCode = request()->header('X-Tenant-Short-Code');
        if (!empty($headerTenantShortCode)) {
            return strtolower($headerTenantShortCode);
        }

        return strtolower(config('tenant_geo.default_tenant_short_code', 'ksa'));
    }

    private function tenantOperationMap(): array
    {
        return [
            'ksa' => [
                'antiFraud' => [
                    'service' => $this->mobiMindService,
                    'handler' => 'AntiFraud',
                    'successMessage' => 'Script loaded successfully',
                ],
                'pinRequest' => [
                    'service' => $this->mobiMindService,
                    'handler' => 'pinRequest',
                    'successMessage' => 'Request sent successfully',
                ],
                'pinApprove' => [
                    'service' => $this->mobiMindService,
                    'handler' => 'pinApprove',
                    'successMessage' => 'Request sent successfully',
                ],
                'syncUser' => [
                    'service' => $this->mobiMindService,
                    'handler' => 'SyncUser',
                    'successMessage' => 'Request sent successfully',
                ],
                'callBack' => [
                    'service' => $this->mobiMindService,
                    'handler' => 'callback',
                    'successMessage' => 'request was pushed successfully',
                ],
                'unsubscribe' => [
                    'service' => $this->mobiMindService,
                    'handler' => 'unsubscribeUrl',
                    'successMessage' => 'Request sent successfully',
                ],
                'sendSMS' => [
                    'service' => $this->mobiMindService,
                    'handler' => 'sendSMS',
                    'successMessage' => 'Request sent successfully',
                ],
            ],
            'libya' => [
                'authLogin' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'authLogin',
                    'successMessage' => 'Logged in successfully',
                ],
                'protectedScript' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'protectedScript',
                    'successMessage' => 'script retrieved successfully',
                ],
                'login' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'login',
                    'successMessage' => 'OTP sent to your mobile successfully',
                ],
                'loginConfirm' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'loginConfirm',
                    'successMessage' => 'Data confirmed successfully',
                ],
                'subscriberDetails' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'subscriberDetails',
                    'successMessage' => 'Data retrieved successfully',
                ],
                'unsubscribe' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'unsubscribe',
                    'successMessage' => 'An OTP sent to your mobile successfully',
                ],
                'unsubscribeConfirm' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'unsubscribeConfirm',
                    'successMessage' => 'Data confirmed successfully',
                ],
                'upgrade' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'upgrade',
                    'successMessage' => 'An OTP sent to your mobile successfully',
                ],
                'upgradeConfirm' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'upgradeConfirm',
                    'successMessage' => 'Data confirmed successfully',
                ],
                'sendSMS' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'sendSMS',
                    'successMessage' => 'SMS sent successfully',
                ],
                'subscriptionActivation' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'subscriptionActivation',
                    'successMessage' => 'Subscription activated successfully',
                ],
                'subscriptionActivationConfirm' => [
                    'service' => $this->digiMatrixService,
                    'handler' => 'subscriptionActivationConfirm',
                    'successMessage' => 'Subscription activated successfully',
                ],
            ],
            'dcb_t3' => [
                'generateAccessToken' => [
                    'service' => $this->dcbT3Service,
                    'handler' => 'generateAccessToken',
                    'successMessage' => 'Access token generated successfully',
                ],
                'getServiceEligibility' => [
                    'service' => $this->dcbT3Service,
                    'handler' => 'getServiceEligibility',
                    'successMessage' => 'Service eligibility retrieved successfully',
                ],
                'productOfferingQualification' => [
                    'service' => $this->dcbT3Service,
                    'handler' => 'productOfferingQualification',
                    'successMessage' => 'Product offering qualification generated successfully',
                ],
                'productOfferingQualificationOffline' => [
                    'service' => $this->dcbT3Service,
                    'handler' => 'productOfferingQualificationOffline',
                    'successMessage' => 'Offline product offering qualification generated successfully',
                ],
            ],
            'syria' => [
                'serviceAction' => [
                    'service' => $this->syriatelService,
                    'handler' => 'serviceAction',
                    'successMessage' => 'Service action executed successfully',
                ],
                'sendMt' => [
                    'service' => $this->syriatelService,
                    'handler' => 'sendMt',
                    'successMessage' => 'MT request sent successfully',
                ],
                'sendNews' => [
                    'service' => $this->syriatelService,
                    'handler' => 'sendNews',
                    'successMessage' => 'News SMS sent successfully',
                ],
                'chargeCustomer' => [
                    'service' => $this->syriatelService,
                    'handler' => 'chargeCustomer',
                    'successMessage' => 'Charging request sent successfully',
                ],
            ],
        ];
    }
}

<?php

use Illuminate\Support\Facades\Route;
use Modules\Subscription\Http\Controllers\Api\DcbT3Controller;
use Modules\Subscription\Http\Controllers\Api\DigiMatrixController;
use Modules\Subscription\Http\Controllers\Api\MobiMindController;
use Modules\Subscription\Http\Controllers\Api\PlanController;
use Modules\Subscription\Http\Controllers\Api\SyriatelController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['Apis', 'auth:api']], function () {

    // Subscription/Plan Management
    Route::post('plans-cancel', [PlanController::class, 'cancel']);
    Route::post('plans-initiate', [PlanController::class, 'initiate']);
    Route::post('plans-list', [PlanController::class, 'getPlanList']);
    Route::post('plans-purchase', [PlanController::class, 'purchasePlan']);
    Route::post('plans-history', [PlanController::class, 'planHistory']);
    Route::post('stop-paln', [PlanController::class, 'planStop']);
});

Route::group(['namespace' => 'Api', 'middleware' => ['Apis'], 'controller' => MobiMindController::class], function () {
    Route::post('anti-fraud', 'antiFraud');
    Route::post('pin-request', 'pinRequest');
    Route::post('pin-approve', 'pinApprove');
    Route::post('sync-user', 'syncUser');
    Route::get('callback', 'callBack');
    Route::post('unsubscribe-url', 'unsubscribe');
    Route::post('send-sms', 'sendSMS');
    Route::post('send-sms-test', 'sendSMSTest');
    Route::get('/get-ip', 'getIp');
});


/** Checkout routes */
Route::group(['namespace' => 'Api', 'middleware' => ['Apis'], 'prefix' => 'checkout', 'controller' => DigiMatrixController::class], function () {
    Route::post('/auth-login',  'authLogin')->name('checkout.authLogin');
    Route::post('/protectedScript', 'protectedScript')->name('checkout.protectedScript');
    Route::post('/login', 'login')->name('checkout.login');
    Route::post('/confirm-login', 'loginConfirm')->name('checkout.confrim-login');
    Route::get('/subscriber-details', 'subscriberDetails')->name('checkout.subscriberDetails');
    Route::post('/unsubscribe', 'unsubscribe')->name('checkout.unsubscribe');
    Route::post('/unsubscribe-confirm', 'unsubscribeConfirm')->name('checkout.unsubscribeConfirm');
    Route::get('/upgrade', 'upgrade')->name('checkout.upgrade');
    Route::get('/upgrade-confirm', 'upgradeConfirm')->name('checkout.upgradeConfirm');
    Route::post('/logout-user-on-unsubscribe', 'logoutUserOnUnsubscribe')->name('checkout.logoutUserOnUnsubscribe');
    Route::post('/send-sms-template', 'sendSMSTemplate')->name('checkout.send_sms_template');
    Route::post('/send-sms-template-to-all-users', 'sendSMSTemplateToAllUsers')->name('checkout.send_sms_template_to_all_users');
    Route::post('/subscription-activation', 'subscriptionActivation')->name('checkout.subscriptionActivation');
    Route::post('/subscription-activation-confirm', 'subscriptionActivationConfirm')->name('checkout.subscriptionActivationConfirm');
});

Route::group(['namespace' => 'Api', 'middleware' => ['Apis'], 'prefix' => 'checkout/dcb-t3', 'controller' => DcbT3Controller::class], function () {
    Route::get('/checkout-context', 'checkoutContext')->name('checkout.dcbt3.checkoutContext');
    Route::get('/checkout-status/{sourceTransactionId}', 'checkoutStatus')->name('checkout.dcbt3.checkoutStatus');
    Route::post('/generate-access-token', 'generateAccessToken')->name('checkout.dcbt3.generateAccessToken');
    Route::post('/service-eligibility', 'getServiceEligibility')->name('checkout.dcbt3.getServiceEligibility');
    Route::post('/product-offering-qualification', 'productOfferingQualification')->name('checkout.dcbt3.productOfferingQualification');
    Route::post('/product-offering-qualification-offline', 'productOfferingQualificationOffline')->name('checkout.dcbt3.productOfferingQualificationOffline');
    Route::post('/callback', 'callback')->name('checkout.dcbt3.callback');
});

Route::group(['namespace' => 'Api', 'middleware' => ['Apis'], 'prefix' => 'checkout/syriatel', 'controller' => SyriatelController::class], function () {
    Route::post('/service-action', 'serviceAction')->name('checkout.syriatel.serviceAction');
    Route::post('/send-mt', 'sendMt')->name('checkout.syriatel.sendMt');
    Route::post('/send-news', 'sendNews')->name('checkout.syriatel.sendNews');
    Route::post('/charge-customer', 'chargeCustomer')->name('checkout.syriatel.chargeCustomer');
    Route::get('/callback', 'callback')->name('checkout.syriatel.callback');
    Route::get('/sync', 'sync')->name('syriatel.sync');
    Route::get('/mo', 'receiveMo')->name('syriatel.mo');
});

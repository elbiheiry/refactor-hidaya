<?php

use Illuminate\Support\Facades\Route;
use Modules\User\Http\Controllers\Api\UserController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['Apis']], function () {

    // Authentication & Registration
    Route::post('userCheck', [UserController::class, 'userCheck']);
    Route::post('userSocial', [UserController::class, 'userSocial']);
    Route::post('signup', [UserController::class, 'signup']);
    Route::post('login', [UserController::class, 'login']);
    Route::post('guest_login', [UserController::class, 'guestLogin']);
    Route::post('skip_guest_login', [UserController::class, 'skipGuestLogin']);
    Route::post('forgot', [UserController::class, 'forgot']);
    Route::post('otp_verify', [UserController::class, 'otpVerify']);
    Route::post('reset_password', [UserController::class, 'resetPassword']);
    Route::post('resend_otp', [UserController::class, 'resendOtp']);

    // Location
    Route::post('country', [UserController::class, 'getCountry'])->name('country');
    Route::post('region', [UserController::class, 'getRegion'])->name('region');
    Route::post('city', [UserController::class, 'getCity'])->name('city');

    // Chat & User Interactions
    Route::post('user-online-offline', [UserController::class, 'userOnlineOffline']);
    Route::post('user_block', [UserController::class, 'userBlock']);
    Route::post('check_user_block', [UserController::class, 'checkUserBlock']);
    Route::post('user-report', [UserController::class, 'userReport']);
    Route::get('user-image', [UserController::class, 'getImage']);
    Route::get('send-message', [UserController::class, 'sendMessage']);
});

Route::group(['middleware' => ['Apis', 'auth:api']], function () {

    // User Profile
    Route::post('logout', [UserController::class, 'logout']);
    Route::any('get_profile', [UserController::class, 'getProfile']);
    Route::any('send-verification-link', [UserController::class, 'sendVerificationLink']);
    Route::post('change_password', [UserController::class, 'changePassword']);
    Route::post('update_profile', [UserController::class, 'updateProfile']);
    Route::post('remove_profile', [UserController::class, 'removeProfile']);
    Route::post('profile_seen_permissions', [UserController::class, 'profileSeenPermissions']);
    Route::post('update-lang', [UserController::class, 'defaultLangSet']);

    // Phone Number
    Route::post('check_phone_number', [UserController::class, 'checkPhoneNumber']);
    Route::post('update_phone_number', [UserController::class, 'updatePhoneNumber']);

    // User Home Data
    Route::post('home-data', [UserController::class, 'userHomeData']);
    Route::get('radio-channels', [UserController::class, 'radioChannels']);

    // Media & Chat
    Route::post('add-chat-media', [UserController::class, 'addChatMedia']);
    Route::post('/upload-audio', [UserController::class, 'uploadAudio']);

    // Contacts & Account
    Route::post('sync-contacts', [UserController::class, 'syncContacts']);
    Route::post('delete_account', [UserController::class, 'deleteAccount']);

    // Friends & Connections
    Route::post('add-friend', [UserController::class, 'addFriend']);
    Route::post('friend-request-accept-decline', [UserController::class, 'friendRequestAcceptDecline']);
    Route::post('user-block', [UserController::class, 'userBlock']);
    Route::post('blocked-users', [UserController::class, 'blockedUsers']);
    Route::post('my-friends', [UserController::class, 'myFriends']);
    Route::post('make-favorite', [UserController::class, 'makeFavorite']);

    // Station
    Route::post('set-station', [UserController::class, 'setStation']);
});

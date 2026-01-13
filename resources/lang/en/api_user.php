<?php

return [
    'signup' => [
        'success' => 'User has been registered successfully.',
    ],
    'guest_login' => [
        'error' => 'Your 30 days trial period expire please signup to enjoy services.',
        'success' => 'Guest login sucessfully.',
        "no_user" => 'User wasn\'t found'
    ],
    'get_profile' => [
        'success' => 'User profile get successfully.',
        'error' => 'User not found in record.',
        'update_success' => "Profile updated successfully.",
        'remove_success' => "Profile Picture remove successfully.",
        'notification_on' => "Notification on successfully.",
        'notification_off' => "Notification off successfully.",
        'profile_seen_on' => "Profile seen other user on successfully.",
        'profile_seen_off' => "Notification seen other user off successfully."
    ],
    'change_password' => [
        'error' => 'Current Password is incorrect, Please Re-enter the Passwords.',
        'success' => 'Password changed successfully.',
        'user_id_not_match' => 'User ID not exist.',
        'temp_not_match' => 'Temp Password is not match.',
        'previus_password' => "You cannot use a password that you've used previously. Please create a new one."
    ],
    'update_password' => [
        'success' => 'Password updated successfully.',
    ],
    'check_user' => [
        'user_type' => 'user type required',
        'user_exist' => 'User name already exist.',
        'email_exist' => 'Email already exist.',
        'phone_exist' => 'Phone number already exist.'
    ],
    'login' => [
        'error' => 'Login credentials are invalid.',
        'success' => 'User login sucessfully.'
    ],
    'logout' => [
        'success' => 'Logout sucessfully.'
    ],
    'updateProfile' => [
        'success' => 'Profile updated successfully.',
        'category_update' => 'Category updated successfully'
    ],
    'forgot' => [
        'success' => 'Reset password link has been sent to your registered email address.',
        'error' => 'Invalid email address.',
        'invalid_otp' => 'Invalid OTP.',
        'otp_success' => 'Code Verified Successfully.'
    ],
    'check_user_status' => [
        'inactive_block' => 'You are not authorized user.Please contact administrator.',
        'error' => 'User not exist.',
        'user_not_match' => 'You are not authorized user.Please contact administrator.',
    ],
    'get_lang_update' => [
        'success' => 'Language updated successfully.',
        'error' => 'Language not update.',
    ],
    'user_status_block' => 'Your account is Blocked by Administrator.',
    'user_status_inactive' => 'Your account is Deactivated by Administrator.',
    'user_status_pending' => 'Your account is pending for approval from Administrator.',
    'verify_link_send' => 'Verification link has been sent to your registered email address.',
    'account_delete' => 'Account deleted sucessfully',

];

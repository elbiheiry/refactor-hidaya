<?php

return [
    'signup' => [
        'success' => 'User has been registered successfully.',
    ],
    'complete_profile' => [
        'success' => 'Profile completed successfully.',
        'validation' => [
            'name_required' => 'The name field is required.',
            'email_required' => 'The email field is required when tenant id is 1.',
            'email_invalid' => 'The email must be a valid email address.',
            'email_unique' => 'The email address is already registered. Kindly try with another Email.',
        ],
    ],
    'guest_login' => [
        'error' => 'Your 30 days trial period expire please signup to enjoy services.',
        'success' => 'Guest login sucessfully.',
        "no_user" => 'User wasn\'t found'
    ],
    'forgot' => [
        'success' => 'Reset link has been sent successfully.',
        'reset_link_sent_email' => 'Reset link has been sent to your registered email address.',
        'reset_link_sent_sms' => 'Reset link has been sent to your registered phone number.',
        'reset_link_failed' => 'Unable to send reset link. Please try again.',
        'reset_link_message_sms' => 'Hidaya password reset link: :link',
        'error' => 'Invalid email address.',
        'invalid_otp' => 'Invalid OTP.',
        'otp_success' => 'Code Verified Successfully.',
        'validation' => [
            'email_required' => 'The email field is required.',
            'email_invalid' => 'The email must be a valid email address.',
            'phone_code_required' => 'The phone code field is required.',
            'phone_number_required' => 'The phone number field is required.',
            'user_not_found' => 'No registered user was found for the provided credentials.',
        ],
    ],
    'send_otp' => [
        'validation' => [
            'email_required' => 'The email field is required.',
            'email_invalid' => 'The email must be a valid email address.',
            'phone_code_required' => 'The phone code field is required.',
            'phone_number_required' => 'The phone number field is required.',
            'user_not_found' => 'No registered user was found for the provided credentials.',
        ],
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

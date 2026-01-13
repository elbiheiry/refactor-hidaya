@include('emails.email_header')

<div class="container">
    <div class="row">
        <div class="col-md-12">
            <h3>Dear {{isset($user_name)?$user_name:''}},</h3>

            <p>Thank you for creating an account with Hidaya. We're excited to have you on board! To ensure the security of your account and to activate all features, we need to verify your account.</p>

            <h4>Your account verification code is {{$otp_code}}.</h4>

            <p>If you did not sign up for an account with Hidaya, please ignore this email. Your account will remain inactive.</p>

            <p>Thank you for choosing Hidaya. We look forward to serving you!</p>
           
        </div>
    </div>
</div>
@include('emails.email_footer')

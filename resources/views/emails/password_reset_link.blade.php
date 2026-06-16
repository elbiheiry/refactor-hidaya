@include('emails.email_header')
<table align="center" cellpadding="0" cellspacing="0" class="inner-body" style="font-family:Avenir, Helvetica, sans-serif;background-color:#FFFFFF;margin:0 auto;padding:0;width:570px;" width="570">
    <tbody>
        <tr>
            <td class="content-cell" style="font-family:Avenir, Helvetica, sans-serif;padding:35px;">
                <h1 style="font-family:Avenir, Helvetica, sans-serif;color:#2F3133;font-size:19px;font-weight:bold;margin-top:0;text-align:left;">Hello {{ ucfirst($user->name ?? 'User') }},</h1>
                <p style="font-family:Avenir, Helvetica, sans-serif;color:#74787E;font-size:16px;line-height:1.5em;margin-top:0;text-align:left;">You requested to reset your password. Click the button below to continue.</p>
                <table align="center" cellpadding="0" cellspacing="0" class="action" style="font-family:Avenir, Helvetica, sans-serif;margin:30px auto;padding:0;text-align:center;width:100%;" width="100%">
                    <tbody>
                        <tr>
                            <td align="center" style="font-family:Avenir, Helvetica, sans-serif;">
                                <a href="{{ $resetUrl }}" target="_blank" style="display:inline-block;background:#7b0000;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:6px;font-size:15px;">Reset Password</a>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p style="font-family:Avenir, Helvetica, sans-serif;color:#74787E;font-size:14px;line-height:1.5em;margin-top:0;text-align:left;">If the button does not work, copy and paste this URL into your browser:</p>
                <p style="font-family:Avenir, Helvetica, sans-serif;color:#74787E;font-size:14px;line-height:1.5em;margin-top:0;text-align:left;word-break:break-all;">
                    <a href="{{ $resetUrl }}" target="_blank">{{ $resetUrl }}</a>
                </p>
                <p style="font-family:Avenir, Helvetica, sans-serif;color:#74787E;font-size:16px;line-height:1.5em;margin-top:20px;text-align:left;">Regards,<br>{{ env('APP_NAME') }}</p>
            </td>
        </tr>
    </tbody>
</table>
@include('emails.email_footer')

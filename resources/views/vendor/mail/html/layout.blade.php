@include('emails.email_header')
<table class="wrapper" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">
                <table class="content" width="100%" cellpadding="0" cellspacing="0">
                    <!-- {{ $header or '' }} -->

                    <!-- Email Body -->
                    <tr>
                        <td class="body" width="100%" cellpadding="0" cellspacing="0">
                            <table class="inner-body" align="center" width="570" cellpadding="0" cellspacing="0">
                                <!-- Body content -->
                                <tr>
                                    <td class="content-cell">
                                        {{ Illuminate\Mail\Markdown::parse($slot) }}

                                       
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- {{ $footer or '' }} -->
                </table>
            </td>
        </tr>
    </table>
@include('emails.email_footer')

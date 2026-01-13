
@extends('layouts.app')
@section('content')
@include('emails.email_header')
<table class="es-content" cellspacing="0" cellpadding="0" align="center">
<tbody>
<tr>
<td class="esd-stripe" align="center">
<table class="es-content-body" style="background-color: transparent;" width="700" cellspacing="0" cellpadding="0" align="center">
    <tbody>
        <tr>
            <td class="esd-structure" align="left" >
                <table width="100%" cellspacing="0" cellpadding="0">
                    <tbody>
                        <tr>
                            <td class="esd-container-frame" width="600" valign="top" align="center">
                                <table style="border-radius: 3px; border-collapse: separate; background-color: rgb(252, 252, 252); padding: 10px; padding-left: 25px; " width="100%" cellspacing="0" cellpadding="0" bgcolor="#fcfcfc">
                                    <tbody>
                                        <tr>
                                            <tr>
                                            <td class="esd-block-text es-m-txt-l es-p30t es-p20r es-p20l" align="left" style="padding-top: 30px;">
                                                <h2 style="color: #333333;font-size: 26px; font-style: normal; font-weight: normal;">Welcome!</h2>
                                            </td>
                                        </tr>
                                        </tr>
                                        <tr>
                                            <td class="esd-block-text es-p10t es-p20r es-p20l" bgcolor="#fcfcfc" align="left">
                                                <p style= "font-size: 14px; font-family: helvetica, 'helvetica neue', arial, verdana, sans-serif;line-height: 150%;">Hi {{ucfirst($preferred_name)}}, we’re glad you’re here! You can enjoy our services to join with us.</p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
        <tr>
        <td class="esd-structure es-p30t es-p20r es-p20l" style="    background-color:  rgb(252, 252, 252);" esd-custom-block-id="15791" bgcolor="#fcfcfc" align="left">
            <table width="100%" cellspacing="0" cellpadding="0">
                <tbody>
                    <tr>
                    <td class="esd-container-frame" width="560" valign="top" align="center">
                        <table style="border-color: rgb(239, 239, 239); padding: 45px; padding-top: 0px; border-style: solid; border-width: 1px; border-radius: 3px; border-collapse: separate; background-color: rgb(255, 255, 255);" width="100%" cellspacing="0" cellpadding="0" bgcolor="#ffffff">
                            <tbody>
                            <tr>
                                <td class="esd-block-text es-p20t es-p15b" align="center">
                                    <img src="{{$profile_pic}}" style="    width: 100px;border-radius: 65px;margin: 15px;">
                                </td>
                            </tr>
                            <tr>
                                <td class="esd-block-text es-p20t es-p15b" align="center">
                                    <h3 style="color: #333333;">Your account information:</h3>
                                </td>
                            </tr>
                            <tr>
                                <td class="esd-block-text" align="center">
                                    <p style="color: #64434a; font-size: 16px; line-height: 150%;">{{__('api_common.email_id')}} :{{$email}}</p>
                                    <p style="color: #64434a; font-size: 16px; line-height: 150%;">{{__('api_common.password')}} : {{$password}}</p>
                                </td>
                            </tr>
                            <tr>
<td class="esd-block-button es-p20t es-p20b es-p10r es-p10l" align="center"> <span class="es-button-border" style="background: rgb(248, 243, 239) none repeat scroll 0% 0%;"> <a href="{{url('login')}}" class="btn btn-primary" style="    background: #1572e8!important;
    border-color: #1572e8!important;
    padding: .65rem 1.4rem;
    font-size: 14px;
    border-radius: 22px;
    opacity: 1;
    color: #fff;
    text-decoration: none;" target="_blank" >Log In Now</a> </span> </td>
                            </tr>
                            </tbody>
                        </table>
                    </td>
                    </tr>
                </tbody>
            </table>
        </td>
        </tr>
    </tbody>
</table>
</td>
</tr>
</tbody>
</table>

<br />
@include('emails.email_footer')
@endsection

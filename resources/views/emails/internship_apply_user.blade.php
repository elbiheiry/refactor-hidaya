@include('emails.email_header')
<table align="center" cellpadding="0" cellspacing="0" class="inner-body" style="font-family:Avenir, Helvetica, sans-serif;background-color:#FFFFFF;margin:0 auto;padding:0;width:570px;" width="570"> 
                                    <tbody> 
                                        <tr> 
                                            <td class="content-cell" style="font-family:Avenir, Helvetica, sans-serif;padding:35px;">  
                                                <h1 style="font-family:Avenir, Helvetica, sans-serif;color:#2F3133;font-size:19px;font-weight:bold;margin-top:0;text-align:left;">{{__('api_common.dear')}} {!! ucfirst($user->username)!!},</h1>       
                                                <table align="center" cellpadding="0" cellspacing="0" class="action" style="font-family:Avenir, Helvetica, sans-serif;margin:30px auto;padding:0;text-align:center;width:100%;" width="100%">   
                                                    <tbody>
                                                        <tr>  
                                                            <td align="center" style="font-family:Avenir, Helvetica, sans-serif;">
                                                            <table border="0" cellpadding="0" cellspacing="0" style="font-family:Avenir, Helvetica, sans-serif;" width="100%">     
                                                                <tbody>
                                                                    <tr>                                                                            
                                                                        <td align="left" style="font-family:Avenir, Helvetica, sans-serif;">                                                                                
                                                                            <table border="0" cellpadding="0" cellspacing="0" style="font-family:Avenir, Helvetica, sans-serif;">                                            
                                                                                <tbody>                                                                                     
                                                                                    <tr>    
                                                                                        <td style="font-family:Avenir, Helvetica, sans-serif;">
                                                                                            <p style="font-family:Avenir, Helvetica, sans-serif;color:#74787E;font-size:16px;margin-top:0;text-align:left;"> Thank you for applying to the <b>{{$internship->title}}</b> position at <b>{{$employee->name}}</b>. </p>
                                                                                            <p style="font-family:Avenir, Helvetica, sans-serif;color:#74787E;font-size:16px;margin-top:0;text-align:left;"> Your application details have been forwarded to <b>{{$employee->name}}</b> for review. Kindly note if you are among the qualified candidates, you will re-ceive feedback via <b>{!! ucfirst($user->email)!!}</b>. </p>
                                                                                            <p style="font-family:Avenir, Helvetica, sans-serif;color:#74787E;font-size:16px;margin-top:0;text-align:left;"> Thank you, again, for taking the time to apply to this role at <b>{{$employee->name}}</b> and wish you the best in your future endeavors. </p>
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
                                            <p style="font-family:Avenir, Helvetica, sans-serif;color:#74787E;font-size:16px;line-height:1.5em;margin-top:0;text-align:left;">Regards,  <br> <b>{{env('APP_NAME', 'Campus360')}}</b><br /> </p>                                            
                                        </td>                                         
                                    </tr>                                     
                                </tbody>
@include('emails.email_footer')
</body>
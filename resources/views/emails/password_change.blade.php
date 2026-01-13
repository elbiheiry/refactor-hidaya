@include('emails.email_header')
<table align="center" cellpadding="0" cellspacing="0" class="inner-body" style="font-family:Avenir, Helvetica, sans-serif;background-color:#FFFFFF;margin:0 auto;padding:0;width:570px;" width="570"> 
                                    <tbody> 
                                        <tr> 
                                            <td class="content-cell" style="font-family:Avenir, Helvetica, sans-serif;padding:35px;">  
                                                <h1 style="font-family:Avenir, Helvetica, sans-serif;color:#2F3133;font-size:19px;font-weight:bold;margin-top:0;text-align:left;">{{__('api_common.dear')}} {{ucfirst($user_name)}},</h1> 
                                                <p style="font-family:Avenir, Helvetica, sans-serif;color:#74787E;font-size:16px;line-height:1.5em;margin-top:0;text-align:left;">You have successfully changed your password .</p>      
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
                                                                                        <td style="font-family:Avenir, Helvetica, sans-serif;"><p style="font-family:Avenir, Helvetica, sans-serif;color:#74787E;font-size:16px;margin-top:0;text-align:left;">
                                                                                                 If you did not change password, immediately connect to administrator.  </p>  </td>                                                 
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
                                                <p style="font-family:Avenir, Helvetica, sans-serif;color:#74787E;font-size:16px;line-height:1.5em;margin-top:0;text-align:left;">Regards,  <br> {{env('APP_NAME', 'Campus360')}}                                                  
                                            <br /> </p>                                            
                                        </td>                                         
                                    </tr>                                     
                                </tbody>
@include('emails.email_footer')
</body>
@extends('admin.layouts.layout')
@section('content')
<div class="content">
    <div class="page-inner">
        <h4 class="page-title">{{ ucwords(Auth::guard('admin')->user()->name) }}</h4>
        <div class="page-header">
            <ul class="breadcrumbs">
                <li class="nav-home">
                    <a href="{!! url('admin/dashboard') !!}">
                        <i class="flaticon-home"></i>
                    </a>
                </li>
                <li class="separator">
                    <i class="flaticon-right-arrow"></i>
                </li>
                <li class="nav-item">
                    <a href="#">{{ trans('admin_lang.admin_profile_info') }}</a>
                </li>
            </ul>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12 col-md-8">
                                <div class="box box-info">
                                    {!! Form::model($user,  ['route'=>[routeFormUser('updateProfile'),encrypt($user->id) ], 'method'=>'post','files'=>true,'class'=>'upload_submit']) !!}
                                    <div class="bg box box-default">
                                        <div class="form-group pull-right">
                                            <a href="javascript:void(0);" onclick="changePassword()" class="btn btn-primary btn-sm" >{{ trans("admin_lang.change_password") }}</a>                                           
                                        </div>
                                        <div class="clearfix"></div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <label for="name" class="label-custom required">{{ trans("admin_lang.name") }} </label>
                                                <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">                                                   
                                                    {{Form::text('name',null,['class'=>'form-control','placeholder'=>trans("admin_lang.name")])}}
                                                @if ($errors->has('name')) <span class="help-block">{{ $errors->first('name') }}</span>@endif
                                                </div>
                                                <label for="phone" class="control-label label-custom required">{{ trans("admin_lang.phone_number") }}</label>
                                                <div class="form-group @if ($errors->has('phone_number')) has-error @endif">
                                                    {{ Form::tel('phone_number',null,['class'=>'form-control','id'=>'phone','placeholder'=>trans("admin_lang.phone_number")])}}
                                                    {{ Form::hidden('phone_code',isset(Auth::guard('admin')->user()->phone_code)?Auth::guard('admin')->user()->phone_code:'91',['class'=>'form-control','id'=>'co-code','placeholder'=>"Phone Number"])}}
                                                    {{ Form::hidden('iso2',null,['class'=>'form-control','id'=>'iso2','placeholder'=>"Phone Number"])}}
                                                    @if ($errors->has('phone_number'))<span class="error">{{ $errors->first('phone_number') }}</span>@endif 
                                                </div>
                                                <label for="cuisines" class="control-label label-custom required">{{ trans("admin_lang.upload_profile") }}</label>
                                                <div id="releaseCover" class="">  
                                                    <div class="file-loading">
                                                        <input id="file-1" type="file" name="profile_picture" class="file" data-overwrite-initial="true">

                                                    </div> 
                                                </div>
                                            </div>
                                        </div>
                                    </div><!-- /.box-body -->
                                    <div id="release-col-cover" class="">
                                        <div class="col-sm-9">
                                            <div id="releaseCover" class="">                                                  

                                            </div>
                                        </div>
                                    </div>
                                    <br><br>

                                    <div class="modal" id="myModal">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <!-- Modal Header -->
                                                <div class="modal-header">
                                                    <div class="row">
                                                        <div class="col-md-8"> <h4 class="modal-title">Upload the Profile</h4></div>
                                                        <div class="col-md-4"> <button type="button" class="close pull-right" data-dismiss="modal">&times;</button></div>
                                                    </div> 
                                                </div>

                                                <div class="modal-body">
                                                    <h5>  Your profile must be:
                                                        <small>
                                                            Format: jpeg, jpg, png, gif</small></b></h5>

                                                    <div class="form-group imgs_video text-center album_profile_src">
                                                        <div class="vimgupload ">
                                                            <span class="btn btn-primary btn-file ">
                                                                <i class="fas fa-cloud-download-alt" style="font-size: 75px;"></i>
                                                                <div>Drag &amp; Drop Your File(s) <br> or select file to upload.
                                                                </div>
                                                                <input type="file" name="profile_image_old" id="album_profile" class="album_profile">
                                                                
                                                                <span id="btn-file-error_profile"></span>
                                                            </span>

                                                        </div>
                                                    </div>         
                                                </div>
                                                <!-- Modal footer -->
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-primary" data-dismiss="modal">Add Profile</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-action">
                                        <button type="button" class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                                        <a href="{{ routeUser('dashboard') }}"><button type="button" class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button></a>
                                    </div>
                                    {{ Form::close() }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="emailModal" role="dialog">
    <div class="modal-dialog">

        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">{{ trans("admin_lang.change_email") }}</h4>
            </div>
            <div class="modal-body">

                <form method="post" action="{{ userUrl('update_email') }}" class="" id="emailchange">
                    {{ csrf_field() }}

                    <div class="form-group{{ $errors->has('email') ? ' has-error' : '' }}">
                        <label for="email" class=" control-label required">{{ trans("admin_lang.new_email") }}</label>

                        <input id="email" type="email"  name="email" class="form-control input-border-bottom" value="{{ Auth::guard('admin')->user()->email }}"  placeholder="{{ trans("admin_lang.email") }}" maxlength="100" required>
                    </div>

                    <div class="form-group{{ $errors->has('password') ? ' has-error' : ''}}">
                        <label for="Password" class=" control-label required">{{ trans("admin_lang.password") }}
                        </label>
                        <input id="password1" type="password"  name="password" class="form-control input-border-bottom" value=""  placeholder="{{ trans("admin_lang.password") }}" maxlength="100" required>
                    </div>

            </div>
            <div class="modal-footer">
                <i class="fa fa-spin fa-refresh" id="loading" style="display:none;"></i>    
                <button type="button" id="submit" class="btn btn-primary btn-sm">{{ trans("admin_lang.change_email") }}</button>
                <button type="button" class="btn btn-denger btn-sm" data-dismiss="modal">{{ trans("admin_lang.cancel") }}</button>
                </form>
            </div>
        </div>

    </div>
</div>

<!-- Model to change password -->

<div class="modal fade" id="passwordModal" role="dialog">
    <div class="modal-dialog">

        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" id="close_btn" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">{{ trans("admin_lang.change_password") }}</h4>
            </div>
            <form method="post"  action="{{ userUrl('change_password') }}" id="passwordChange">
                {{ csrf_field() }}
                <div class="modal-body">
                    <label for="current_password" class=" control-label label-custom required">{{ trans("admin_lang.current_password") }}</label>
                    <div class="form-group">                       
                        <input id="current_password" type="password"  name="current_password" class="form-control" placeholder="{{ trans("admin_lang.current_password") }}" required>
                    </div>

                    <label for="Password" class=" control-label label-custom required">{{ trans("admin_lang.new_password") }} 
                        <span class="glyphicon glyphicon-info-sign" title="The password must be at least 6 characters."></span>
                    </label>
                    <div class="form-group">                        
                        <input id="password" type="password"  name="password" class="form-control" placeholder="{{ trans("admin_lang.new_password") }}" required>
                    </div>

                    <label for="password_confirmation" class="control-label label-custom required">{{ trans("admin_lang.confirm_password") }}</label>
                    <div class="form-group">
                        <input id="password_confirmation" type="password" class="form-control" placeholder="{{ trans("admin_lang.confirm_password") }}" name="password_confirmation" required>

                    </div>

                </div>
                <div class="modal-footer">         
                    <button type="button" id="pwdsubmit" class="btn btn-primary btn-sm">{{ trans("admin_lang.change_password") }}</button>
                    <button type="button" class="btn btn-denger btn-sm" data-dismiss="modal">{{ trans("admin_lang.cancel") }}</button>

                </div>
            </form>
        </div>

    </div>
</div>
@endsection
@section('styles')
<style>
    .file-actions .file-footer-buttons, .file-thumbnail-footer .file-upload-indicator { display: none}
    .btn.btn-file { padding: .65rem 1.4rem;background: #31ce36 !important; border-color: #31ce36 !important;font-size: 14px;color: #fff !important; }
    .close.fileinput-remove, .file-thumbnail-footer{ display: none}
</style>
<link href="{{ asset('assets/css/fileinput.css') }}" media="all" rel="stylesheet" type="text/css"/>

@endsection
@section('script')
<script src="{{ asset('assets/js/intlTelInput.js') }}"></script>
<script src="{{ asset('assets/js/fileinput.js') }}" type="text/javascript"></script>
<script type="text/javascript">
   var url1 = '<?php echo $user->profile_picture ?>';
   $("#file-1").fileinput({
        initialPreview: [url1],
        initialPreviewAsData: true,
        initialPreviewConfig: [
            {caption: "<?php echo $user->name ?>", downloadUrl: url1, size: 930321, width: "120px", key: 1},
        ],
        allowedFileExtensions: ['jpg','jpeg', 'png', 'gif'],
        overwriteInitial: true,
        maxFileSize: 2000,
        maxFilesNum: 1,
        showRemove: false,
        showUpload: false,
        browseClass: "btn btn-success",
        browseLabel: "Browse",
        slugCallback: function (filename) {
            return filename.replace('(', '_').replace(']', '_');
        }
    });
   $(document).ready(function(){
     $('.form_submit').click(function(){
            validateion({
                    name: "required",
                    phone_number: "required",
                    });
            if ($('.upload_submit').valid()) {
                $(".loding_img").show();
                $('.upload_submit').submit();
            }
        });
       
        //datepicker
        $(".dob").datepicker({
            dateFormat: 'dd-mm-yy',
            maxDate: '-10 y',
            minDate: '01-01-1901',
            changeMonth: true, 
            changeYear: true, 
            setDate: new Date(),
        });
        /*phone number*/
        $("#phone").intlTelInput({
            separateDialCode: true,
            nationalMode: true,
            formatOnDisplay: false,
            utilsScript: "{{ asset('assets/js/utils.js') }}"
            });         
            var phonenum = $("#phone").val();
            var ccode    = $("#co-code").val();
            var val = ccode+''+phonenum;
            if(phonenum==""){
                val = '91';
            }
            $("#phone").intlTelInput("setNumber", '+'+val);
            $("#phone").on("countrychange", function(e, countryData) {
               document.getElementById("co-code").value = '+'+countryData.dialCode;
            $("#iso2").val(countryData.ivalso2);
        });
      
      /*email*/
      $(document).on('click', '#submit', function () {
        $(".loding_img").show();
        $('#emailchange').ajaxSubmit({
            beforeSubmit: function () {
                $('#emailchange').find('.help-block').remove();
                $('#emailchange').closest('.form-group').removeClass('has-error');
            },
            success: function (res) {
                $(".loding_img").hide();
                if (res.status == false) {
                    messages = res.message;
                    jQuery.each(messages, function (index, item) {
                        if(index=='password'){
                            index = 'password1';
                        }
                        console.log(index);
                        if (jQuery.isArray(item)) {
                            jQuery.each(item, function (key, val) {
                                $('#emailchange').find('#' + index).parent().append('<span class="help-block">' + val + '<strong></span>')
                            })
                        } else {
                            $('#emailchange').find('#' + index).parent().append('<span class="help-block">' + item + '<strong></span>')
                        }

                        $('#emailchange').find('#' + index).closest('.form-group').addClass('has-error');
                    });
                }
                if (res.status == true)
                {
                    $('#loading').show();
                    window.location.href = "<?php echo userUrl('profile') ?>";
                }
            },
            error: function (data) {
                return false;
            }
        });
        });
        /*password change*/
        $(document).on('click', '#pwdsubmit', function () {
        $(".loding_img").show();
        $('#passwordChange').ajaxSubmit({
       
            beforeSubmit: function () {
                $('.form-group').removeClass('has-error');
                $('#passwordChange').find('.help-block').remove();
                $('#passwordChange').closest('.form-group').removeClass('has-error');
            },
            success: function (res) {
                $('.form-group').removeClass('has-error');
                $(".loding_img").hide();
                if (res.status == false) {
                    messages = res.message;
                    jQuery.each(messages, function (index, item) {
                        if (jQuery.isArray(item)) {
                            jQuery.each(item, function (key, val) {

                                $('#passwordChange').find('#' + index).parent().append('<span class="help-block">' + val + '<strong></span>')
                            })
                        } else {
                            $('#passwordChange').find('#' + index).parent().append('<span class="help-block">' + item + '<strong></span>')
                        }

                        $('#passwordChange').find('#' + index).closest('.form-group').addClass('has-error');
                    });
                }

                if (res.status == true) {
                    window.location.href = "<?php echo userUrl('profile') ?>";
                }
            },
            error: function (data) {
                return false;
            }
        });
    });    
    
            
    $('#album_profile').change(function(){
          var fi = document.getElementById('album_profile');         
        FileDetails_single(fi,'btn-file-error_profile','IMAGE','album_profile_src')
    });
    
    $('#album_background').change(function(){
          var fi = document.getElementById('album_background');         
        FileDetails_single(fi,'btn-file-error_background','IMAGE','album_background_src')
    }); 
    });
   
    /*function*/
    function changeEmail() {
        $('#emailModal').modal('show');
    }

    function changePassword() {
        $('#passwordModal').modal('show');

        $("#close_btn").click(function() {
            $("#passwordModal input").val("");
        });
    }
   
    
    @if(Auth::guard('admin')->user()->is_default_password==1)
        $('#passwordModal').modal('show');
    @endif
</script>
@endsection
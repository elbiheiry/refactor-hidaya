<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="card">
    <div class="card-body">
        <div class="tab-content mt-2 mb-3" id="pills-tabContent">
            <div class="first-panel">
                <div class="row col-md-6">
                    <input type="hidden" name="type" value="{{ $typePath }}">
                    <div class="col-md-12">
                        <div class="form-group">
                            @if (isset($sdata))
                                {!! Form::hidden('tenant_id', $sdata->tenant_id) !!}
                            @else
                                <label class="control-label label-custom required">{{ trans('admin_lang.tenant') }}*</label>
                                {!! Form::select('tenant_id', $tenants ?? [], app('tenant')->id ?? null, [
                                    'class' => 'form-control tenant-selector',
                                    'placeholder' => trans('admin_lang.select_the') . ' ' . trans('admin_lang.tenant'),
                                    'required' => 'required',
                                ]) !!}
                            @endif
                        </div>
                    </div>
                    <div class="col-md-12">
                        <label for="name" class="control-label label-custom required">
                            {!! trans('admin_lang.name') !!}*</label>
                        <div class="form-group @if ($errors->has('name')) has-error @endif">
                            {!! Form::text('name', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.enter_the_name')]) !!}
                            @if ($errors->has('name'))
                                <span class="error">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-12">
                        <label for="email"
                            class="control-label label-custom required">{{ trans('admin_lang.email') }}*</label>
                        <div class="form-group  @if ($errors->has('email')) has-error @endif">
                            {{ Form::text('email', null, ['class' => 'form-control', 'id' => 'school_email', 'placeholder' => trans('admin_lang.enter_the_email')]) }}
                            @if ($errors->has('email'))
                                <span class="error">{{ $errors->first('email') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-12">
                        <label for="phone_number"
                            class="control-label label-custom required">{{ trans('admin_lang.phone_number') }}*</label><br>
                        <div class="form-group @if ($errors->has('phone_number')) has-error @endif">
                            {{ Form::tel('phone_number', null, ['class' => 'form-control', 'id' => 'phone', 'placeholder' => trans('admin_lang.enter_the_phone_number')]) }}
                            {{ Form::hidden('phone_code', isset($sdata->phone_code) ? $sdata->phone_code : '91', ['id' => 'co-code']) }}
                            {{ Form::hidden('iso2', null, ['id' => 'iso2']) }}
                            @if ($errors->has('phone_number'))
                                <span class="error">{{ $errors->first('phone_number') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-12">
                        <label for="profile_picture"
                            class="control-label label-custom required">{{ trans('admin_lang.profile_picture') }}</label>
                        <div id="releaseCover" class="">
                            <div class="file-loading">
                                <input id="file-1" type="file" name="profile_picture" class="file"
                                    data-overwrite-initial="true">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-action">
                <button type="button"
                    class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                <a href="{{ routeUser($pagePath . '.index', ['type' => $typePath]) }}"><button type="button"
                        class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
            </div>
        </div>
    </div>
</div>
<?php $title = isset($sdata->title) ? $sdata->title : ''; ?>
<script>
    url1 = [];
    if ("<?php echo basename($sdata->profile_picture) != 'avatar.jpg'; ?>") {
        url1.push('<?php echo $sdata->profile_picture; ?>');
    }
</script>

@section('styles')
    <style>
        .file-actions .file-footer-buttons,
        .file-thumbnail-footer .file-upload-indicator {
            display: none
        }

        .btn.btn-file {
            padding: .65rem 1.4rem;
            background: #31ce36 !important;
            border-color: #31ce36 !important;
            font-size: 14px;
            color: #fff !important;
        }

        .close.fileinput-remove,
        .file-thumbnail-footer {
            display: none
        }
    </style>
    <link href="{{ asset('assets/css/fileinput.css') }}" media="all" rel="stylesheet" type="text/css" />
@endsection
@section('script')
    <script src="{{ asset('assets/js/intlTelInput.js') }}"></script>
    <script src="{{ asset('assets/js/fileinput.js') }}" type="text/javascript"></script>
    <script>
        $("#file-1").fileinput({
            initialPreview: url1,
            initialPreviewAsData: true,
            initialPreviewConfig: [{
                caption: "<?php echo $title; ?>",
                downloadUrl: url1,
                size: 930321,
                width: "120px",
                key: 1
            }, ],
            allowedFileExtensions: ['jpg', 'jpeg', 'png', 'gif'],
            overwriteInitial: true,
            maxFileSize: 2000,
            maxFilesNum: 1,
            showRemove: false,
            showUpload: false,
            browseClass: "btn btn-success",
            browseLabel: "Browse",
            slugCallback: function(filename) {
                return filename.replace('(', '_').replace(']', '_');
            }
        });

        $(document).ready(function() {
            $(".dob").datepicker({
                dateFormat: 'dd-mm-yy',
                maxDate: '-10 y',
                minDate: '01-01-1901',
                changeMonth: true,
                changeYear: true,
                setDate: new Date(),
            });
            /*phonenumber*/
            $("#phone").intlTelInput({
                separateDialCode: true,
                nationalMode: true,
                formatOnDisplay: false,
                utilsScript: "{{ asset('assets/js/utils.js') }}"
            });
            var phonenum = $("#phone").val();
            var ccode = $("#co-code").val();
            var val = ccode + '' + phonenum;
            if (phonenum == "") {
                val = '91';
            }

            $("#phone").intlTelInput("setNumber", '+' + val);
            $("#phone").on("countrychange", function(e, countryData) {
                document.getElementById("co-code").value = '+' + countryData.dialCode;
                $("#iso2").val(countryData.ivalso2);
            });

            $('#album_profile').change(function() {
                var fi = document.getElementById('album_profile');
                FileDetails_single(fi, 'btn-file-error_profile', 'IMAGE', 'album_profile_src')
            });
            $('.form_submit').click(function() {
                validateion({
                    first_name: "required",
                    last_name: "required",
                    email: {
                        email: true
                    },
                    mobile_number: "required",
                    street_address: "required",
                    city: "required",
                    state: "required",
                    role_id: "required",
                    zip_code: {
                        required: true,
                        number: true,
                        digits: true,
                        maxlength: 8,
                        min: 1
                    }
                });
                if ($('.upload_submit').valid()) {
                    $(".loding_img").show();
                    $('.upload_submit').submit();
                }
            });
        });
    </script>
@endsection

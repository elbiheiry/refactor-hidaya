<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group @if ($errors->has('tenant_id') || $errors->has('tenant_ids')) has-error @endif">
                            <label class="control-label label-custom required">{{ trans('admin_lang.tenant') }}*</label>
                            @if (isset($sdata))
                                {!! Form::select('tenant_id', $tenants ?? [], $sdata->tenant_id, [
                                    'class' => 'form-control tenant-selector',
                                    'placeholder' => trans('admin_lang.select_the') . ' ' . trans('admin_lang.tenant'),
                                    'required' => 'required',
                                ]) !!}
                            @else
                                {!! Form::select('tenant_ids[]', $tenants ?? [], old('tenant_ids', app('tenant')->id ? [app('tenant')->id] : null), [
                                    'class' => 'form-control tenant-selector',
                                    'multiple' => 'multiple',
                                    'required' => 'required',
                                ]) !!}
                                <small class="text-muted">Select one or more tenants.</small>
                            @endif
                        </div>
                    </div>
                </div>
                @php
                    $chunks = array_chunk($locales, 2);
                @endphp
                @foreach ($chunks as $langs)
                    <div class="row">
                        @foreach ($langs as $locale)
                            <div class="col-md-6">
                                <label for="{{ $locale }}_title"
                                    class="control-label label-custom required">{!! trans('admin_lang.' . $locale . '_title') !!}*</label>
                                <div class="form-group @if ($errors->has($locale . '.title')) has-error @endif">
                                    {!! Form::text($locale . '[title]', isset($sdata) ? $sdata->translate($locale)?->title : null, [
                                        'class' => 'form-control',
                                        'placeholder' => trans('admin_lang.' . $locale . '_title'),
                                    ]) !!}
                                    @if ($errors->has($locale . '.title'))
                                        <span class="error">{{ $errors->first($locale . '.title') }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
                <div class="row">
                    <div class="col-md-6">
                        <label for="start_time"
                            class="control-label label-custom required">{!! trans('admin_lang.start_time') !!}*</label>
                        <div class="form-group @if ($errors->has('start_time')) has-error @endif">
                            {!! Form::text('start_time', null, [
                                'class' => 'form-control',
                                'id' => 'start_time',
                                'placeholder' => trans('admin_lang.start_time'),
                            ]) !!}
                            @if ($errors->has('start_time'))
                                <span class="error">{{ $errors->first('start_time') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="end_time"
                            class="control-label label-custom required">{!! trans('admin_lang.end_time') !!}*</label>
                        <div class="form-group @if ($errors->has('end_time')) has-error @endif">
                            {!! Form::text('end_time', null, [
                                'class' => 'form-control',
                                'id' => 'end_time',
                                'placeholder' => trans('admin_lang.end_time'),
                            ]) !!}
                            @if ($errors->has('end_time'))
                                <span class="error">{{ $errors->first('end_time') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-action">
                <button type="submit"
                    class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                <a href="{{ routeUser($pagePath . '.index') }}"><button type="button"
                        class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
            </div>
        </div>
    </div>
</div>
<?php $title = isset($sdata->title) ? $sdata->title : ''; ?>
@section('script')
    <script src="{{ asset('assets/js/fileinput.js') }}" type="text/javascript"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $('#start_time').timepicker({
                'timeFormat': 'H:i'
            });
            $('#end_time').timepicker({
                'timeFormat': 'H:i'
            });
            $('.form_submit').click(function() {
                validateion({
                    title: 'required',
                });
                if ($('.upload_submit').valid()) {
                    $(".loding_img").show();
                    $('.upload_submit').submit();
                }
            });
        });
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
            allowedFileExtensions: ['jpeg', 'jpg', 'png', 'gif'],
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
    </script>
@endsection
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

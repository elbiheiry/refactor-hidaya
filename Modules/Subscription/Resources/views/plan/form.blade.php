<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body">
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
                    <div class="col-md-4">
                        <label for="amount" class="control-label label-custom required">GCC
                            {!! trans('admin_lang.amount') !!}</label>
                        <div class="form-group @if ($errors->has('amount')) has-error @endif">
                            {!! Form::text('gcc_amount', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.amount')]) !!}
                            @if ($errors->has('amount'))
                                <span class="error">{{ $errors->first('gcc_amount') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="amount" class="control-label label-custom required">Egypt
                            {!! trans('admin_lang.amount') !!}</label>
                        <div class="form-group @if ($errors->has('amount')) has-error @endif">
                            {!! Form::text('egypt_amount', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.amount')]) !!}
                            @if ($errors->has('amount'))
                                <span class="error">{{ $errors->first('gcc_amount') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="amount" class="control-label label-custom required">Other
                            {!! trans('admin_lang.amount') !!}</label>
                        <div class="form-group @if ($errors->has('amount')) has-error @endif">
                            {!! Form::text('other_amount', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.amount')]) !!}
                            @if ($errors->has('amount'))
                                <span class="error">{{ $errors->first('gcc_amount') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="validity"
                            class="control-label label-custom required">{!! trans('admin_lang.validity') !!}</label>
                        <div class="form-group @if ($errors->has('validity')) has-error @endif">
                            {!! Form::text('validity', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.validity')]) !!}
                            @if ($errors->has('validity'))
                                <span class="error">{{ $errors->first('validity') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="discount"
                            class="control-label label-custom required">{!! trans('admin_lang.discount') !!}</label>
                        <div class="form-group @if ($errors->has('discount')) has-error @endif">
                            {!! Form::text('discount', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.discount')]) !!}
                            @if ($errors->has('discount'))
                                <span class="error">{{ $errors->first('discount') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                @foreach ($locales as $locale)
                    <label for="{{ $locale }}_description"
                        class="control-label label-custom required">{!! trans('admin_lang.' . $locale . '_description') !!}*</label>
                    <div class="form-group @if ($errors->has($locale . '.description')) has-error @endif">
                        {!! Form::textarea($locale . '[description]', isset($sdata) ? $sdata->translate($locale)?->description : null, [
                            'class' => 'form-control',
                            'placeholder' => trans('admin_lang.' . $locale . '_description'),
                        ]) !!}
                        @if ($errors->has($locale . '.description'))
                            <span class="error">{{ $errors->first($locale . '.description') }}</span>
                        @endif
                    </div>
                @endforeach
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
    <script type="text/javascript" src="{{ asset('assets/ckeditor/ckeditor.js') }}"></script>

    <script src="{{ asset('assets/js/fileinput.js') }}" type="text/javascript"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $('.form_submit').click(function() {
                validateion({
                    title: 'required',
                });
                if ($('.upload_submit').valid()) {
                    $(".loding_img").show();
                    $('.upload_submit').submit();
                }
            });
            @foreach ($locales as $locale)
                CKEDITOR.replace('{{ $locale }}_description', {
                    toolbar: [{
                            name: 'basicstyles',
                            items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript',
                                '-'
                            ]
                        },
                        {
                            name: 'paragraph',
                            groups: ['list', 'indent', 'blocks', 'align', 'bidi'],
                            items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-',
                                'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight',
                                'JustifyBlock', '-', 'BidiLtr', 'BidiRtl'
                            ]
                        },
                        {
                            name: 'links',
                            items: ['Link', 'Unlink', 'Anchor']
                        },
                        {
                            name: 'styles',
                            items: ['Styles', 'Format', 'Font', 'FontSize']
                        },
                    ]
                });
            @endforeach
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

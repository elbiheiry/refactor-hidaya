<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="card">
    <div class="card-body">
        @php
            $chunks = array_chunk($locales, 2);
        @endphp
        @foreach ($chunks as $langs)
            <div class="row">
                @foreach ($langs as $lang)
                    <div class="col-md-6">
                        <label for="{{ $lang }}_title"
                            class="control-label label-custom required">{!! trans('admin_lang.' . $lang . '_title') !!}*</label>
                        <div class="form-group @if ($errors->has($lang . '.title')) has-error @endif">
                            {!! Form::text($lang . '[title]', isset($sdata) ? $sdata->translate($lang)?->title : null, [
                                'class' => 'form-control',
                                'placeholder' => trans('admin_lang.' . $lang . '_title'),
                            ]) !!}
                            @if ($errors->has($lang . '.title'))
                                <span class="error">{{ $errors->first($lang . '.title') }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
        <div class="row">
            <div class="col-md-12 col-lg-12">
                @foreach ($locales as $locale)
                    <div class="form-group loaction_class @if ($errors->has($locale . '.content')) has-error @endif">
                        <label for="{{ $locale }}_content"
                            class="control-label required">{!! trans('admin_lang.' . $locale . '_description') !!}*</label>

                        {!! Form::textarea($locale . '[content]', isset($sdata) ? $sdata->translate($locale)?->content : null, [
                            'class' => 'form-control',
                            'id' => $locale . '_content',
                            'placeholder' => trans('admin_lang.' . $locale . '_description'),
                        ]) !!}
                        @if ($errors->has($locale . '.content'))
                            <span class="error">{{ $errors->first($locale . '.content') }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="card-action">
        <button type="submit" class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
        <a href="{{ routeUser($pagePath . '.index') }}"><button type="button"
                class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
    </div>
</div>

@section('script')
    <script type="text/javascript" src="{{ asset('assets/ckeditor/ckeditor.js') }}"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $('.form_submit').click(function() {
                {{-- validateion({
                    en_title: {
                        required: true,
                        maxlength: 250,
                    },
                    ar_title: {
                        required: true,
                        maxlength: 250,
                    },
                    fr_title: {
                        required: true,
                        maxlength: 250,
                    },
                    ur_title: {
                        required: true,
                        maxlength: 250,
                    },
                    hi_title: {
                        required: true,
                        maxlength: 250,
                    },
                    id_title: {
                        required: true,
                        maxlength: 250,
                    },
                    ms_title: {
                        required: true,
                        maxlength: 250,
                    },
                    tr_title: {
                        required: true,
                        maxlength: 250,
                    },
                    en_content: {
                        required: true,
                    },
                    ar_content: {
                        required: true,
                    },
                }); --}}
                if ($('.upload_submit').valid()) {
                    $(".loding_img").show();
                    $('.upload_submit').submit();
                }
            });
            CKEDITOR.replace('en_content', {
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
            CKEDITOR.replace('ar_content', {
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
            CKEDITOR.replace('fr_content', {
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
            CKEDITOR.replace('ur_content', {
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
            CKEDITOR.replace('hi_content', {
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
            CKEDITOR.replace('id_content', {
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
            CKEDITOR.replace('ms_content', {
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
            CKEDITOR.replace('tr_content', {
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
        });
    </script>
    <style>
        .upload_submit label.error {
            width: auto;
            display: inline;
            font-weight: 500;
        }
    </style>
@endsection

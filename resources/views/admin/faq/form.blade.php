<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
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
                        <div class="form-group @if ($errors->has($locale . '_title')) has-error @endif">
                            {!! Form::text($locale . '_title', null, [
                                'class' => 'form-control',
                                'placeholder' => trans('admin_lang.' . $locale . '_title'),
                            ]) !!}
                            @if ($errors->has($locale . '_title'))
                                <span class="error">{{ $errors->first($locale . '_title') }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
        <div class="row">
            <div class="col-md-12 col-lg-12">
                @foreach ($locales as $locale)
                    <label for="{{ $locale }}_description"
                        class="control-label required">{{ trans('admin_lang.' . $locale . '_description') }}</label>
                    <div class="form-group @if ($errors->has($locale . '_description')) has-error @endif">
                        {{ Form::textarea($locale . '_description', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.' . $locale . '_title')]) }}
                        @if ($errors->has($locale . '_description'))
                            <span class="error">{{ $errors->first($locale . '_description') }}</span>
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
            $('.form_submit').click(function() {
                {{-- $(".upload_submit").validate({
                    highlight: function(element) {
                        $(element).closest('.form-group').addClass('has-error');
                    },
                    unhighlight: function(element) {
                        $(element).closest('.form-group').removeClass('has-error');
                    },
                    rules: {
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
                        }
                    },
                    messages: {
                        en_title: {
                            required: "please enter title",
                            maxlength: "You can not enter more than 250 characters.",
                        },
                        ar_title: {
                            required: "please enter title",
                            maxlength: "You can not enter more than 250 characters.",
                        },
                        fr_title: {
                            required: "please enter title",
                            maxlength: "You can not enter more than 250 characters.",
                        },
                        ur_title: {
                            required: "please enter title",
                            maxlength: "You can not enter more than 250 characters.",
                        },
                        hi_title: {
                            required: "please enter title",
                            maxlength: "You can not enter more than 250 characters.",
                        },
                        id_title: {
                            required: "please enter title",
                            maxlength: "You can not enter more than 250 characters.",
                        },
                        ms_title: {
                            required: "please enter title",
                            maxlength: "You can not enter more than 250 characters.",
                        },
                        tr_title: {
                            required: "please enter title",
                            maxlength: "You can not enter more than 250 characters.",
                        },
                    }
                }); --}}
                if ($('.upload_submit').valid()) {
                    $('.upload_submit').submit();
                }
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

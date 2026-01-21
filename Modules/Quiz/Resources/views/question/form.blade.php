<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <label for="quiz_id" class="control-label label-custom required">{!! trans('admin_lang.quiz') !!}*</label>
                        <div class="form-group @if ($errors->has('quiz_id')) has-error @endif">
                            {!! Form::select('quiz_id', $quezzes, null, [
                                'class' => 'form-control select2',
                                'placeholder' => trans('admin_lang.select_quiz'),
                            ]) !!}
                            @if ($errors->has('quiz_id'))
                                <span class="error">{{ $errors->first('quiz_id') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="type"
                            class="control-label label-custom required">{!! trans('admin_lang.type') !!}*</label>
                        <div class="form-group @if ($errors->has('type')) has-error @endif">
                            {!! Form::select('type', $que_types, null, [
                                'class' => 'form-control que_type',
                                'placeholder' => trans('admin_lang.select_type'),
                            ]) !!}
                            @if ($errors->has('type'))
                                <span class="error">{{ $errors->first('type') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="row  que_enter_block">
                    @foreach ($locales as $locale)
                        <div class="col-md-6">
                            <label for="{{ $locale }}_question"
                                class="control-label label-custom required">{!! trans('admin_lang.' . $locale . '_question') !!}*</label>
                            <div class="form-group @if ($errors->has($locale . '_question')) has-error @endif">
                                {!! Form::text($locale . '_question', null, [
                                    'class' => 'form-control',
                                    'placeholder' => trans('admin_lang.' . $locale . '_question'),
                                ]) !!}
                                @if ($errors->has($locale . '_question'))
                                    <span class="error">{{ $errors->first($locale . '_question') }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="row question_block que_audio_block" style="display: none;">
                    <div class="col-md-6">
                        <label for="file"
                            class="control-label label-custom required">{{ trans('admin_lang.file') }}* <small>
                                ({!! trans('admin_lang.dua_audio_note') !!})</small></label>
                        <div class="row">
                            <div class="col-md-12">
                                <div id="releaseCover1" class="">
                                    <div class="file-loading">
                                        <input id="file-2" type="file" name="file" class="file"
                                            data-overwrite-initial="true">
                                    </div>
                                    @if ($errors->has('file'))
                                        <span class="error">{{ $errors->first('file') }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-12">
                                @if (isset($sdata))
                                    @php $fileExt = \File::extension($sdata->file); @endphp
                                    <audio style="margin-top: 20px;" controls>
                                        <source src="{!! $sdata->file !!}" type="audio/{{ $fileExt }}">
                                        Your browser does not support the audio element.
                                    </audio>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @foreach ($locales as $locale)
                    <div class="row">
                        <div class="col-md-3">
                            <label for="{{ $locale }}_option1"
                                class="control-label label-custom required">{!! trans('admin_lang.' . $locale . '_option1') !!}*</label>
                            <div class="form-group @if ($errors->has($locale . '_option1')) has-error @endif">
                                {!! Form::text($locale . '_option1', null, [
                                    'class' => 'form-control',
                                    'placeholder' => trans('admin_lang.' . $locale . '_option1'),
                                ]) !!}
                                @if ($errors->has($locale . '_option1'))
                                    <span class="error">{{ $errors->first($locale . '_option1') }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="{{ $locale }}_option2"
                                class="control-label label-custom required">{!! trans('admin_lang.' . $locale . '_option2') !!}*</label>
                            <div class="form-group @if ($errors->has($locale . '_option2')) has-error @endif">
                                {!! Form::text($locale . '_option2', null, [
                                    'class' => 'form-control',
                                    'placeholder' => trans('admin_lang.' . $locale . '_option2'),
                                ]) !!}
                                @if ($errors->has($locale . '_option2'))
                                    <span class="error">{{ $errors->first($locale . '_option2') }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="{{ $locale }}_option3"
                                class="control-label label-custom required">{!! trans('admin_lang.' . $locale . '_option3') !!}*</label>
                            <div class="form-group @if ($errors->has($locale . '_option3')) has-error @endif">
                                {!! Form::text($locale . '_option3', null, [
                                    'class' => 'form-control',
                                    'placeholder' => trans('admin_lang.' . $locale . '_option3'),
                                ]) !!}
                                @if ($errors->has($locale . '_option3'))
                                    <span class="error">{{ $errors->first($locale . '_option3') }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="{{ $locale }}_option4"
                                class="control-label label-custom required">{!! trans('admin_lang.' . $locale . '_option4') !!}*</label>
                            <div class="form-group @if ($errors->has($locale . '_option4')) has-error @endif">
                                {!! Form::text($locale . '_option4', null, [
                                    'class' => 'form-control',
                                    'placeholder' => trans('admin_lang.' . $locale . '_option4'),
                                ]) !!}
                                @if ($errors->has($locale . '_option4'))
                                    <span class="error">{{ $errors->first($locale . '_option4') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach

                <label for="answer" class="control-label label-custom required">{!! trans('admin_lang.answer') !!}*<small>
                        ({!! trans('admin_lang.answer_note') !!})</small></label>
                <div class="form-group @if ($errors->has('answer')) has-error @endif">
                    {!! Form::number('answer', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.answer')]) !!}
                    @if ($errors->has('answer'))
                        <span class="error">{{ $errors->first('answer') }}</span>
                    @endif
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
    <script type="text/javascript" src="{{ asset('assets/ckeditor/ckeditor.js') }}"></script>
    <script src="{{ asset('assets/js/fileinput.js') }}" type="text/javascript"></script>
    <script type="text/javascript">
        file_url = [];
        @if (isset($sdata))
            if ("<?php echo basename($sdata->file) != 'avatar.jpg'; ?>") {
                file_url.push('<?php echo $sdata->file ?? ''; ?>');
            }
        @endif
        manageQuestionBlock();

        function manageQuestionBlock() {
            console.log(123);
            $('.question_block').hide();
            console.log($('.que_type option:selected').val());
            if ($('.que_type option:selected').val() == "AUDIO") {
                $('.que_audio_block').show();
            } else {
                //$('.que_enter_block').show();
            }
        }
        $(document).ready(function() {
            $('.que_type').on('change', function() {
                manageQuestionBlock();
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
            initialPreview: file_url,
            initialPreviewAsData: true,
            initialPreviewConfig: [{
                caption: "<?php echo $title; ?>",
                downloadUrl: file_url,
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

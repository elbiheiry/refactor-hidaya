<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <label for="chapter_id"
                            class="control-label label-custom required">{!! trans('admin_lang.chapter') !!}*</label>
                        <div class="form-group @if ($errors->has('chapter_id')) has-error @endif">
                            {!! Form::select('chapter_id', $chapters, null, [
                                'class' => 'form-control select2 chapter_id',
                                'placeholder' => trans('admin_lang.select_chapter'),
                            ]) !!}
                            @if ($errors->has('chapter_id'))
                                <span class="error">{{ $errors->first('chapter_id') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="reciter_id"
                            class="control-label label-custom required">{!! trans('admin_lang.reciter') !!}*</label>
                        <div class="form-group @if ($errors->has('reciter_id')) has-error @endif">
                            {!! Form::select('reciter_id', $reciters, null, [
                                'class' => 'form-control select2',
                                'placeholder' => trans('admin_lang.select_reciter'),
                            ]) !!}
                            @if ($errors->has('reciter_id'))
                                <span class="error">{{ $errors->first('reciter_id') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="row">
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
                                    @if ($sdata->type == 'audio')
                                        <audio style="margin-top: 20px;" controls>
                                            <source src="{!! $sdata->file !!}" type="audio/{{ $fileExt }}">
                                            Your browser does not support the audio element.
                                        </audio>
                                    @elseif($sdata->type == 'video')
                                        <video width="320" height="240" controls>
                                            <source src="{!! $sdata->file !!}" type="video/{{ $fileExt }}">
                                            <source src="{!! $sdata->file !!}" type="video/{{ $fileExt }}">
                                            Your browser does not support the video tag.
                                        </video>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @foreach ($locales as $locale)
                    <div class="row">
                        <div class="col-md-6">
                            <label for="{{ $locale }}_lyrics"
                                class="control-label label-custom required">{{ trans('admin_lang.' . $locale . '_lyrics') }}*
                                <small>
                                    ({!! trans('admin_lang.quran_lrc_note') !!})
                                </small></label>
                            <div class="form-group ">
                                <input id="{{ $locale }}_lyrics" type="file"
                                    name="{{ $locale }}_lyrics" class="form-control">
                                @if ($errors->has($locale . '_lyrics'))
                                    <span class="error">{{ $errors->first($locale . '_lyrics') }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            @if (isset($sdata->{$locale . '_lyrics'}) && $sdata->{$locale . '_lyrics'} != '')
                                <a style="margin-top: 19%;" href="{!! $sdata->{$locale . '_lyrics'} !!}" download=""><i
                                        class="fas fa-file"></i></a>
                            @endif
                        </div>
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

@section('script')
    <script>
        file_url = [];
        @if (isset($sdata))
            if ("<?php echo basename($sdata->file) != 'avatar.jpg'; ?>") {
                file_url.push('<?php echo $sdata->file ?? ''; ?>');
            }
        @endif
    </script>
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
        });
        $("#file-1").fileinput({
            initialPreview: url1,
            initialPreviewAsData: true,
            initialPreviewConfig: [{
                caption: "",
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
        $("#file-2").fileinput({
            initialPreview: file_url,
            initialPreviewAsData: true,
            initialPreviewConfig: [{
                caption: "",
                downloadUrl: file_url,
                size: 930321,
                width: "120px",
                key: 1
            }, ],
            allowedFileExtensions: ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'WAV', 'wav', 'WMA', 'wma', 'AAC',
                'aac', 'MPEG', 'mpeg'
            ],
            overwriteInitial: true,
            maxFileSize: 200000,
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

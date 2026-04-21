<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="control-label label-custom required">{{ trans('admin_lang.tenant') }}*</label>
                            {!! Form::select('tenant_id', $tenants ?? [], isset($sdata) ? $sdata->tenant_id : app('tenant')->id ?? null, [
                                'class' => 'form-control tenant-selector',
                                'placeholder' => trans('admin_lang.select_the') . ' ' . trans('admin_lang.tenant'),
                                'required' => 'required',
                            ]) !!}
                        </div>
                    </div>
                </div>
                @php
                    $chunks = array_chunk($locales, 2);
                @endphp
                @foreach ($chunks as $locales)
                    <div class="row">
                        @foreach ($locales as $locale)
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
                        <label for="music_album_id"
                            class="control-label label-custom required">{!! trans('admin_lang.music_album') !!}*</label>
                        <div class="form-group @if ($errors->has('music_album_id')) has-error @endif">
                            {!! Form::select('music_album_id', $categories, null, [
                                'class' => 'form-control select2',
                                'placeholder' => trans('admin_lang.select_music_album'),
                            ]) !!}
                            @if ($errors->has('music_album_id'))
                                <span class="error">{{ $errors->first('music_album_id') }}</span>
                            @endif
                        </div>
                    </div>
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
                <label for="image" class="control-label label-custom required">{{ trans('admin_lang.image') }}*
                    <small> ({!! trans('admin_lang.dua_image_note') !!})</small></label>
                <div class="col-md-12">
                    <div id="releaseCover" class="">
                        <div class="file-loading">
                            <input id="file-1" type="file" name="image" class="file"
                                data-overwrite-initial="true">
                        </div>
                        @if ($errors->has('image'))
                            <span class="error">{{ $errors->first('image') }}</span>
                        @endif
                    </div>
                </div>
                <label for="file" class="control-label label-custom required">{{ trans('admin_lang.file') }}*
                    <small> ({!! trans('admin_lang.video_note') !!})</small></label>
                <div class="row">
                    <div class="col-md-6">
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
                    <div class="col-md-6">
                        @if (isset($sdata))
                            @php $fileExt = \File::extension($sdata->file); @endphp
                            @if ($sdata->type == 'audio')
                                <audio style="margin-top: 19%;" controls>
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
    <script>
        initialFilePreview = [];
        initialFilePreviewAsData = true;
        initialPreviewMediaType = 'video';
        initialPreviewDownloadUrl = '';
        @if (isset($sdata))
            if ("<?php echo basename($sdata->file) != 'avatar.jpg'; ?>") {
                initialPreviewDownloadUrl = '<?php echo $sdata->file ?? ''; ?>';
                initialPreviewMediaType = '{{ $sdata->type == 'audio' ? 'audio' : 'video' }}';
                @if ($sdata->type == 'audio')
                    initialFilePreview.push('<audio controls style="width:100%;height:60px;"><source src="{!! $sdata->file !!}" type="audio/{{ \File::extension($sdata->file) }}">Your browser does not support the audio element.</audio>');
                    initialFilePreviewAsData = false;
                @elseif($sdata->type == 'video')
                    initialFilePreview.push('<video controls style="width:100%;height:240px;"><source src="{!! $sdata->file !!}" type="video/{{ \File::extension($sdata->file) }}">Your browser does not support the video tag.</video>');
                    initialFilePreviewAsData = false;
                @endif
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
        $("#file-2").fileinput({
            initialPreview: initialFilePreview,
            initialPreviewAsData: initialFilePreviewAsData,
            previewFileType: initialPreviewMediaType,
            initialPreviewConfig: initialFilePreview.length ? [{
                type: initialPreviewMediaType,
                caption: "<?php echo $title; ?>",
                downloadUrl: initialPreviewDownloadUrl,
                size: 930321,
                width: "120px",
                key: 1
            }] : [],
            previewSettings: {
                video: {width: '100%', height: '240px'},
                audio: {width: '100%', height: '60px'}
            },
            allowedFileExtensions: ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'WAV', 'wav', 'WMA', 'wma', 'AAC',
                'aac', 'MPEG', 'mpeg', 'mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV',
                'mpeg-2', 'MPEG-2', 'flv', 'FLV'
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

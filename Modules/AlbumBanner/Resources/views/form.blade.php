<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-6 col-lg-6">
        <div class="card">
            <div class="card-body">
                <label for="tenant_id" class="control-label label-custom required">{{ trans('admin_lang.tenant') }}*</label>
                <div class="form-group @if ($errors->has('tenant_id')) has-error @endif">
                    @if (isset($sdata))
                        {!! Form::hidden('tenant_id', $selectedTenantId ?? $sdata->tenant_id) !!}
                        {!! Form::select('tenant_id_display', $tenants ?? [], $selectedTenantId ?? $sdata->tenant_id, ['class' => 'form-control tenant-selector', 'disabled' => 'disabled']) !!}
                    @else
                        {!! Form::select('tenant_id', $tenants ?? [], old('tenant_id', $selectedTenantId ?? (app('tenant')->id ?? null)), ['class' => 'form-control tenant-selector', 'placeholder' => trans('admin_lang.select_the') . ' ' . trans('admin_lang.tenant'), 'required' => 'required']) !!}
                    @endif
                    @if ($errors->has('tenant_id'))<span class="error">{{ $errors->first('tenant_id') }}</span>@endif
                </div>

                <label for="en_title" class="control-label label-custom required">{!! trans('admin_lang.music_album') !!}*</label>
                <div class="form-group @if ($errors->has('music_album_id')) has-error @endif">
                    {!! Form::select('music_album_id',$categories,null,['class'=>'form-control select2 music-album-selector','placeholder'=>(trans("admin_lang.select_music_album"))])!!}
                    @if ($errors->has('music_album_id'))<span class="error">{{ $errors->first('music_album_id') }}</span>@endif
                </div>
               
                <label for="image" class="control-label label-custom required">{{ trans("admin_lang.image") }}* <small> ({!! trans('admin_lang.dua_image_note') !!})</small></label>
                <div class="col-md-12">
                    <div id="releaseCover" class="">  
                        <div class="file-loading">
                            <input id="file-1" type="file" name="image" class="file" accept=".jpg,.jpeg,.png,.gif" data-overwrite-initial="true">
                        </div>
                        @if ($errors->has('image'))<span class="error">{{ $errors->first('image') }}</span>@endif
                    </div>
                </div>
            </div>
            <div class="card-action">
                <button type="submit" class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                <a href="{{ routeUser($pagePath.'.index') }}"><button type="button" class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
            </div>   
        </div>
	</div>
</div>
<?php $title = isset($sdata->title) ? $sdata->title : ''; ?>
@section('script')
<script src="{{ asset('assets/js/fileinput.js') }}" type="text/javascript"></script>
<script type="text/javascript">
    $(document).ready(function () {
        var albumsByTenantUrl = "{{ route('admin.album_banner.albums_by_tenant') }}";
        var $tenantSelector = $('select[name="tenant_id"]');
        var $albumSelector = $('select[name="music_album_id"]');
        var selectedAlbumId = "{{ old('music_album_id', isset($sdata) ? $sdata->music_album_id : '') }}";

        function loadAlbumsByTenant(tenantId, selectedId) {
            if (!$albumSelector.length) return;
            $albumSelector.empty().append(new Option("{{ trans('admin_lang.select_music_album') }}", ""));

            if (!tenantId) {
                $albumSelector.trigger('change');
                return;
            }

            $.get(albumsByTenantUrl, { tenant_id: tenantId }, function (albums) {
                $.each(albums || {}, function (id, title) {
                    var option = new Option(title, id, false, String(id) === String(selectedId || ''));
                    $albumSelector.append(option);
                });
                $albumSelector.trigger('change');
            });
        }

        if ($tenantSelector.length) {
            $tenantSelector.on('change', function () {
                loadAlbumsByTenant($(this).val(), '');
            });

            if (selectedAlbumId) {
                loadAlbumsByTenant($tenantSelector.val(), selectedAlbumId);
            }
        }

        $('.form_submit').click(function () {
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
        initialPreviewConfig: [
        {caption: "<?php echo $title ?>", downloadUrl: url1, size: 930321, width: "120px", key: 1},
        ],
        allowedFileExtensions: ['jpeg','jpg', 'png', 'gif'],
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
</script>
@endsection
@section('styles')
<style>
    .file-actions .file-footer-buttons, .file-thumbnail-footer .file-upload-indicator { display: none}
    .btn.btn-file { padding: .65rem 1.4rem;background: #31ce36 !important; border-color: #31ce36 !important;font-size: 14px;color: #fff !important; }
    .close.fileinput-remove, .file-thumbnail-footer{ display: none}
</style>
<link href="{{ asset('assets/css/fileinput.css') }}" media="all" rel="stylesheet" type="text/css"/>
@endsection

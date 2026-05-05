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
                <div class="row">
                    <div class="col-md-6">
                        <label for="athkar_category"
                            class="control-label label-custom required">{!! trans('admin_lang.athkar_category') !!}*</label>
                        <div class="form-group @if ($errors->has('athkar_category_id')) has-error @endif">
                            {!! Form::select('athkar_category_id', $categories, null, [
                                'class' => 'form-control select2 athkar-category-selector',
                                'placeholder' => trans('admin_lang.select_athkar_categorry'),
                            ]) !!}
                            @if ($errors->has('athkar_category_id'))
                                <span class="error">{{ $errors->first('athkar_category_id') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="audio" class="control-label label-custom required">{!! trans('admin_lang.file') !!}
                            <small> ({!! trans('admin_lang.dua_audio_note') !!})</small></label>
                        <div class="form-group @if ($errors->has('audio')) has-error @endif">
                            {{ Form::file('audio', ['class' => 'form-control', 'id' => 'audio']) }}
                            @if ($errors->has('audio'))
                                <span class="error">{{ $errors->first('audio') }}</span>
                            @endif
                        </div>
                        @if (!empty($sdata) && basename($sdata->audio) != '')
                            <a href="{{ $sdata->audio }}" target="_blank">View File</a>
                        @endif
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

                @foreach ($chunks as $locales)
                    <div class="row">
                        @foreach ($locales as $locale)
                            <div class="col-md-6">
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
                            </div>
                        @endforeach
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
    <script src="{{ asset('assets/js/fileinput.js') }}" type="text/javascript"></script>
    <script type="text/javascript">
        var categoriesByTenantUrl = "{{ route('admin.athkar_subcategory.categories_by_tenant') }}";
        var selectedAthkarCategoryId = "{{ old('athkar_category_id', isset($sdata) ? $sdata->athkar_category_id : '') }}";

        function getSelectedTenantIds() {
            var tenantIds = [];
            var singleTenantVal = $('select[name="tenant_id"]').val();
            var multiTenantVal = $('select[name="tenant_ids[]"]').val();

            if (singleTenantVal) {
                tenantIds = [singleTenantVal];
            } else if (Array.isArray(multiTenantVal)) {
                tenantIds = multiTenantVal;
            } else if (multiTenantVal) {
                tenantIds = [multiTenantVal];
            }

            return tenantIds.filter(function(id) {
                return id !== null && id !== '';
            });
        }

        function loadAthkarCategoriesByTenant(selectedCategoryId) {
            var $categorySelect = $('select[name="athkar_category_id"]');
            var tenantIds = getSelectedTenantIds();

            $categorySelect.empty();
            $categorySelect.append(new Option("{{ trans('admin_lang.select_athkar_categorry') }}", ''));

            if (!tenantIds.length) {
                $categorySelect.val('');
                $categorySelect.trigger('change.select2');
                return;
            }

            $.get(categoriesByTenantUrl, {
                tenant_ids: tenantIds
            }).done(function(response) {
                if (!response || !response.categories) {
                    return;
                }

                $.each(response.categories, function(id, label) {
                    $categorySelect.append(new Option(label, id));
                });

                if (selectedCategoryId) {
                    $categorySelect.val(String(selectedCategoryId));
                }

                $categorySelect.trigger('change.select2');
            });
        }

        $(document).ready(function() {
            $('select[name="tenant_id"], select[name="tenant_ids[]"]').on('change', function() {
                loadAthkarCategoriesByTenant('');
            });

            loadAthkarCategoriesByTenant(selectedAthkarCategoryId);

            $('.form_submit').click(function() {
                validateion({
                    en_title: 'required',
                    ar_title: 'required',
                    fr_title: 'required',
                    ur_title: 'required',
                    hi_title: 'required',
                    id_title: 'required',
                    ms_title: 'required',
                    tr_title: 'required',
                    en_description: 'required',
                    ar_description: 'required',
                    fr_description: 'required',
                    ur_description: 'required',
                    hi_description: 'required',
                    id_description: 'required',
                    ms_description: 'required',
                    tr_description: 'required',
                    athkar_category_id: 'required',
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

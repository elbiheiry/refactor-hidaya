<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group @if ($errors->has('tenant_id')) has-error @endif">
                            @if (isset($sdata))
                                {!! Form::hidden('tenant_id', $sdata->tenant_id) !!}
                            @else
                                <label class="control-label label-custom required">{{ trans('admin_lang.tenant') }}*</label>
                                {!! Form::select('tenant_id', $tenants ?? [], old('tenant_id', $selectedTenantId ?? (app('tenant')->id ?? null)), [
                                    'class' => 'form-control tenant-selector',
                                    'placeholder' => trans('admin_lang.select_the') . ' ' . trans('admin_lang.tenant'),
                                    'required' => 'required',
                                ]) !!}
                            @endif
                            @if ($errors->has('tenant_id'))
                                <span class="error">{{ $errors->first('tenant_id') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="dua_category"
                            class="control-label label-custom required">{!! trans('admin_lang.dua_category') !!}*</label>
                        <div class="form-group @if ($errors->has('dua_category_id')) has-error @endif">
                            {!! Form::select('dua_category_id', $categories, old('dua_category_id', isset($sdata) ? $sdata->dua_category_id : null), [
                                'class' => 'form-control select2 dua-category-selector',
                                'placeholder' => trans('admin_lang.select_dua_categorry'),
                            ]) !!}
                            @if ($errors->has('dua_category_id'))
                                <span class="error">{{ $errors->first('dua_category_id') }}</span>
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
                <div class="row">
                    <div class="col-md-6">
                        <label for="reciter_id"
                            class="control-label label-custom required">{!! trans('admin_lang.reciter') !!}<small>
                                ({!! trans('admin_lang.dua_reciter_note') !!})</small></label>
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
                    <div class="col-md-6">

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
        var categoriesByTenantUrl = "{{ route('admin.dua_subcategory.categories_by_tenant') }}";
        var selectedDuaCategoryId = "{{ old('dua_category_id', isset($sdata) ? $sdata->dua_category_id : '') }}";
        var selectedTenantId = "{{ old('tenant_id', $selectedTenantId ?? '') }}";

        function loadDuaCategoriesByTenant(tenantId, selectedCategoryId) {
            var $categorySelect = $('select[name="dua_category_id"]');

            $categorySelect.empty();
            $categorySelect.append(new Option("{{ trans('admin_lang.select_dua_categorry') }}", ''));

            if (!tenantId) {
                $categorySelect.val('');
                $categorySelect.trigger('change.select2');
                return;
            }

            $.get(categoriesByTenantUrl, {
                tenant_id: tenantId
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
            var $tenantSelect = $('select[name="tenant_id"]');
            var hiddenTenantId = $('input[name="tenant_id"]').val();

            $tenantSelect.on('change', function() {
                loadDuaCategoriesByTenant($(this).val(), '');
            });

            loadDuaCategoriesByTenant(selectedTenantId || $tenantSelect.val() || hiddenTenantId, selectedDuaCategoryId);

            $('.form_submit').click(function() {
                validateion({
                    'en[title]': 'required',
                    'ar[title]': 'required',
                    'fr[title]': 'required',
                    'ur[title]': 'required',
                    'hi[title]': 'required',
                    'id[title]': 'required',
                    'ms[title]': 'required',
                    'tr[title]': 'required',
                    'en[description]': 'required',
                    'ar[description]': 'required',
                    'fr[description]': 'required',
                    'ur[description]': 'required',
                    'hi[description]': 'required',
                    'id[description]': 'required',
                    'ms[description]': 'required',
                    'tr[description]': 'required',
                    dua_category_id: 'required',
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

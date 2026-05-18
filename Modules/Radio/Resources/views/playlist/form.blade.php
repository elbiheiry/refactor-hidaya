<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            @if (isset($sdata))
                                {!! Form::hidden('tenant_id', $sdata->tenant_id) !!}
                            @else
                                <label class="control-label label-custom required">{{ trans('admin_lang.tenant') }}*</label>
                                {!! Form::select('tenant_id', $tenants ?? [], app('tenant')->id ?? null, [
                                    'class' => 'form-control tenant-selector',
                                    'placeholder' => trans('admin_lang.select_the') . ' ' . trans('admin_lang.tenant'),
                                    'required' => 'required',
                                ]) !!}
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
                                    {!! Form::text($locale . '[title]', isset($sdata) ? $sdata->translate($locale)?->title : old($locale . '.title'), [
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
                        <label for="time_slot_id"
                            class="control-label label-custom required">{!! trans('admin_lang.time_slot') !!}*</label>
                        <div class="form-group @if ($errors->has('time_slot_id')) has-error @endif">
                            {!! Form::select('time_slot_id', $time_slots, old('time_slot_id'), [
                                'class' => 'form-control time_slot_id',
                                'placeholder' => trans('admin_lang.select_timeslot'),
                            ]) !!}
                            @if ($errors->has('time_slot_id'))
                                <span class="error">{{ $errors->first('time_slot_id') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="day" class="control-label label-custom required">{!! trans('admin_lang.day') !!}
                            <small> ({!! trans('admin_lang.radio_day_note') !!})</small></label>
                        <div class="form-group @if ($errors->has('day')) has-error @endif">
                            {!! Form::select('day', $week_days, old('day'), [
                                'class' => 'form-control day',
                                'placeholder' => trans('admin_lang.select_day'),
                            ]) !!}
                            @if ($errors->has('day'))
                                <span class="error">{{ $errors->first('day') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                @livewire('playlist-items', ['playlist' => $sdata ?? null])
                {{-- <div class="row">
                    <div class="col-md-6">
                        <label for="module" class="control-label label-custom required">{!! trans('admin_lang.module') !!}*</label>
                        <div class="form-group @if ($errors->has('module')) has-error @endif">
                            {!! Form::select('modules[]',['DUA'=>'Dua','ANASHEED'=>'Anasheed','QURAN'=>'Quran','QURAN_STREAMING'=>'Quran Streaming', 'ATHKAR' => 'Athkar'],null,['multiple' => true,'class'=>'form-control module select2','data-placeholder'=>trans("admin_lang.select_module")])!!}
                            @if ($errors->has('module'))<span class="error">{{ $errors->first('module') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="reciter_id" class="control-label label-custom required">{!! trans('admin_lang.reciter') !!}*</label>
                        <div class="form-group @if ($errors->has('reciter_id')) has-error @endif">
                            {!! Form::select('reciters[]',$reciters,null,['class'=>'form-control select2 reciter_id','data-placeholder'=>trans("admin_lang.select_reciter"), 'multiple' => true])!!}
                            @if ($errors->has('reciter_id'))<span class="error">{{ $errors->first('reciter_id') }}</span>@endif
                        </div>
                    </div>
                </div> --}}
                {{-- <label for="song_id" class="control-label label-custom required">{!! trans('admin_lang.song') !!}*</label>
                <div class="form-group @if ($errors->has('song_id')) has-error @endif">
                    {!! Form::select('song_id[]',$songs,null,['class'=>'form-control select2 song_id','multiple'])!!}
                    @if ($errors->has('song_id'))<span class="error">{{ $errors->first('song_id') }}</span>@endif
                </div> --}}
                {{-- @isset($sdata)
                    <div id="songs">
                        @include('components.songs', ['data' => $playlist_data])
                    </div>
                @else
                    <div id="songs"></div>
                @endisset --}}
            </div>
            <div class="card-action">
                <button type="submit"
                    class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                <a href="{{ routeUser($pagePath . '.index' , ['station_id' => $station_id]) }}"><button type="button"
                        class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
            </div>
        </div>
    </div>
</div>
@section('script')
    <script src="{{ asset('assets/js/fileinput.js') }}" type="text/javascript"></script>
    <script type="text/javascript">
        function getSongByReciterId(module, reciter_id) {
            if (module != "" && reciter_id != "") {
                $.ajax({
                    url: "{{ routeUser($pagePath . '.getSongByReciterId') }}",
                    type: "get",
                    data: {
                        'reciter_id': reciter_id,
                        'module': module
                    },
                    success: function(response) {
                        //$('.song_id').html(response).trigger('change');
                        $('#songs').html(response).trigger('change');
                        $('.select2').select2({
                            closeOnSelect: false,
                            'placeholder': 'Select',
                            'allowClear': true
                        });
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        console.log(textStatus, errorThrown);
                    }
                });
            } else {
                $('.song_id').html('').trigger('change');
            }
        }
        $(document).ready(function() {
            // Auto-save form data to localStorage
            function saveFormData() {
                const formData = {};
                $('form input, form select, form textarea').each(function() {
                    const name = $(this).attr('name');
                    const value = $(this).val();
                    if (name) {
                        formData[name] = value;
                    }
                });
                localStorage.setItem('playlist_form_data', JSON.stringify(formData));
            }

            // Restore form data from localStorage
            function restoreFormData() {
                const savedData = localStorage.getItem('playlist_form_data');
                if (savedData) {
                    try {
                        const formData = JSON.parse(savedData);
                        Object.keys(formData).forEach(function(name) {
                            const element = $('[name="' + name + '"]');
                            if (element.length && formData[name]) {
                                element.val(formData[name]).trigger('change');
                            }
                        });
                    } catch (e) {
                        console.log('Error restoring form data:', e);
                    }
                }
            }

            // Save data on form changes
            $('form').on('input change', 'input, select, textarea', function() {
                saveFormData();
            });

            // Restore data on page load (only if no server-side data)
            @if(!isset($sdata))
                restoreFormData();
            @endif

            // Clear saved data on successful form submission
            $('form').on('submit', function() {
                localStorage.removeItem('playlist_form_data');
                // Also clear Livewire component data from session via AJAX
                $.ajax({
                    url: '{{ route("admin.playlist.clearSavedData") }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    async: false // Ensure it runs before form submission
                });
            });

            $('#start_time').timepicker({
                'timeFormat': 'H:i'
            });
            $('#end_time').timepicker({
                'timeFormat': 'H:i'
            });
            $(document).on('change', '.module,.reciter_id', function() {
                //var id = e.params.data.id;
                var module = $('.module').val();
                var reciter_id = $('.reciter_id').val();
                getSongByReciterId(module, reciter_id);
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

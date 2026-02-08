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
                                    {!! Form::textarea($locale . '[title]', isset($sdata) ? $sdata->translate($locale)?->title : null, [
                                        'rows' => '3',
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
                        <label for="keyword"
                            class="control-label label-custom required">{!! trans('admin_lang.keyword') !!} *</label>
                        <div class="form-group @if ($errors->has('keyword')) has-error @endif">
                            {!! Form::textarea('keyword', null, [
                                'rows' => '3',
                                'class' => 'form-control',
                                'placeholder' => trans('admin_lang.keyword'),
                            ]) !!}
                            @if ($errors->has('keyword'))
                                <span class="error">{{ $errors->first('keyword') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="chapter_id"
                            class="control-label label-custom required">{!! trans('admin_lang.chapter') !!}*</label>
                        <div class="form-group @if ($errors->has('chapter_id')) has-error @endif">
                            {!! Form::select('chapter_id', $categories, null, [
                                'class' => 'form-control select2',
                                'placeholder' => trans('admin_lang.select_chapter'),
                            ]) !!}
                            @if ($errors->has('chapter_id'))
                                <span class="error">{{ $errors->first('chapter_id') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <!-- <div class="row">
                    <div class="col-md-12">
                        <label for="description" class="control-label label-custom required">{!! trans('admin_lang.verse') !!}*</label>
                        <div class="form-group @if ($errors->has('description')) has-error @endif">
                            {!! Form::textarea('description', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.verse')]) !!}
                            @if ($errors->has('description'))
<span class="error">{{ $errors->first('description') }}</span>
@endif
                        </div>
                    </div>
                </div> -->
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
    <script type="text/javascript">
        $(document).ready(function() {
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
                    chapter_id: 'required',
                    description: 'required',
                });
                if ($('.upload_submit').valid()) {
                    $(".loding_img").show();
                    $('.upload_submit').submit();
                }
            });
        });
    </script>
@endsection

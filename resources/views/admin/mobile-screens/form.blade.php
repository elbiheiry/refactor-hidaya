<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-6 col-lg-6">
        <div class="card">
            <div class="card-body">
                <div class="form-group">
                    <label for="title">{{ __('admin_lang.title') }} <span class="text-danger">*</span></label>
                    {!! Form::text('title', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.title')]) !!}
                    @error('title')
                        <small class="form-text text-danger">{{ $message }}</small>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="destination">Destination <span class="text-danger">*</span></label>
                    {!! Form::text('destination', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.destination')]) !!}
                    @error('destination')
                        <small class="form-text text-danger">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <div class="card-action">
                <button type="submit" class="btn btn-primary btn-sm form_submit">
                    {{ trans('admin_lang.submit') }}
                </button>

                <a href="{{ routeUser($pagePath . '.index') }}">
                    <button type="button" class="btn btn-danger btn-sm">
                        {{ trans('admin_lang.cancel') }}
                    </button>
                </a>
            </div>
        </div>
    </div>
</div>

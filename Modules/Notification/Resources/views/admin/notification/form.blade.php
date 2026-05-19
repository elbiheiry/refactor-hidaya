<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-6 col-lg-6">
        <div class="card">
            <div class="card-body">
                <label for="title" class="control-label label-custom required">{{ trans('admin_lang.title') }}*</label>
                <div class="form-group @if ($errors->has('en_title')) has-error @endif">
                  {{ Form::text('title',null,['class'=>'form-control','id'=>'title','placeholder'=>trans("admin_lang.title")])}}
                  @if ($errors->has('title'))<span class="error">{{ $errors->first('title') }}</span>@endif
                </div>
                <label for="message" class="control-label label-custom required">{{ trans('admin_lang.message') }}*</label>
                <div class="form-group @if ($errors->has('ar_title')) has-error @endif">
                  {{ Form::textarea('message',null,['class'=>'form-control','id'=>'message','placeholder'=>trans("admin_lang.message")])}}
                  @if ($errors->has('message'))<span class="error">{{ $errors->first('message') }}</span>@endif
                </div>
                <label for="tenant_id" class="control-label label-custom">{{ trans('admin_lang.tenant') }}</label>
                <div class="form-group @if ($errors->has('tenant_id')) has-error @endif">
                    {!! Form::select('tenant_id', ['' => trans('admin_lang.all')] + ($tenants ?? []), old('tenant_id', app('tenant')->id ?? ''), [
                        'class' => 'form-control',
                        'id' => 'tenant_id',
                    ]) !!}
                    @if ($errors->has('tenant_id'))<span class="error">{{ $errors->first('tenant_id') }}</span>@endif
                </div>
            </div>
            <div class="card-action">
                <button type="submit" class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                <a href="{{ routeUser($pagePath.'.index') }}"><button type="button" class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
            </div>   
        </div>
  </div>
</div>
@section('script')
<script type="text/javascript">
    $(document).ready(function () {
        $('.form_submit').click(function () {
            validateion({
                title: 'required',
                message: 'required',
            });
            if ($('.upload_submit').valid()) {
                $(".loding_img").show();
                $('.upload_submit').submit();
            }
        });
    });
</script>
@endsection

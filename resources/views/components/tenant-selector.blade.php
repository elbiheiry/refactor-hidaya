{{-- Reusable Tenant Selector Component --}}
<div class="form-group @if ($errors->has('tenant_id')) has-error @endif">
    <label class="control-label label-custom required">{{ trans('admin_lang.tenant') }}*</label>
    {!! Form::select('tenant_id', $tenants ?? [], isset($sdata) ? $sdata->tenant_id : app('tenant')->id ?? null, [
        'class' => 'form-control tenant-selector',
        'placeholder' => trans('admin_lang.select_the') . ' ' . trans('admin_lang.tenant'),
        'required' => 'required',
    ]) !!}
    @if ($errors->has('tenant_id'))
        <span class="error">{{ $errors->first('tenant_id') }}</span>
    @endif
</div>

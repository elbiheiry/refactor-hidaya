{{-- Reusable Tenant Selector Component --}}
<div class="form-group @if ($errors->has('tenant_id')) has-error @endif">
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
    @if ($errors->has('tenant_id'))
        <span class="error">{{ $errors->first('tenant_id') }}</span>
    @endif
</div>

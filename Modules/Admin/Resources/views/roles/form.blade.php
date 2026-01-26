<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label for="name">{{ trans('admin_lang.name') }} <span class="text-danger">*</span></label>
                    {!! Form::text('name', null, ['class' => 'form-control', 'id' => 'name', 'required' => true]) !!}
                    @error('name')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="col-md-12">
                <div class="form-group">
                    <label>{{ trans('admin_lang.permissions') }}</label>
                    <div class="row">
                        @foreach($permissions as $permission)
                            <div class="col-md-4 mb-2">
                                <input type="checkbox" 
                                       name="permissions[]" 
                                       value="{{ $permission->id }}" 
                                       class="checkbox-inline" 
                                       id="permission_{{ $permission->id }}"
                                       {{ isset($rolePermissions) && in_array($permission->id, $rolePermissions) ? 'checked' : '' }}>
                                <label for="permission_{{ $permission->id }}">
                                    {{ $permission->name }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @error('permissions')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </div>

        <div class="card-action">
            <button type="submit" class="btn btn-success">{{ trans('admin_lang.submit') }}</button>
            <a href="{{ routeUser($pagePath . '.index') }}" class="btn btn-danger">{{ trans('admin_lang.cancel') }}</a>
        </div>
    </div>
</div>

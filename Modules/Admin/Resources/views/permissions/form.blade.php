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
                    <label>{{ trans('admin_lang.assign_to_roles') }}</label>
                    <div class="row">
                        @foreach($roles as $role)
                            <div class="col-md-4 mb-2">
                                <input type="checkbox" 
                                       name="roles[]" 
                                       value="{{ $role->id }}" 
                                       class="checkbox-inline" 
                                       id="role_{{ $role->id }}"
                                       {{ isset($permissionRoles) && in_array($role->id, $permissionRoles) ? 'checked' : '' }}>
                                <label for="role_{{ $role->id }}">
                                    {{ $role->name }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @error('roles')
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

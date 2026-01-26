<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="name">{{ trans('admin_lang.name') }} <span class="text-danger">*</span></label>
                    {!! Form::text('name', null, ['class' => 'form-control', 'id' => 'name', 'required' => true]) !!}
                    @error('name')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label for="email">{{ trans('admin_lang.email') }} <span class="text-danger">*</span></label>
                    {!! Form::email('email', null, ['class' => 'form-control', 'id' => 'email', 'required' => true]) !!}
                    @error('email')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label for="username">{{ trans('admin_lang.username') }}</label>
                    {!! Form::text('username', null, ['class' => 'form-control', 'id' => 'username']) !!}
                    @error('username')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label for="password">{{ trans('admin_lang.password') }} 
                        @if(!isset($sdata))
                            <span class="text-danger">*</span>
                        @endif
                    </label>
                    {!! Form::password('password', ['class' => 'form-control', 'id' => 'password', !isset($sdata) ? 'required' : '']) !!}
                    @if(isset($sdata))
                        <small class="form-text text-muted">{{ trans('admin_lang.leave_blank_if_no_change') }}</small>
                    @endif
                    @error('password')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label for="password_confirmation">{{ trans('admin_lang.confirm_password') }}
                        @if(!isset($sdata))
                            <span class="text-danger">*</span>
                        @endif
                    </label>
                    {!! Form::password('password_confirmation', ['class' => 'form-control', 'id' => 'password_confirmation', !isset($sdata) ? 'required' : '']) !!}
                    @error('password_confirmation')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label>{{ trans('admin_lang.roles') }}</label>
                    <div class="select2-input">
                        <select name="roles[]" class="form-control select2" multiple="multiple">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" 
                                    {{ isset($adminRoles) && in_array($role->id, $adminRoles) ? 'selected' : '' }}>
                                    {{ $role->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('roles')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label for="is_active">{{ trans('admin_lang.active') }}</label>
                    <div>
                        {!! Form::checkbox('is_active', 1, isset($sdata) ? $sdata->is_active : true, ['class' => 'checkbox-inline', 'id' => 'is_active']) !!}
                        <label for="is_active">{{ trans('admin_lang.active') }}</label>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group">
                    <label for="is_super_admin">{{ trans('admin_lang.super_admin') }}</label>
                    <div>
                        {!! Form::checkbox('is_super_admin', 1, isset($sdata) ? $sdata->is_super_admin : false, ['class' => 'checkbox-inline', 'id' => 'is_super_admin']) !!}
                        <label for="is_super_admin">{{ trans('admin_lang.super_admin') }}</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-action">
            <button type="submit" class="btn btn-success">{{ trans('admin_lang.submit') }}</button>
            <a href="{{ routeUser($pagePath . '.index') }}" class="btn btn-danger">{{ trans('admin_lang.cancel') }}</a>
        </div>
    </div>
</div>

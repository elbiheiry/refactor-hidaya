@extends('admin::layouts.master')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Role Details: {{ $role->name }}</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.roles.edit', $role->id) }}" class="btn btn-warning btn-sm">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i> Back to List
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Role Name:</strong>
                            <p>{{ $role->name }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong>Guard Name:</strong>
                            <p>{{ $role->guard_name }}</p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Created At:</strong>
                            <p>{{ $role->created_at->format('Y-m-d H:i:s') }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong>Updated At:</strong>
                            <p>{{ $role->updated_at->format('Y-m-d H:i:s') }}</p>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <strong>Permissions ({{ $role->permissions->count() }}):</strong>
                            <div class="mt-2">
                                @if($role->permissions->count() > 0)
                                    @foreach($role->permissions as $permission)
                                        <span class="badge badge-info mr-1 mb-1">{{ $permission->name }}</span>
                                    @endforeach
                                @else
                                    <p class="text-muted">No permissions assigned to this role.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

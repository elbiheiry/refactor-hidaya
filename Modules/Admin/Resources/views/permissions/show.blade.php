@extends('admin::layouts.master')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Permission Details: {{ $permission->name }}</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.permissions.edit', $permission->id) }}" class="btn btn-warning btn-sm">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="{{ route('admin.permissions.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i> Back to List
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Permission Name:</strong>
                            <p>{{ $permission->name }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong>Guard Name:</strong>
                            <p>{{ $permission->guard_name }}</p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Created At:</strong>
                            <p>{{ $permission->created_at->format('Y-m-d H:i:s') }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong>Updated At:</strong>
                            <p>{{ $permission->updated_at->format('Y-m-d H:i:s') }}</p>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <strong>Assigned to Roles ({{ $permission->roles->count() }}):</strong>
                            <div class="mt-2">
                                @if($permission->roles->count() > 0)
                                    @foreach($permission->roles as $role)
                                        <span class="badge badge-primary mr-1 mb-1">{{ $role->name }}</span>
                                    @endforeach
                                @else
                                    <p class="text-muted">This permission is not assigned to any role.</p>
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

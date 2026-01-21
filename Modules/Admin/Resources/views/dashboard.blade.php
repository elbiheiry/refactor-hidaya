@extends('admin::layouts.master')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="jumbotron bg-light p-5 rounded">
                <h1 class="display-4">Welcome to Admin Dashboard!</h1>
                <p class="lead">You are logged in as <strong>{{ Auth::guard('admin')->user()->name }}</strong></p>
                <hr class="my-4">
                <p>This is your admin control panel. From here you can manage:</p>
                <ul>
                    <li>Roles and Permissions</li>
                    <li>Users and Content</li>
                    <li>System Settings</li>
                </ul>
                <div class="mt-4">
                    <a class="btn btn-primary btn-lg me-2" href="{{ route('admin.roles.index') }}" role="button">
                        <i class="fas fa-users-cog"></i> Manage Roles
                    </a>
                    <a class="btn btn-info btn-lg" href="{{ route('admin.permissions.index') }}" role="button">
                        <i class="fas fa-key"></i> Manage Permissions
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-lg-3 col-md-6">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-uppercase mb-0">Total Roles</h6>
                            <h2 class="mt-2 mb-0">{{ \Spatie\Permission\Models\Role::where('guard_name', 'admin')->count() }}</h2>
                        </div>
                        <div>
                            <i class="fas fa-user-shield fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card text-white bg-success mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-uppercase mb-0">Total Permissions</h6>
                            <h2 class="mt-2 mb-0">{{ \Spatie\Permission\Models\Permission::where('guard_name', 'admin')->count() }}</h2>
                        </div>
                        <div>
                            <i class="fas fa-key fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card text-white bg-warning mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-uppercase mb-0">Total Admins</h6>
                            <h2 class="mt-2 mb-0">{{ \Modules\Admin\Entities\Admin::count() }}</h2>
                        </div>
                        <div>
                            <i class="fas fa-users fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card text-white bg-info mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-uppercase mb-0">Your Roles</h6>
                            <h2 class="mt-2 mb-0">{{ Auth::guard('admin')->user()->roles->count() }}</h2>
                        </div>
                        <div>
                            <i class="fas fa-user-tag fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-circle"></i> Admin Information
                    </h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tbody>
                            <tr>
                                <th width="150">Name:</th>
                                <td>{{ Auth::guard('admin')->user()->name }}</td>
                            </tr>
                            <tr>
                                <th>Email:</th>
                                <td>{{ Auth::guard('admin')->user()->email }}</td>
                            </tr>
                            <tr>
                                <th>Username:</th>
                                <td>{{ Auth::guard('admin')->user()->username ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td>
                                    <span class="badge {{ Auth::guard('admin')->user()->is_active ? 'bg-success' : 'bg-danger' }}">
                                        {{ Auth::guard('admin')->user()->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Super Admin:</th>
                                <td>
                                    <span class="badge {{ Auth::guard('admin')->user()->is_super_admin ? 'bg-primary' : 'bg-secondary' }}">
                                        {{ Auth::guard('admin')->user()->is_super_admin ? 'Yes' : 'No' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-shield"></i> Your Roles & Permissions
                    </h5>
                </div>
                <div class="card-body">
                    <h6>Assigned Roles:</h6>
                    <div class="mb-3">
                        @forelse(Auth::guard('admin')->user()->roles as $role)
                            <span class="badge bg-primary me-1">{{ $role->name }}</span>
                        @empty
                            <span class="text-muted">No roles assigned</span>
                        @endforelse
                    </div>

                    <h6>Permissions Count:</h6>
                    <p class="mb-0">
                        You have <strong>{{ Auth::guard('admin')->user()->getAllPermissions()->count() }}</strong> permissions
                        @if(Auth::guard('admin')->user()->is_super_admin)
                            <span class="badge bg-warning">Super Admin - All Access</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

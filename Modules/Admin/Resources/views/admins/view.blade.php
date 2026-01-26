@extends('admin.layouts.layout')
@section('content')
    <div class="content">
        <div class="page-inner">
            <h4 class="page-title">{{ \Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }}</h4>
            <div class="page-header">
                <ul class="breadcrumbs">
                    <li class="nav-home">
                        <a href="{!! url('admin/dashboard') !!}">
                            <i class="flaticon-home"></i>
                        </a>
                    </li>
                    <li class="separator">
                        <i class="flaticon-right-arrow"></i>
                    </li>
                    <li class="nav-item">
                        <a href="{!! routeUser($pagePath . '.index') !!}">{{ \Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }}</a>
                    </li>
                    <li class="separator">
                        <i class="flaticon-right-arrow"></i>
                    </li>
                    <li class="nav-item">
                        <a href="#">{{ trans('admin_lang.view') . ' ' . trans('admin_lang.' . $langPath) }}</a>
                    </li>
                </ul>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                <h4 class="card-title">{{ trans('admin_lang.view') . ' ' . trans('admin_lang.' . $langPath) }}</h4>
                                <a href="{{ routeUser($pagePath . '.edit', [encrypt($admin->id)]) }}" class="btn btn-primary btn-round ml-auto">
                                    <i class="fa fa-edit"></i>
                                    {{ trans('admin_lang.edit') }}
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <tbody>
                                        <tr>
                                            <th style="width:30%">{{ trans('admin_lang.name') }}</th>
                                            <td style="width:70%">{{ $admin->name }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ trans('admin_lang.email') }}</th>
                                            <td style="width:70%">{{ $admin->email }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ trans('admin_lang.username') }}</th>
                                            <td style="width:70%">{{ $admin->username ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ trans('admin_lang.roles') }}</th>
                                            <td style="width:70%">
                                                @forelse($admin->roles as $role)
                                                    <span class="badge badge-primary">{{ $role->name }}</span>
                                                @empty
                                                    <span class="text-muted">{{ trans('admin_lang.no_roles_assigned') }}</span>
                                                @endforelse
                                            </td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ trans('admin_lang.status') }}</th>
                                            <td style="width:70%">
                                                @if($admin->is_active)
                                                    <span class="badge badge-success">{{ trans('admin_lang.active') }}</span>
                                                @else
                                                    <span class="badge badge-danger">{{ trans('admin_lang.inactive') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ trans('admin_lang.super_admin') }}</th>
                                            <td style="width:70%">
                                                @if($admin->is_super_admin)
                                                    <span class="badge badge-warning">{{ trans('admin_lang.yes') }}</span>
                                                @else
                                                    <span class="badge badge-secondary">{{ trans('admin_lang.no') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ trans('admin_lang.created_at') }}</th>
                                            <td style="width:70%">{{ $admin->created_at->format('M d, Y h:i A') }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ trans('admin_lang.updated_at') }}</th>
                                            <td style="width:70%">{{ $admin->updated_at->format('M d, Y h:i A') }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

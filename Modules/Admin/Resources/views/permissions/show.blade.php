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
                                <a href="{{ routeUser($pagePath . '.edit', [encrypt($permission->id)]) }}" class="btn btn-primary btn-round ml-auto">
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
                                            <td style="width:70%">{{ $permission->name }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">Guard Name</th>
                                            <td style="width:70%">{{ $permission->guard_name }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ trans('admin_lang.roles') }}</th>
                                            <td style="width:70%">
                                                @if($permission->roles->count() > 0)
                                                    @foreach($permission->roles as $role)
                                                        <span class="badge badge-info mr-1 mb-1">{{ $role->name }}</span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted">Not assigned to any role</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ trans('admin_lang.created_at') }}</th>
                                            <td style="width:70%">{{ $permission->created_at->format('M d, Y H:i:s') }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ trans('admin_lang.updated_at') }}</th>
                                            <td style="width:70%">{{ $permission->updated_at->format('M d, Y H:i:s') }}</td>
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

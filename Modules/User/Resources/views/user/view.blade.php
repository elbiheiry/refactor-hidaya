@extends('admin.layouts.layout')
@section('content')
    <div class="content">
        <div class="page-inner">
            <h4 class="page-title">{{ Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }}</h4>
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
                        <a
                            href="{!! routeUser($pagePath . '.index', ['type' => $langPath]) !!}">{{ Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }}</a>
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
                        <div class="card-body">
                            <div class="mb-3">
                                <a class="btn btn-primary" href="{{ route('admin.user.callback-history', encrypt($sdata->id)) }}">
                                    User History
                                </a>
                            </div>
                            <h2><img src="{{ $sdata->profile_picture }}"class="avatar-img rounded-circle"
                                    style="width:50px;height:50px;"></h2>
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-striped table-bordered">
                                        <tbody>
                                            <tr>
                                                <th style="width:30%">{{ __('admin_lang.name') }}</th>
                                                <td style="width:70%">{{ ucfirst($sdata->name) }}</td>
                                            </tr>
                                            <tr>
                                                <th>{{ __('admin_lang.email') }}</th>
                                                <td>{!! !empty($sdata->email) ? $sdata->email : '' !!}</td>
                                            </tr>
                                            <tr>
                                                <th>{{ __('admin_lang.phone_number') }}</th>
                                                <td>+{!! str_replace('+', '', $sdata->phone_code) !!} {!! $sdata->phone_number !!}</td>
                                            </tr>
                                            <tr>
                                                <th>{{ __('admin_lang.type') }}</th>
                                                <td>{!! $sdata->is_plan_purchase > 0 ? 'Premium' : 'Free' !!} </td>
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
    </div>
@endsection

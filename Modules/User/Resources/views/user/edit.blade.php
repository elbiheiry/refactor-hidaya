@extends('admin.layouts.layout')
@section('content')
    <div class="content">
        <div class="page-inner">
            <h4 class="page-title">{{ Illuminate\Support\Str::plural(trans('admin_lang.' . $typePath)) }}</h4>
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
                            href="{!! routeUser($pagePath . '.index', ['type' => request()->type]) !!}">{{ Illuminate\Support\Str::plural(trans('admin_lang.' . $typePath)) }}</a>
                    </li>
                    <li class="separator">
                        <i class="flaticon-right-arrow"></i>
                    </li>
                    <li class="nav-item">
                        <a href="#">{{ trans('admin_lang.edit') . ' ' . trans('admin_lang.' . $typePath) }}</a>
                    </li>
                </ul>
            </div>
            <div class="row">
                <div class="col-md-12">
                    {!! Form::model($sdata, [
                        'route' => [routeFormUser($pagePath . '.update'), encrypt($sdata->id)],
                        'method' => 'patch',
                        'files' => true,
                        'class' => 'upload_submit',
                    ]) !!}
                    @include('user::' . $pagePath . '.form')
                    {!! Form::close() !!}
                </div>
            </div>
        </div>
    </div>
@endsection

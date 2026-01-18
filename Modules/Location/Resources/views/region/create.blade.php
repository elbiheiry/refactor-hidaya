@extends('admin.layouts.layout')
@section('content')
<div class="content">
    <div class="page-inner">
        <div class="content-header1">
            @include('admin.partials.errors')
        </div>
        <h4 class="page-title">{{ trans('admin_lang.add').' '.trans('admin_lang.'.$langPath) }}</h4>
        <div class="page-header">
            <ul class="breadcrumbs">
                <li class="nav-home">
                    <a href="{{ routeUser('dashboard') }}">
                        <i class="flaticon-home"></i>
                    </a>
                </li>
                <li class="separator">
                    <i class="flaticon-right-arrow"></i>
                </li>
                <li class="nav-item">
                    <a href="{{ routeUser($pagePath.'.index') }}">{{ \Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }}</a>
                </li>
                <li class="separator">
                    <i class="flaticon-right-arrow"></i>
                </li>
                <li class="nav-item">
                    <a href="#">{{ trans('admin_lang.add') }}</a>
                </li>
            </ul>
        </div>
        {!! Form::open(['url'=>routeUser($pagePath.'.store'),'method'=>'POST','enctype'=>'multipart/form-data','class'=>'upload_submit','id'=>'upload_submit','autocomplete'=>'off']) !!}
        @include('location::region.form')
        {!! Form::close() !!}
    </div>
</div>
@endsection

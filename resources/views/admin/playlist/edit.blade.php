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
                        <a
                            href="{!! routeUser($pagePath . '.index' , [$sdata->station_id]) !!}">{{ \Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }}</a>
                    </li>
                    <li class="separator">
                        <i class="flaticon-right-arrow"></i>
                    </li>
                    <li class="nav-item">
                        <a href="#">{{ trans('admin_lang.edit') . ' ' . trans('admin_lang.' . $langPath) }}</a>
                    </li>
                </ul>
            </div>
            <div class="row">
                <div class="col-md-12">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            @foreach ($errors->all() as $key => $error)
                                {{ $key + 1 }} - {{ $error }}
                                <br>
                            @endforeach
                        </div>
                    @endif
                    {!! Form::model($sdata, [
                        'route' => [routeFormUser($pagePath . '.update'), encrypt($sdata->id)],
                        'method' => 'PUT',
                        'files' => true,
                        'class' => 'upload_submit',
                    ]) !!}
                    @include('admin.' . $pagePath . '.form')
                    {!! Form::close() !!}
                </div>
            </div>
        </div>
    </div>
    <script>
        url1 = [];
        url2 = [];
        if ("<?php echo basename($sdata->image) != 'default_profile_background.png'; ?>") {
            url1.push('<?php echo $sdata->image; ?>');
        }
        if ("<?php echo basename($sdata->rectangle_image) != 'default_profile_background.png'; ?>") {
            url2.push('<?php echo $sdata->rectangle_image; ?>');
        }
    </script>
@endsection

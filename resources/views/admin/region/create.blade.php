@extends('admin.layouts.layout')
@section('content')
<div class="content">
    <div class="page-inner">
        <h4 class="page-title">{{ \Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }}</h4>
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
                    <a href="{!! routeUser($pagePath.'.index',['type'=>$langPath]) !!}">{{ \Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }}</a>
                </li>
                <li class="separator">
                    <i class="flaticon-right-arrow"></i>
                </li>
                <li class="nav-item">
                    <a href="#">{{ trans('admin_lang.add').' '.trans('admin_lang.new').' '.trans('admin_lang.'.$langPath) }}</a>
                </li>
            </ul>
        </div>
        <div class="row">
            <div class="col-md-12">
                {{Form::open(array('route' => [routeFormUser($pagePath.'.store'),$langPath],'files'=>true, 'class'=>'upload_submit'))}}
                    @include('admin.'.$pagePath.'.form')
                {{ Form::close() }}
            </div>
        </div>
    </div>
</div>

@endsection




<?php /*@extends('admin.layouts.layout')
@section('content')

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>
            @if($langPath=='subadmin')
            {{ trans('admin_lang.'.$langPath).' '.trans('admin_lang.user') }}
            @else
            {{ trans('admin_lang.'.$langPath) }}
            @endif
            
            @if($langPath=='subadmin')
            <small>{{ trans('admin_lang.add').' '.trans('admin_lang.'.$langPath).' '.trans('admin_lang.user') }}</small>
            @else
             <small>{{ trans('admin_lang.add').' '.trans('admin_lang.'.$langPath) }}</small>
            @endif
        </h1>
        <ol class="breadcrumb">
                <li><a href="{!! url('admin/dashboard') !!}"><i class="fa fa-dashboard"></i> {{ trans('admin_lang.home') }}</a></li>
                <li class="active"><a href="{!! routeUser($pagePath.'.index',['type'=>$langPath]) !!}">{{ trans('admin_lang.'.$langPath) }}</a></li>
                <li class="active"> {{ trans('admin_lang.add').' '.trans('admin_lang.'.$langPath) }}</li>
            </ol>
    </section>

    <!-- Main content -->
    <section class="content">
        <!-- Info boxes -->
        <div class="row">
            <div class="col-xs-12">
                <div class="box">
                    <div class="box-header">
                        <!-- <h3 class="box-title">Hover Data Table</h3> -->
                    </div>
                    <!-- /.box-header -->
                    <div class="box-body">
                        {{Form::open(array('route' => [routeFormUser($pagePath.'.store'),$langPath],'files'=>true))}}
                        @include('admin.'.$pagePath.'.form')
                        {{ Form::close() }}
                    </div>
                    <!-- /.box-body -->
                </div>
                <!-- /.box -->
            </div>

        </div>
        <!-- /.row -->

    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

@endsection*/?>
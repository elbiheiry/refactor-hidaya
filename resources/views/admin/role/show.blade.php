@extends('admin.layouts.layout')
@section('content')
<?php use App\Models\Method; ?>
<link rel="stylesheet" href="{{ asset('public/admintheme/dist/css/form_custom.css')}}">
<div class="content">
    <div class="page-inner">
        <h4 class="page-title">{{ Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }}</h4>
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
                    <a href="{!! routeUser($pagePath.'.index') !!}">{{ Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }}</a>
                </li>
                <li class="separator">
                    <i class="flaticon-right-arrow"></i>
                </li>
                <li class="nav-item">
                    <a href="#">{{ trans('admin_lang.view').' '.trans('admin_lang.'.$langPath) }}</a>
                </li>
            </ul>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                        	<table class="table table-striped table-bordered" >
                               <tbody>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.title')}}</th>
                                        <td style="width:70%">{{ucfirst($sdata->description)}}</td>
                                    </tr>                         
                               </tbody>
                           </table>
                           <table class="table table-bordered table-hover datatable">
                                <thead>
                                    <tr>
                                        <td><b>Module</b></td>
                                        <td><b>Permission</b></td>
                                    </tr>
                                </thead>
                                 <tbody>
                            		@foreach($modules as $value)
                                    <tr>
                                        <td><label>{{ ucfirst($value->display_name) }}</label></td>
                                        <?php $methods = Method::where('display_name',$value->name)->get();
                                        ?>
                                        <td>
                                        @foreach($methods as $method)                                                    
                                           <?php $type_name =  explode('-',$method->name);?>
                                           <span>{{ucfirst(str_replace('_',' ',$type_name[1]))}}@if(in_array($method->id, $rolePermissions)) <i class="fa fa-check" aria-hidden="true"></i> @else <i class="fa fa-times" aria-hidden="true"></i>   @endif&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span> 
                                        @endforeach
                                        </td>
                                    </tr>             
                            		@endforeach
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
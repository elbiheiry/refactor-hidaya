
<!-- Page Content -->
@extends('admin.layouts.layout')
@section('content')
<div class="content">
    <div class="page-inner">
        <h4 class="page-title">{{ Illuminate\Support\Str::plural(trans('admin_lang.contact')) }}</h4>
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
                    <a href="{!! routeUser($pagePath.'.index') !!}">{{ Illuminate\Support\Str::plural(trans('admin_lang.contact')) }}</a>
                </li>
                <li class="separator">
                    <i class="flaticon-right-arrow"></i>
                </li>
                <li class="nav-item">
                    <a href="#">{{ trans('admin_lang.view').' '.Illuminate\Support\Str::plural(trans('admin_lang.contact')) }}</a>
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
                                        <th style="width:30%">{{__('admin_lang.name')}}</th>
                                        <td style="width:70%">{{ucfirst($contact->name)}}</td>
                                    </tr>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.email')}}</th>
                                        <td style="width:70%">{{$contact->email}}</td>
                                    </tr>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.subject')}}</th>
                                        <td style="width:70%">{{$contact->subject}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.message')}}</th>
                                        <td>{!! !empty($contact->message) ? $contact->message : '' !!}</td>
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

<!-- /.container -->
@endsection

@extends('admin.layouts.layout')
@section('content')
<div class="content">
    <div class="page-inner">
        <h4 class="page-title">{{ Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }} </h4>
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
                    <a href="#">{{ trans('admin_lang.'.$langPath) }}</a>
                </li>
            </ul>
        </div>
        <div class="row">
            <div class="col-md-12">
            	<div class="card">
                	<div class="card-body">
                		<div class="table-responsive">
                            <table class="table table-striped table-bordered" >
                               <tbody>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.name')}}</th>
                                        <td style="width:70%">{{$category->name}}</td>
                                    </tr>
                                    
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.is_public')}}</th>
                                        <td style="width:70%">{{$category->is_public?"Yes":"No"}}</td>
                                    </tr>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.description')}}</th>
                                        <td style="width:70%">{{$category->description}}</td>
                                    </tr>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.url')}}</th>
                                        <td style="width:70%">{{$category->mounts[0]->url}}</td>
                                    </tr>

                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.playlist')}}</th>
                                        <td style="width:70%">{{$playlist}}</td>
                                    </tr>


                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.song')}}</th>
                                        <td style="width:70%">{{$song}}</td>
                                    </tr>

                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.listeners')}}</th>
                                        <td style="width:70%">{{$category->mounts[0]->listeners->total}}</td>
                                    </tr>
                                    {{-- 
                                    <tr>
                                        <th>{{__('admin_lang.image')}}</th>
                                        <td><img src="{!! $category->image !!}" width="100 px"></td>
                                    </tr>
                                    --}}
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

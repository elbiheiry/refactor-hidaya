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
                    <a href="{{ route('admin.music.index')}}">{{ Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }}</a>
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
                		<div class="table-responsive">
                            <table class="table table-striped table-bordered" >
                               <tbody>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.title')}}</th>
                                        <td style="width:70%">{{$category->title}}</td>
                                    </tr>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.genre')}}</th>
                                        <td style="width:70%">{{$category->genre}}</td>
                                    </tr>

                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.length')}}</th>
                                        <td style="width:70%">{{$category->length_text}}</td>
                                    </tr>
                                    
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.playlist')}}</th>
                                        @if($category->playlists)
                                        <td style="width:70%">
                                            <ol>
                                            @foreach($category->playlists as $playlist)
                                            <li>{{$playlist->name}}</li>
                                            @endforeach
                                            </ol>
                                        </td>
                                        @else
                                        <td style="width:70%">-</td>
                                        @endif
                                        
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

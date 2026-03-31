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
                		<div class="table-responsive">
                            <table class="table table-striped table-bordered" >
                               <tbody>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.chapter')}}</th>
                                        <td style="width:70%">{{ $category->chapter?->translate('en')?->title ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.verse')}}</th>
                                        <td style="width:70%">{{ $category->verse?->translate('en')?->title ?? '' }}</td>
                                    </tr>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.reciter')}}</th>
                                        <td style="width:70%">{{ $category->reciter?->translate('en')?->title ?? '' }}</td>
                                    </tr>
                                    
                                    <tr>
                                        <th>{{__('admin_lang.file')}}</th>
                                        <td>
                                            @php $fileExt = \File::extension($category->file); @endphp
                                            @if($category->type == 'audio')
                                            <audio controls>
                                                <source src="{!! $category->file !!}" type="audio/{{$fileExt}}">
                                                Your browser does not support the audio element.
                                            </audio>
                                            @elseif($category->type == 'video')
                                            <video width="320" height="240" controls>
                                                <source src="{!! $category->file !!}" type="video/{{$fileExt}}">
                                                <source src="{!! $category->file !!}" type="video/{{$fileExt}}">
                                              Your browser does not support the video tag.
                                              </video>
                                            @endif
                                        
                                        </td>
                                    </tr>
                                    <!-- <tr>
                                        <th>{{__('admin_lang.en_lyrics')}}</th>
                                        <td>@if($category->en_lyrics)
                                            <a style="margin-top: 19%;" href="{!! $category->en_lyrics !!}" download="" ><i class="fas fa-file"></i></a>
                                            @endif
                                        </td>
                                    </tr> -->
                                    <tr>
                                        <th>{{__('admin_lang.ar_lyrics')}}</th>
                                        <td>@if($category->ar_lyrics)
                                            <a style="margin-top: 19%;" href="{!! $category->ar_lyrics !!}" download="" ><i class="fas fa-file"></i></a>
                                            @endif
                                        </td>
                                    </tr>
                                    <!-- <tr>
                                        <th>{{__('admin_lang.fr_lyrics')}}</th>
                                        <td>@if($category->fr_lyrics)
                                            <a style="margin-top: 19%;" href="{!! $category->fr_lyrics !!}" download="" ><i class="fas fa-file"></i></a>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ur_lyrics')}}</th>
                                        <td>@if($category->ur_lyrics)
                                            <a style="margin-top: 19%;" href="{!! $category->ur_lyrics !!}" download="" ><i class="fas fa-file"></i></a>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.hi_lyrics')}}</th>
                                        <td>@if($category->hi_lyrics)
                                            <a style="margin-top: 19%;" href="{!! $category->hi_lyrics !!}" download="" ><i class="fas fa-file"></i></a>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.id_lyrics')}}</th>
                                        <td>@if($category->id_lyrics)
                                            <a style="margin-top: 19%;" href="{!! $category->id_lyrics !!}" download="" ><i class="fas fa-file"></i></a>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ms_lyrics')}}</th>
                                        <td>@if($category->ms_lyrics)
                                            <a style="margin-top: 19%;" href="{!! $category->ms_lyrics !!}" download="" ><i class="fas fa-file"></i></a>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.tr_lyrics')}}</th>
                                        <td>@if($category->tr_lyrics)
                                            <a style="margin-top: 19%;" href="{!! $category->tr_lyrics !!}" download="" ><i class="fas fa-file"></i></a>
                                            @endif
                                        </td>
                                    </tr> -->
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

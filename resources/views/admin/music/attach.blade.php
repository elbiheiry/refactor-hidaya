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
                    <a href="">{{ \Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }}</a>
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
                {{Form::open(array('url' => 'admin/station/'.$station_id.'/link-file/'.$id,'files'=>true, 'class'=>'upload_submit'))}}
                <div class="row">
                    <div class="col-md-6 col-lg-6">
                        <div class="card">
                            <div class="card-body">
                                

                                <label for="genre" class="control-label label-custom required">{!! trans('admin_lang.playlist') !!}*</label>
                                <div class="form-group @if ($errors->has('genre')) has-error @endif">
                                    @foreach($playlists as $playlist)
                                    <div class="form-group ">
                                        <input class="checkbox-inline" value="{{$playlist->id}}" name="playlist[]" type="checkbox" {{(in_array($playlist->id,$linked))?"checked":""}} > {{$playlist->name}}
                                    </div>
                                    @endforeach
                                    
                                </div>
                            </div>
                            <div class="card-action">
                                <button type="submit" class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                                <a href=""><button type="button" class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
                            </div>   
                        </div>
                    </div>
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>
</div>
@endsection

@extends('frontend.layouts.app')

@section('content')

<style type="text/css">
    .nav-tabs li a{
        color: #333;
        border-radius: 20px;
    }
    .nav-tabs li.active a, .nav-tabs li.active a:focus{
        background-color: #f16e20;
        color: #fff;
    }
    .video_cls{
        margin: auto;
    object-fit: cover;
    width: 100%;
    }
        
</style>

<div class="banner">
    @if($data['activity']->media_type=="IMAGE")
    <img id="img-responsive" onerror="this.src='{{url('public/frontend/img/a.jpg')}}'" src="{{ isset($data['activity']) && $data['activity']->media!=''?$data['activity']->media:url('public/frontend/img/a.jpg')}}">
    @else
    <video  height="280" controls class="video_cls">
        <source src="{{$data['activity']->media}}" type="video/mp4">
        Your browser does not support the video tag.
    </video>
    @endif
</div>
<div class="container">
    <div class="row">
        <div class="col-sm-12">
            <h4 class="title ">{!! isset($data['activity']->category_name)?ucfirst($data['activity']->category_name):''!!}</h4>
            <h2 class="title heading-title">
                {!! isset($data['activity']->title)?ucfirst($data['activity']->title):''!!}
            </h2>
        </div>

        @if(isset($data['activity']->ativites_schedule))
        <div class="container">
            <ul class="nav nav-tabs address-list datelist">
                @forelse($data['activity']->ativites_schedule as $key=> $schedule)
                <li @if($key==0) class="active" @endif><a data-toggle="tab" href="#tab{{$key}}">{{ isset($schedule->date)? date('d/m/Y',strtotime($schedule->date)):''}}</a></li>
                @empty
                @endforelse
            </ul>
            <div class="tab-content">
                @forelse($data['activity']->ativites_schedule as $key=> $schedule)
                <div id="tab{{$key}}" class="tab-pane fade in @if($key==0) active @endif">
                    <ul class="address-list">
                        <li><i class="fa fa-calendar"></i>
                            <span>{{ isset($schedule->date)? date('d/m/Y',strtotime($schedule->date)):''}}</span>
                            <span>{{ isset($schedule->start_time)? date('g:i a',strtotime($schedule->start_time)):''}} - {{ isset($schedule->end_time)? date('g:i a',strtotime($schedule->end_time)):''}}</span>
                            <span>({{ isset($schedule->date)? date('D',strtotime($schedule->date)):''}})</span>
                        </li>
                    </ul>
                </div>
                @empty
                @endforelse
            </div>
        </div>
        @endif
        <div class="col-sm-12">
            <ul class="address-list">
                <li><i class="fa fa-map-marker"></i>
                    {!! isset($data['activity']->location)?ucfirst($data['activity']->location):''!!}
                </li>
            </ul>
        </div>

        <div class="col-sm-12">
            <p>{!! isset($data['activity']->description)?nl2br($data['activity']->description):'' !!}</p>

        </div>
        @if(isset($data['activity']->gallery) && count($data['activity']->gallery)>0)
        <div class="col-sm-12">
            <ul class="gallary list-inline">
                <p>Gallery</p>
                @forelse($data['activity']->gallery as $gallery)
                @if($gallery['media_type']=="IMAGE")
                <img id="v_icon_img" onerror="this.src='{{getDefaultImage()}}'" src="{{ isset($gallery) && $gallery['url']!=''?$gallery['url']:getDefaultImage()}}" width="200px">

                @else
                <video width="320" height="240" controls>
                    <source src="{{$gallery['url']}}" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                @endif
                @empty
                @endforelse

            </ul>
        </div>
        @endif
    </div>
</div>
@endsection

@extends('layouts.app')

@section('content')
    <script src="{{ asset('public/admintheme/dist/js/jquery-2.2.3.min.js') }}"></script>
<!-- <div class="row text-center" style="padding: 15px;">
    <h2>We are available here!</h2>
    <div class="" style="margin-top: 50px">
        <a class="ituneimg" href="https://itunes.apple.com/app/id1437604943"><img style="margin-bottom: 30px;" src="{{url('public/img/itune.png')}}" width="300px" height="89px"></a>
   
        <a class="playstoreimg" href="http://play.google.com/store/apps/details?id=com.campus360"><img src="{{url('public/img/playstore.png')}}" width="300px"></a>
    </div>
</div>-->

<script>

    console.log("navigator.userAgent", navigator.userAgent);
    if (navigator.userAgent.toLowerCase().indexOf("android") > -1) {
        
        $(".playstoreimg").show();
        $(".ituneimg").hide();
        
        window.location.href = "campus360://com.campus360/{{ app('request')->input('id') }}/{{ app('request')->input('type') }}";
        setTimeout(function () {
            window.location.href = 'http://play.google.com/store/apps/details?id=com.campus360';
        }, 2000);
    }
    if (navigator.userAgent.toLowerCase().indexOf("iphone") > -1 || navigator.userAgent.toLowerCase().indexOf("ipad") > -1) {
        
        $(".playstoreimg").hide();
        $(".ituneimg").show();
        
        window.location.href = "campus360://http://45.33.14.25/campus360/deep-linking?id={{ app('request')->input('id') }}&type={{ app('request')->input('type') }}";
        setTimeout(function () {
            window.location.replace("https://itunes.apple.com/app/id1437604943");
        }, 2000);
    }

</script>
@endsection

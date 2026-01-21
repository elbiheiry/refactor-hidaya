@extends('layouts.app')
@section('content')
<style>
    .radio-sectoin input {
        position: absolute;
        left: 15px;
        opacity: 0;
        transform: scale(1.5);
        right: 12px;
        top: 4px;
        z-index: 1111;
        position: absolute;
        z-index: 999;
        left: 4px;
        top: 4px;
        opacity: 0;

    }

    .radio-sectoin{
        padding: 0px;
    }

    .radio-sectoin  {
        position: relative;
        list-style: none;
        padding-left: 35px;
    }
    .radio-sectoin   span {
        width: 21px;
        height: 21px;
        border: 1px solid #1572e8!important;
        position: relative;
        display: inline-block;
        top: 4px;
        position: absolute;
        left: 4px;
        top: 0px;
        opacity: 1;
    }
    .radio-sectoin  span:before {
        width: 8px;
        height: 8px;
        content: "";
        position: absolute;
        background-color: #1572e8;
        border-radius: 50%;
        opacity: 0;
        top: 5px;
        right: 0px;
        left: 5px;
    }
    .radio-sectoin input:checked + span:before {
        opacity: 1;
        z-index: 12;
    }


</style>

<div class="wrapper wrapper-login">
    <div class="container container-login animated fadeIn">
        <div class="flash-message">
            @foreach (['danger', 'warning', 'success', 'info'] as $msg)
                @if(Session::has('alert-' . $msg))
                    <p class="alert alert-{{ $msg }}">{!! Session::get('alert-' . $msg) !!}
                        <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                    </p>
                @endif
            @endforeach
        </div>
        <h3 class="text-center">Sign In To Admin</h3>
        <form class="" method="POST" action="{{ route('admin.login.post') }}">
            {{ csrf_field() }}
            <div class="login-form">
                <div class="form-group form-floating-label {{ $errors->has('email') ? ' has-error' : '' }}">
                    <label for="username" class="">Email</label>
                    <input id="email" type="text" class="form-control input-border-bottom" name="email"  value="{{ old('email') }}" placeholder="Enter the email" required autofocus>
                    @if ($errors->has('email'))<span class="help-block"><strong>{{ $errors->first('email') }}</strong></span>@endif

                </div>
                <div class="form-group form-floating-label {{ $errors->has('password') ? ' has-error' : '' }}">
                    <label for="password" class="">Password</label>
                    <input id="password" name="password" type="password" class="form-control input-border-bottom" placeholder="Enter the password" required>

                    <div class="show-password">
                        <i class="icon-eye"></i>
                    </div>
                    @if ($errors->has('password'))<span class="help-block"><strong>{{ $errors->first('password') }}</strong></span>@endif
                </div>
                <div class="row form-sub m-0">
                    
                    <a class="link float-right" href="{{ route('password.request') }}">
                        Forgot Your Password?
                    </a>
                </div>
                <div class="form-action mb-3">
                    <button type="submit" class="btn btn-primary btn-rounded btn-login">Sign In</button>
                </div>
            </div>
        </form>
    </div>

</div>
@endsection

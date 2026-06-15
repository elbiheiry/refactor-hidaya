@extends('layouts.app')
@section('content')

<div class="wrapper wrapper-login">
    <div class="flash-message">

    </div>
    <div class="container container-login animated fadeIn">
        @if (session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
        @endif
        @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
        @endif
        <h3 class="text-center">Reset Password</h3>
        <form class="" method="POST" action="{{ route('password.email') }}">
            {{ csrf_field() }}
            <div class="login-form">
                <div class="form-group form-floating-label {{ $errors->has('phone_number') ? ' has-error' : '' }}">
                    <label for="phone_number" class="">Phone Number</label>
                    <input id="phone_number" type="text" class="form-control input-border-bottom" name="phone_number" value="{{ old('phone_number', $phone_number ?? '') }}" required autofocus>
                    @if ($errors->has('phone_number'))<span class="help-block"><strong>{{ $errors->first('phone_number') }}</strong></span>@endif
                </div>



                <div class="form-action mb-3">
                    <button type="submit" class="btn btn-primary btn-rounded btn-login"> Password Reset</button>
                    <a class="btn btn-primary btn-rounded btn-login" href="{{ url('/login') }}">Login</a>
                </div>
            </div>
        </form>
    </div>

</div>
@endsection

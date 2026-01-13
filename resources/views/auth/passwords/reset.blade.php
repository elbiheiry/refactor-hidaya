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

        <h3 class="text-center">Reset Passwords</h3>
        <form class="form-horizontal" method="POST" action="{{ route('password.request') }}">
            {{ csrf_field() }}

            <input type="hidden" name="token" value="{{ $token }}">

            <div class="form-group{{ $errors->has('email') ? ' has-error' : '' }}" style="display:none">
                <label for="email" class="">E-Mail Address</label>
                <div class="col-md-6">
                    <input id="email" type="email" class="form-control" name="email" value="{{ $email }}" required>

                    @if ($errors->has('email'))
                    <span class="help-block">
                        <strong>{{ $errors->first('email') }}</strong>
                    </span>
                    @endif
                </div>
            </div>
            <div class="login-form">

                <div class="form-group form-floating-label {{ $errors->has('password') ? ' has-error' : '' }}">
                    <input id="password" type="password" class="form-control input-border-bottom" name="password" required autofocus>
                    <label for="password" class="placeholder">Password <span class="glyphicon glyphicon-info-sign" title="The password should contain at least 1 letter and 1  number."></span> </label>
                    @if ($errors->has('password'))
                    <span class="error">{{ $errors->first('password') }}</span>
                    @endif
                </div>


                <div class="form-group form-floating-label{{ $errors->has('password_confirmation') ? ' has-error' : '' }}">
                    <input id="password-confirm" type="password" class="form-control input-border-bottom" name="password_confirmation" required autofocus>
                    <label for="password-confirm" class="placeholder">Confirm Password</label>
                    @if ($errors->has('password_confirmation'))
                    <span class="error">{{ $errors->first('password_confirmation') }}</span>
                    @endif
                </div>
            </div>





            <div class="form-action mb-3">
                <button type="submit" class="btn btn-primary btn-rounded btn-login">Password Reset</button>
            </div>
    </div>
</form>
</div>

@endsection

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    @yield('styles')
    {{ Html::style('public/css/app.css') }}
    {{ Html::style('public/css/style.css') }}
    {{ Html::style('public/css/jquery-ui.min.css') }}
    {{ Html::style('public/frontend/css/bootstrap.min.css') }}
    {{ Html::style('public/frontend/css/style.css') }}
    {{ Html::style('public/frontend/fonts/font.css') }}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="https://fonts.googleapis.com/css?family=Quicksand" rel="stylesheet">
    <body>
</head>
<body>
    <div id="app">
        <header>
        
            <?php /*  @include('frontend.partials.header')*/?>
        </header>
    @yield('content')
</div>
<footer>
<!--<div class="pull-right">{!! copyright() !!}</div>-->
    
</footer>
<!-- Scripts -->
{{ Html::script('public/js/jquery-3.2.1.min.js') }}
{{ Html::script('public/js/jquery-ui.min.js') }}
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
@yield('scripts')

</body>
</html>

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <meta content='width=device-width, initial-scale=1.0, shrink-to-fit=no' name='viewport' />
    <style>
    article, aside, details, figcaption, figure, footer, header, hgroup, main, menu, nav, section, summary {display: none;}
    body{background: #fff; color: #f131313ff;}
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('public/images/favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <style type="text/css">
        .table td, .table th{
            padding: 3px;
        }
        .table{font-size: 9px;}
        p{display: block; width: 100%; text-align: center;margin-bottom: 2px;}
    </style>
</head>
<body>
<div class="container">
    <div class="row" style="background: #5B0000;padding-left: 10px;margin-bottom: 2px; color: #fff; justify-content:center;font-size: 10px;">
        <img src="{{ asset('assets/img/logo.png') }}" alt="navbar brand" class="navbar-brand" width="115px;">
        <p style="font-weight:bold;font-size: 15px;">{{$title}}</p><br>
        <p style="font-weight:bold;">{{$city}}, {{$country}}</p><br>
        <p>Prayer times are calculated accordingly to your settings in the HIDAYA App. Please review your settings and refer to your local Mosque for verification.</p>
    </div>
    <div class="row">
        @if(!empty($data))
        <table class="table table-striped">
            <thead>
                <th>Date</th>
                <th>Fajr</th>
                <th>Sunrise</th>
                <th>Dhuhr</th>
                <th>Asr</th>
                <th>Maghrib</th>
                <th>Isha'a</th>
            </thead>
            <tbody>
                @foreach($data as $item)
                <tr>
                    <td>{{$item->date->readable}}</td>
                    <td>{{$item->timings->Fajr}}</td>
                    <td>{{$item->timings->Sunrise}}</td>
                    <td>{{$item->timings->Dhuhr}}</td>
                    <td>{{$item->timings->Asr}}</td>
                    <td>{{$item->timings->Maghrib}}</td>
                    <td>{{$item->timings->Isha}}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <div class="col-md-12 text-center">
            <h4>{{$message}}</h4>
        </div>
        @endif
    </div>
</div>
</body>
</html>
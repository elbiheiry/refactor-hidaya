@extends('admin.layouts.layout')
@section('content')
    <div class="content">
        <div class="page-inner">
            <h4 class="page-title">{{ Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }} </h4>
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
                        <a
                            href="{!! routeUser($pagePath . '.index') !!}">{{ Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }}</a>
                    </li>
                    <li class="separator">
                        <i class="flaticon-right-arrow"></i>
                    </li>
                    <li class="nav-item">
                        <a href="#">{{ trans('admin_lang.view') . ' ' . trans('admin_lang.' . $langPath) }}</a>
                    </li>
                </ul>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered">
                                    <tbody>
                                        @foreach ($locales as $index => $locale)
                                            <tr>
                                                <th style="{{ $index == 0 ? 'width:30%' : '' }}">
                                                    {{ __('admin_lang.' . $locale . '_title') }}</th>
                                                <td style="{{ $index == 0 ? 'width:70%' : '' }}">
                                                    {{ $category->translate($locale)->title ?? '' }}</td>
                                            </tr>
                                        @endforeach
                                        <tr>
                                            <th style="width:30%">GCC {{ __('admin_lang.amount') }}</th>
                                            <td style="width:70%">{!! $category->gcc_amount !!}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">Egypt {{ __('admin_lang.amount') }}</th>
                                            <td style="width:70%">{!! $category->egypt_amount !!}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">Other {{ __('admin_lang.amount') }}</th>
                                            <td style="width:70%">{!! $category->other_amount !!}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ __('admin_lang.discount') }}</th>
                                            <td style="width:70%">{!! $category->discount !!}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ __('admin_lang.validity') }}</th>
                                            <td style="width:70%">{!! $category->validity !!}</td>
                                        </tr>
                                        @foreach ($locales as $index => $locale)
                                            <tr>
                                                <th>
                                                    {{ __('admin_lang.' . $locale . '_description') }}</th>
                                                <td>
                                                    {!! $category->translate($locale)->description ?? '' !!}</td>
                                            </tr>
                                        @endforeach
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

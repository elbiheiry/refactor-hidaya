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
                                        @foreach ($locales as $index => $locale)
                                            <tr>
                                                <th>
                                                    {{ __('admin_lang.' . $locale . '_description') }}</th>
                                                <td>
                                                    {{ $category->translate($locale)->description ?? '' }}</td>
                                            </tr>
                                        @endforeach
                                        <tr>
                                            <th>{{ __('admin_lang.is_favourite') }}</th>
                                            <td>{!! $category->is_favourite ? 'Yes' : 'No' !!}</td>
                                        </tr>
                                        <tr>
                                            <th>{{ __('admin_lang.image') }}</th>
                                            <td><img src="{!! $category->image !!}" width="100 px"></td>
                                        </tr>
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

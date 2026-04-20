@extends('admin.layouts.layout')
@section('content')
    <div class="content">
        <div class="page-inner">
            <h4 class="page-title">{{ Illuminate\Support\Str::plural(trans("admin_lang.{$langPath}")) }} </h4>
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
                            href="{!! routeUser($pagePath . '.index', [$playlist->station_id]) !!}">{{ Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }}</a>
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
                                                <th style="{{ $index == 0 ? 'width:30%' : '' }}">{{ __('admin_lang.' . $locale . '_title') }}</th>
                                                <td style="{{ $index == 0 ? 'width:70%' : '' }}">{{ $playlist->translate($locale)?->title }}</td>
                                            </tr>
                                        @endforeach
                                        <tr>
                                            <th>{{ __('admin_lang.day') }}</th>
                                            <td>{!! @$week_days[$playlist['day']] !!}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ __('admin_lang.time_slot') }}</th>
                                            <td style="width:70%">{{ $time_slots[$playlist->time_slot_id] }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ __('admin_lang.module') }}</th>
                                            <td style="width:70%">{{ ucwords(strtolower($playlist->module)) }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ __('admin_lang.reciter') }}</th>
                                            <td style="width:70%">{{ $playlist->reciter?->translate('en')?->title }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ __('admin_lang.songs') }}</th>
                                            <td style="width:70%">
                                                @foreach ($playlist->audio as $song)
                                                    @php
                                                        $audio = $song?->audio;
                                                        $audioTitle = method_exists($audio, 'translate')
                                                            ? ($audio?->translate('en')?->title ?? $audio?->title)
                                                            : ($audio?->chapter?->translate('en')?->title ?? $audio?->verse?->translate('en')?->title ?? $audio?->title);
                                                    @endphp
                                                    {{ $audioTitle ?? '-' }}<br />
                                                @endforeach
                                            </td>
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

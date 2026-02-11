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
                                                    {{ __('admin_lang.' . $locale . '_question') }}</th>
                                                <td style="{{ $index == 0 ? 'width:70%' : '' }}">
                                                    {{ $category->translate($locale)->question ?? '' }}</td>
                                            </tr>
                                        @endforeach
                                        <tr>
                                            <th style="width:30%">{{ __('admin_lang.answer') }}</th>
                                            <td style="width:70%">{{ $category->answer }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ __('admin_lang.quiz') }}</th>
                                            <td style="width:70%">{!! $category->quiz->translate('en')->title ?? '' !!}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:30%">{{ __('admin_lang.type') }}</th>
                                            <td style="width:70%">{!! $que_types[$category->type] !!}
                                                @if ($category->type == 'AUDIO')
                                                    @php $fileExt = \File::extension($category->file); @endphp
                                                    <audio controls>
                                                        <source src="{!! $category->file !!}"
                                                            type="audio/{{ $fileExt }}">
                                                        Your browser does not support the audio element.
                                                    </audio>
                                                @endif
                                            </td>
                                        </tr>
                                        @foreach ($locales as $locale)
                                            <tr>
                                                <th>{{ __('admin_lang.' . $locale . '_option1') }}</th>
                                                <td>{!! $category->translate($locale)->option1 ?? '' !!} </td>
                                            </tr>
                                            <tr>
                                                <th>{{ __('admin_lang.' . $locale . '_option2') }}</th>
                                                <td>{!! $category->translate($locale)->option2 ?? '' !!} </td>
                                            </tr>
                                            <tr>
                                                <th>{{ __('admin_lang.' . $locale . '_option3') }}</th>
                                                <td>{!! $category->translate($locale)->option3 ?? '' !!} </td>
                                            </tr>
                                            <tr>
                                                <th>{{ __('admin_lang.' . $locale . '_option4') }}</th>
                                                <td>{!! $category->translate($locale)->option4 ?? '' !!} </td>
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

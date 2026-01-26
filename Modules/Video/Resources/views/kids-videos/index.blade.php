@extends('admin.layouts.layout')
@section('content')
    <div class="content">
        <div class="page-inner">
            <div class="content-header1">
                @include('admin.partials.errors')
            </div>
            <h4 class="page-title">{{ \Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }}</h4>
            <div class="page-header">
                <ul class="breadcrumbs">
                    <li class="nav-home">
                        <a href="{{ routeUser('dashboard') }}">
                            <i class="flaticon-home"></i>
                        </a>
                    </li>
                    <li class="separator">
                        <i class="flaticon-right-arrow"></i>
                    </li>
                    <li class="nav-item">
                        <a href="#">{{ \Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }}</a>
                    </li>
                </ul>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                @if (Auth::user()->role_id == 1)
                                    <a href="{{ routeUser($pagePath . '.create') }}"><button
                                            class="btn btn-primary btn-round ml-auto" data-toggle="modal"
                                            data-target="#addRowModal">
                                            <i class="fas fa-plus"></i>
                                            {{ trans('admin_lang.add') . ' ' . trans('admin_lang.' . $langPath) }}
                                        </button>
                                    </a>
                                @endif
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="basic-datatables" class="display table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>{{ trans('admin_lang.title') }}</th>
                                            <th class="action">{{ trans('admin_lang.image') }}</th>
                                            <th>{!! trans('admin_lang.created_at') !!}</th>
                                            <th class="action">{{ trans('admin_lang.status') }}</th>
                                            <th class="action">{{ trans('admin_lang.action') }}</th>
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr>
                                            <th>#</th>
                                            <th>{{ trans('admin_lang.title') }}</th>
                                            <th>{{ trans('admin_lang.image') }}</th>
                                            <th>{!! trans('admin_lang.created_at') !!}</th>
                                            <th>{{ trans('admin_lang.status') }}</th>
                                            <th>{{ trans('admin_lang.action') }}</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script type="text/javascript">
        var tables = $('#basic-datatables').DataTable({
            "bProcessing": true,
            "serverSide": true,
            "pageLength": 10,
            "order": [
                [0, "desc"]
            ],
            "ajax": {
                url: "{{ routeUser($pagePath . '.index') }}",
                error: function() {
                    alert("{{ trans('admin_lang.something_went_wrong') }}");
                }
            },
            "aoColumns": [{
                    mData: 'DT_RowId'
                },
                {
                    mData: 'title'
                },
                {
                    mData: 'image'
                },
                {
                    mData: 'created_at'
                },
                {
                    mData: 'status'
                },
                {
                    mData: 'actions'
                }
            ],
            language: {
                searchPlaceholder: "Search"
            },
            "aoColumnDefs": [{
                "bSortable": false,
                "aTargets": ['action']
            }],
            "fnDrawCallback": function() {

            },
        });
    </script>
@endsection

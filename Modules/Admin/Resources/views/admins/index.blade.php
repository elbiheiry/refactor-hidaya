@extends('admin.layouts.layout')
@section('content')
    <div class="content">
        <div class="page-inner">
            <h4 class="page-title">{{ \Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }}</h4>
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
                        <a href="#">{{ \Illuminate\Support\Str::plural(trans('admin_lang.' . $langPath)) }}</a>
                    </li>
                </ul>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                @can('create-admin')
                                <a href="{{routeUser($pagePath.'.create')}}"><button class="btn btn-primary btn-round ml-auto" data-toggle="modal" data-target="#addRowModal">
                                    <i class="fas fa-plus"></i>  {{  trans('admin_lang.add').' '.trans('admin_lang.'.$langPath) }}
                                    </button>
                                </a>
                                @endcan
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="basic-datatables" class="display table table-striped table-hover dataTable">
                                    <thead>
                                        <tr>
                                            <th style="width: 5%">#</th>
                                            <th style="width: 20%">{{ trans('admin_lang.name') }}</th>
                                            <th style="width: 20%">{{ trans('admin_lang.email') }}</th>
                                            <th style="width: 15%">{{ trans('admin_lang.username') }}</th>
                                            <th style="width: 15%">{{ trans('admin_lang.role') }}</th>
                                            <th style="width: 10%">{{ trans('admin_lang.created_at') }}</th>
                                            <th style="width: 5%">{{ trans('admin_lang.status') }}</th>
                                            <th style="width: 10%">{{ trans('admin_lang.actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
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
    <script>
        var url = '{!! routeUser($pagePath . '.index') !!}';
        var table = $('#basic-datatables').DataTable({
            processing: true,
            serverSide: true,
            ajax: url,
            columns: [{
                    data: 'DT_RowId',
                    name: 'DT_RowId',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'name',
                    name: 'name'
                },
                {
                    data: 'email',
                    name: 'email'
                },
                {
                    data: 'username',
                    name: 'username'
                },
                {
                    data: 'role',
                    name: 'role',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'created_at',
                    name: 'created_at'
                },
                {
                    data: 'status',
                    name: 'status',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'actions',
                    name: 'actions',
                    orderable: false,
                    searchable: false
                },
            ],
            columnDefs: [{
                targets: [0, 7],
                orderable: false,
            }],
        });

        function changeStatus(e) {
            var status = (e.checked ? 1 : 0);
            $.ajax({
                type: "GET",
                dataType: "json",
                url: '{!! routeUser($pagePath . '.status') !!}',
                data: {
                    'status': status,
                    'id': e.value
                },
                success: function(data) {
                    showNotification(data.label, data.msg, data.status);
                }
            });
        }
    </script>
@endsection

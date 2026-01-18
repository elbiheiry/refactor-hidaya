@extends('admin.layouts.layout')
@section('content')

    <div class="content">
        
        <div class="page-inner">
                <div class="content-header1">
                @include('admin.partials.errors')
                </div>
            <h4 class="page-title">{{ \Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }}</h4>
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
                        <a href="#">{{ \Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }}</a>
                    </li>
                    
                </ul>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                         <div class="card-header">
                            <div class="d-flex align-items-center">                                
                                <a href="{{routeUser($pagePath.'.create')}}"><button class="btn btn-primary btn-round ml-auto" data-toggle="modal" data-target="#addRowModal">
                                    <i class="fas fa-plus"></i>  {{  trans('admin_lang.add').' '.trans('admin_lang.'.$langPath) }}
                                    </button>
                                </a>
                            </div>
                        </div>    
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="basic-datatables" class="display table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>{{ trans("admin_lang.name") }}</th>
                                            <th>{{ trans("admin_lang.country") }}</th>
                                            <th class="action">{!! trans("admin_lang.region") !!}</th>
                                            <th class="action">{{ trans("admin_lang.status") }}</th>
                                            <th class="action">{{ trans("admin_lang.action") }}</th>
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr>
                                            <th>#</th>
                                            <th>{{ trans("admin_lang.name") }}</th>
                                            <th>{{ trans("admin_lang.country") }}</th>
                                            <th>{!! trans("admin_lang.region") !!}</th>
                                            <th>{{ trans("admin_lang.status") }}</th>
                                            <th>{{ trans("admin_lang.action") }}</th>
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
            "order": [[0, "desc"]],
            "ajax": {
                url: "{{ routeUser($pagePath.'.index',['type'=>$langPath    ]) }}",
                data: function (d) {
                    return $.extend({}, d, {
                        "role_id": $('.role_id').val(),
                    });
                },
                error: function () {
                    alert("{{trans('admin_lang.something_went_wrong')}}");
                }
            },
            "aoColumns": [
                {mData: 'DT_RowId'},
                {mData: 'name'},
                {mData: 'country'},
                {mData: 'region'},
                {mData: 'status'},
                {mData: 'actions'}
            ],
            language: {
                    searchPlaceholder: "Search"
            }, 
            "aoColumnDefs": [
                {"bSortable": false, "aTargets": ['action']}
            ],
        });

    $(document).on('click', '.delete-cat', function () {
        $('#globalModal').modal('show');
        var msg = $(this).attr('data-msg');
        var label = $(this).attr('data-label');
        var route = $(this).attr('data-route');
        var base_url = $(this).attr('data-base_url');

        $('#modal_message').html(msg);
        $('#modal_title').html(label);
        $('#delete_yes').attr('data-yes', route);
        $('#delete_yes').attr('data-base', base_url);

    });

    $(document).on('click', '#delete_yes', function () {
        var route = $(this).attr('data-yes');
        var base_url = $(this).attr('data-base');
        $.ajax({
            url: route,
            type: "post",
            data: {'_token': '{{csrf_token()}}'},
            success: function (response) {
                tables.ajax.reload();
                $('#globalModal').modal('hide');
                showNotification(response.label, response.msg, response.status);
            },
            error: function (jqXHR, textStatus, errorThrown) {
                console.log(textStatus, errorThrown);
            }
        });

    });

    $(document).on('click', '.changeStatus', function () {
        var id = $(this).attr('data-id');
        var status = $(this).attr('data-value');
        $.ajax({
            url: "{{ routeUser($pagePath.'.status') }}",
            type: "get",
            data: {'id': id, status: status},
            success: function (response) {
                tables.ajax.reload();
                showNotification(response.label, response.msg, response.status);
            },
            error: function (jqXHR, textStatus, errorThrown) {
                console.log(textStatus, errorThrown);
            }
        });

    });
</script>

@endsection

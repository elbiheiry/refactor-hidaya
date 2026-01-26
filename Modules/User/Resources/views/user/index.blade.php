@extends('admin.layouts.layout')
@section('content')
<div class="content">
    <div class="page-inner">       
        <h4 class="page-title">{{ Illuminate\Support\Str::plural(trans('admin_lang.'.$typePath)) }}</h4>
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
                    <a href="#">{{ Illuminate\Support\Str::plural(trans('admin_lang.'.$typePath)) }}</a>
                </li>
            </ul>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                	@if(0 && Auth::user()->role_id==1)
                    <div class="card-header">
                        <div class="d-flex align-items-center">                                
                            <a href="{{routeUser('user.create')}}">
                            	<button class="btn btn-primary btn-round ml-auto" data-toggle="modal" data-target="#addRowModal">
                                    <i class="fas fa-plus"> </i> &nbsp; {{  trans('admin_lang.add').' '.trans('admin_lang.user') }}
                                </button>
                            </a>
                        </div>
                    </div>    
                    @endif
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="basic-datatables" class="display table table-striped table-hover">
                                <thead>

                                    <tr>
                                        <th>#</th>
                                        <th>{{ trans("admin_lang.name") }}</th>
                                        <th class="action">{{ trans("admin_lang.email") }}</th>
                                        <th class="action">{{ trans("admin_lang.phone_number") }}</th>
                                        <th class="action">{{ trans("admin_lang.type") }}</th>
                                        <th>{!! trans("admin_lang.created_at") !!}</th>
                                        <th class="action">{{ trans("admin_lang.status") }}</th>
                                        <th class="action">{{ trans("admin_lang.action") }}</th>
                                    </tr>
                                </thead>
                                <tfoot>
                                    <tr>
                                        <th>#</th>
                                        <th>{{ trans("admin_lang.name") }}</th>
                                        <th>{{ trans("admin_lang.email") }}</th>
                                        <th>{{ trans("admin_lang.phone_number") }}</th> 
                                        <th>{{ trans("admin_lang.type") }}</th> 
                                        <th>{!! trans("admin_lang.created_at") !!}</th>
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
    $(document).ready(function () {
        var tables = $('#basic-datatables').DataTable({
            "bProcessing": true,
            "serverSide": true,
            "pageLength": 10,
            "order": [[0, "desc"]],
            "ajax": {
                url: "{{ routeUser('user.index',['type'=>$typePath]) }}",
                error: function () {
                    alert("{{trans('admin_lang.something_went_wrong')}}");
                }
            },
             "aoColumns": [
                {mData: 'DT_RowId'},
                {mData: 'name'},
                {mData: 'email'},
                {mData: 'phone_number'},
                {mData: 'type'},
                {mData: 'created_at'},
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
    });
    /*
    $('.filter').click(function (e) {
            tables.ajax.reload();
        });*/
</script>
@endsection

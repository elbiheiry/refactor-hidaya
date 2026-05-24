@extends('admin.layouts.layout')
@section('content')
<div class="content">
    <div class="page-inner">
        <h4 class="page-title">{{ Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }} </h4>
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
                    <a href="{!! routeUser($pagePath.'.index') !!}">{{ Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }}</a>
                </li>
                <li class="separator">
                    <i class="flaticon-right-arrow"></i>
                </li>
                <li class="nav-item">
                    <a href="#">{{ trans('admin_lang.view').' '.trans('admin_lang.'.$langPath) }}</a>
                </li>
            </ul>
        </div>
        <div class="row">
            <div class="col-md-12">
            	<div class="card">
                	<div class="card-body">
                		<div class="table-responsive">
                            <table class="table table-striped table-bordered" >
                               <tbody>
                                    <tr>
                                        <th>{{__('admin_lang.user_name')}}</th>
                                        <td>{{ optional($category->user)->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.image')}}</th>
                                        <td><img src="{!! $category->image !!}" width="100 px"></td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.video')}}</th>
                                        <td>
                                            <video width="320" height="240" controls>
                                                <source src="{!! $category->video !!}">
                                              Your browser does not support the video tag.
                                              </video>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.description')}}</th>
                                        <td>{!! $category->description !!}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <h2>Comments</h2>
                            <table id="basic-datatables" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th class="action">{{ trans("admin_lang.user_name") }}</th>
                                        <th class="action">{{ trans("admin_lang.comment") }}</th>
                                        <th>{!! trans("admin_lang.created_at") !!}</th>
                                        <th class="action">{{ trans("admin_lang.action") }}</th>
                                    </tr>
                                </thead>
                                <tfoot>
                                    <tr>
                                        <th>#</th>
                                        <th>{{ trans("admin_lang.user_name") }}</th>
                                        <th>{{ trans("admin_lang.comment") }}</th>
                                        <th>{!! trans("admin_lang.created_at") !!}</th>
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
            url: "{{ routeUser($pagePath.'.comments') }}",
            data: function (d) {
                return $.extend({}, d, {
                    "reel_id": '{!! $category->id !!}'
                });
            },
            error: function () {
                alert("{{trans('admin_lang.something_went_wrong')}}");
            }
        },
        "aoColumns": [
            {mData: 'DT_RowId'},
            {mData: 'user_name'},
            {mData: 'comment'},
            {mData: 'created_at'},
            {mData: 'actions'}
        ],
        language: {
                searchPlaceholder: "Search"
        },
        "aoColumnDefs": [
            {"bSortable": false, "aTargets": ['action']}
        ],
        "fnDrawCallback": function() {
        },
    });
</script>
@endsection
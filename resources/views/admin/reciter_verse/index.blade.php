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
                            @if(Auth::user()->role_id==1)
                            <a href="{{routeUser($pagePath.'.create')}}"><button class="btn btn-primary btn-round ml-auto" data-toggle="modal" data-target="#addRowModal">
                                <i class="fas fa-plus"></i>  {{  trans('admin_lang.add').' '.trans('admin_lang.'.$langPath) }}
                                </button>
                            </a>
                            @endif
                        </div>
                    </div>    
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <label for="chapter_id" class="control-label label-custom">{{ trans("admin_lang.chapter") }}</label>
                                <div class="form-group">
                                    {{Form::select('chapter_id',$chapters,null,['class'=>'form-control
                            chapter_id select2','placeholder'=>trans('admin_lang.chapter')])}}
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="reciter_id" class="control-label label-custom">{{ trans("admin_lang.reciter") }}</label>
                                <div class="form-group">
                                    {{Form::select('reciter_id',$reciters,null,['class'=>'form-control
                            reciter_id select2','placeholder'=>trans('admin_lang.reciter')])}}
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="table-responsive">
                            <table id="basic-datatables" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th class="action">{{ trans("admin_lang.chapter") }}</th>
                                        <th class="action">{{ trans("admin_lang.verse") }}</th>
                                        <th class="action">{{ trans("admin_lang.reciter") }}</th>
                                        <th>{!! trans("admin_lang.created_at") !!}</th>
                                        <th class="action">{{ trans("admin_lang.status") }}</th>
                                        <th class="action">{{ trans("admin_lang.action") }}</th>
                                    </tr>
                                </thead>
                                <tfoot>
                                    <tr>
                                        <th>#</th>
                                        <th>{{ trans("admin_lang.chapter") }}</th>
                                        <th>{{ trans("admin_lang.verse") }}</th>
                                        <th>{{ trans("admin_lang.reciter") }}</th>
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
   var tables = $('#basic-datatables').DataTable({
        "bProcessing": true,
        "serverSide": true,
        "pageLength": 10,
        "order": [[0, "desc"]],
        "ajax": {
            url: "{{ routeUser($pagePath.'.index') }}",
            data: function (d) {
                return $.extend({}, d, {
                    "chapter_id": $('.chapter_id').val(),
                    "reciter_id": $('.reciter_id').val(),
                });
            },
            error: function () {
                alert("{{trans('admin_lang.something_went_wrong')}}");
            }
        },
        "aoColumns": [
            {mData: 'DT_RowId'},
            {mData: 'chapter'},
            {mData: 'verse'},
            {mData: 'reciter'},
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
        "fnDrawCallback": function() {
            
        },
    });
</script><script>
$(document).ready(function () {
    $('.chapter_id,.reciter_id').change(function(){
        tables.ajax.reload();
    });
});
</script>
@endsection

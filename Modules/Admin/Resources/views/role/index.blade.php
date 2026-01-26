@extends('admin.layouts.layout')
@section('content')
<div class="content">        
    <div class="page-inner">          
        <h4 class="page-title">{{ trans('admin_lang.'.$langPath) }}</h4>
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
                    <a href="#">{{ trans('admin_lang.'.$langPath) }}</a>
                </li>
            </ul>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center">                                
                            <a href="{{routeUser($pagePath.'.create')}}"><button class="btn btn-primary btn-round ml-auto" data-toggle="modal" data-target="#addRowModal">
                                    <i class="fas fa-plus"></i> &nbsp; {{  trans('admin_lang.add').' '.Illuminate\Support\Str::singular(trans('admin_lang.'.$langPath)) }}
                                </button></a>
                        </div>
                    </div>    
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="basic-datatables" class="display table table-striped table-hover">
                             <thead>
                                <tr>
                                   <th>{{ trans("admin_lang.id") }}</th>
                                   <th>{{ trans('admin_lang.title')}}</th>
                                   <th class="action">{{ trans("admin_lang.action") }}</th>
                                </tr>
                             </thead>
                             <tfoot>
                                <tr>
                                   <th>{{ trans("admin_lang.id") }}</th>
                                   <th>{{ trans('admin_lang.title')}}</th>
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
   "pageLength": 50,
   "order": [[0, "desc"]],
   "ajax": {
       url: "{{ routeUser($pagePath.'.index') }}",
       error: function () {
           alert("{{trans('admin_lang.something_went_wrong')}}");
       }
   },
   "aoColumns": [
       {mData: 'DT_RowId'},
       {mData: 'title'},
       
       {mData: 'actions'}
   ],
   "aoColumnDefs": [
       {"bSortable": false, "aTargets": ['action']}
   ],
   language: {
    searchPlaceholder: "Search by title"
},
});
</script>
@endsection
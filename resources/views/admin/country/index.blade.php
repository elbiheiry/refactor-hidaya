@extends('admin.layouts.layout')
@section('content')

    <div class="content">
        
        <div class="page-inner">
                <div class="content-header1">
                @include('admin.partials.errors')
                </div>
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
                         
                        
                        <div class="card-body">
                        <div class="row">
                        @foreach($country as $datas)
                            <div class="col-md-3">
                                {{ Form::checkbox('country',$datas->id,$datas->status, ['class'=>'country'])}} 
                                {!! $datas->name !!}
                            </div>
                        @endforeach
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
    $(document).ready(function(){
        $(".country").click(function(){
            var id = $(this).val();
            var status = 0;

            if($(this).is(':checked')) 
            {
                var status = 1;
            }
            else
            {
                var status = 0;
            }

            $.ajax({
               
                url: "{{ routeUser('country.updateStatus') }}",
                type: "get",
                data: {id: id,
                    status: status
                        },

                success: function (data) {
                },
            });
            
        });       
    });
</script>

@endsection


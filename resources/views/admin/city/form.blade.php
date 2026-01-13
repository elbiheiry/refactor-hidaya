<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-6 col-lg-6">
        <div class="card">
            <div class="card-header">
                <div class="card-title">{{trans('admin_lang.new').' '.trans('admin_lang.'.$langPath)}}</div>
            </div>
            <div class="card-body">
                <label for="country_id" class="control-label label-custom required">{!! trans('admin_lang.country') !!}*</label>
                <div class="form-group @if ($errors->has('country_id')) has-error @endif">
                    {!! Form::select('country_id',$countries, null,['class'=>'form-control country_id','placeholder'=>trans("admin_lang.select_the_country")])!!}
                    @if ($errors->has('country_id'))<span class="error">{{ $errors->first('country_id') }}</span>@endif
                </div>
                <label for="region_id" class="control-label label-custom required">{!! trans('admin_lang.region') !!}*</label>
                <div class="form-group @if ($errors->has('region_id')) has-error @endif">
                    {!! Form::select('region_id',$regions, null,['class'=>'form-control region_id','placeholder'=>trans("admin_lang.select_the_region")])!!}
                    @if ($errors->has('region_id'))<span class="error">{{ $errors->first('region_id') }}</span>@endif
                </div>
                <label for="title" class="control-label label-custom required">{!! trans('admin_lang.name') !!}*</label>
                <div class="form-group @if ($errors->has('name')) has-error @endif">
                    {!! Form::text('name',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.enter_the_name"))])!!}
                	@if ($errors->has('name'))<span class="error">{{ $errors->first('name') }}</span>@endif
                </div>    

            </div>
            <div class="card-action">
                <button type="submit" class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                <a href="{{ routeUser($pagePath.'.index') }}"><button type="button" class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
            </div>   
        </div>
	</div>
</div>
@section('script')
<script type="text/javascript">
    $(document).on('change', '.country_id', function () {
        var id = $(this).val();
        $.ajax({
            url: "{{ routeUser($pagePath.'.getRegionByCountry') }}",
            type: "get",
            data: {'id': id},
            success: function (response) {
            	$('.region_id').html(response);
            },
            error: function (jqXHR, textStatus, errorThrown) {
                console.log(textStatus, errorThrown);
            }
        });

    });
    $(document).ready(function () {
        $('.form_submit').click(function () {
            validateion({
                country_id: 'required',
                region_id: 'required',
                name: 'required',
            });
            if ($('.upload_submit').valid()) {
                $(".loding_img").show();
                $('.upload_submit').submit();
            }
        });
    });
</script>
@endsection

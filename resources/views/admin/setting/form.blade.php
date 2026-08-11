<div class="card">
	<!-- <div class="card-header">
		<div class="card-title">{{trans('admin_lang.edit').' '.\Illuminate\Support\Str::singular(trans('admin_lang.'.$langPath))}}</div>
	</div> -->
	<div class="card-body">
		<div class="row">
			<div class="col-md-12 col-lg-12">
				<div class="form-group @if ($errors->has('verse_in_group')) has-error @endif">
					<label for="verse_in_group" class="control-label required">{!! trans('admin_lang.verse_in_group') !!}</label>
						{!! Form::text('verse_in_group',Config::get('constants.verse_in_group'),['class'=>'form-control','placeholder'=>(trans("admin_lang.enter_the").' '.trans("admin_lang.verse_in_group"))])!!}
						@if ($errors->has('verse_in_group'))<span class="error">{{ $errors->first('verse_in_group') }}</span>@endif
				</div>
			</div>
			<div class="col-md-12 col-lg-12">
				<div class="form-group @if ($errors->has('repeate_every_verse')) has-error @endif">
					<label for="tax" class="control-label required">{!! trans('admin_lang.repeate_every_verse') !!}</label>
						{!! Form::text('repeate_every_verse',Config::get('constants.repeate_every_verse'),['class'=>'form-control','placeholder'=>(trans("admin_lang.repeate_every_verse"))])!!}
						@if ($errors->has('repeate_every_verse'))<span class="error">{{ $errors->first('repeate_every_verse') }}</span>@endif
				</div>
			</div>

			<div class="col-md-12 col-lg-12">
				<div class="form-group @if ($errors->has('force_update_android')) has-error @endif">
					<label for="tax" class="control-label required">{!! trans('admin_lang.force_update_android') !!}</label>
						{!! Form::text('force_update_android',Config::get('constants.force_update_android'),['class'=>'form-control','placeholder'=>(trans("admin_lang.force_update_android"))])!!}
						@if ($errors->has('force_update_android'))<span class="error">{{ $errors->first('force_update_android') }}</span>@endif
				</div>
			</div>

			<div class="col-md-12 col-lg-12">
				<div class="form-group @if ($errors->has('force_update_ios')) has-error @endif">
					<label for="tax" class="control-label required">{!! trans('admin_lang.force_update_ios') !!}</label>
						{!! Form::text('force_update_ios',Config::get('constants.force_update_ios'),['class'=>'form-control','placeholder'=>(trans("admin_lang.force_update_ios"))])!!}
						@if ($errors->has('force_update_ios'))<span class="error">{{ $errors->first('force_update_ios') }}</span>@endif
				</div>
			</div>

			<div class="col-md-12 col-lg-12">
				<div class="form-group @if ($errors->has('apple_review_ios_version')) has-error @endif">
					<label for="apple_review_ios_version" class="control-label required">{!! trans('admin_lang.apple_review_ios_version') !!}</label>
						{!! Form::text('apple_review_ios_version',Config::get('constants.apple_review_ios_version'),['class'=>'form-control','placeholder'=>(trans("admin_lang.apple_review_ios_version"))])!!}
						@if ($errors->has('apple_review_ios_version'))<span class="error">{{ $errors->first('apple_review_ios_version') }}</span>@endif
				</div>
			</div>

			<div class="col-md-12 col-lg-12">
				<div class="form-group @if ($errors->has('apple_review_ios_version_string')) has-error @endif">
					<label for="apple_review_ios_version_string" class="control-label required">{!! trans('admin_lang.apple_review_ios_version_string') !!}</label>
						{!! Form::text('apple_review_ios_version_string',Config::get('constants.apple_review_ios_version_string'),['class'=>'form-control','placeholder'=>(trans("admin_lang.apple_review_ios_version_string"))])!!}
						@if ($errors->has('apple_review_ios_version_string'))<span class="error">{{ $errors->first('apple_review_ios_version_string') }}</span>@endif
				</div>
			</div>
		</div>
	</div>
	<div class="card-action">
		<button type="submit" class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
		<a href="{{ routeUser($pagePath.'.index') }}">
			<button type="button" class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button>
		<a>
	</div>
</div>
@section('script')
<script type="text/javascript">
$(document).ready(function(){
	$('.form_submit').click(function(){
		$(".upload_submit").validate({
  			highlight: function(element) {
  				$(element).closest('.form-group').addClass('has-error');
      		},
          	unhighlight: function(element) {
              $(element).closest('.form-group').removeClass('has-error');
          	},
          	rules: {
            	title: {
                    required: true,
                    maxlength: 50,
                },
          	},
          	messages: {
           		title: {
                    required: "Please enter tax",
                    maxlength: "You can not enter more than 50 characters.",
                },
          	}
    	});
        if ($('.upload_submit').valid()) {
            $('.upload_submit').submit();
        }
	});
});
</script>
<style>
.upload_submit label.error { width: auto; display: inline; font-weight: 500;}
</style>
@endsection

<?php 
use App\Models\Method;
?>
<link rel="stylesheet" href="{{ asset('public/admintheme/dist/css/form_custom.css')}}">
<div class="row">
   <div class="col-sm-12">
      <div class="bg box box-default">
        <div class="row">
            <div class="col-xs-12 col-sm-12 col-md-12">
                <div class="form-group @if ($errors->has('name')) has-error @endif">
                    <label for="name" class="control-label required">{{ trans('admin_lang.name') }}</label>
                    {{ Form::text('name',null,['class'=>'form-control','id'=>'title','placeholder'=>trans("admin_lang.name")])}}
                     @if ($errors->has('name'))<span class="error">{{ $errors->first('name') }}</span>@endif
                 </div>
            </div>
            <div class="col-xs-12 col-sm-12 col-md-12">
                <div class="form-group">
                    <strong>Permission:</strong>
                     @if ($errors->has('permission'))<span class="error">{{ $errors->first('permission') }}</span>@endif
                    <br/>
                    <table class="table table-bordered table-hover datatable">
                        <thead>
                            <tr>
                                <td><b>Module</b></td>
                                <td><b>Permission</b></td>
                                
                            </tr>
                        </thead>
                         <tbody>
                            @foreach($modules as $value)
                                <tr>
                                    <td><label>{{ ucfirst($value->display_name) }}</label></td>
                                    <?php $methods = Method::where('display_name',$value->name)->get();?>
                                    <td>
                                    @foreach($methods as $method)                                                    
                                        <?php $type_name =  explode('-',$method->name);?>
                                        {{ Form::checkbox('permission[]', $method->id, in_array($method->id, $rolePermissions) ? true : false, array('class' => 'name')) }} <span>{{ucfirst(str_replace('_',' ',$type_name[1]))}}&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                    @endforeach
                                    </td>
                                </tr>             
                            @endforeach
                       </tbody>
                    </table>
                </div>
            </div>
        </div>  
        <div class="card-action">
                <input type="submit" class="btn btn-primary btn-sm form_submit" value="{{ trans('admin_lang.submit') }}">
                <a href="{{ routeUser($pagePath.'.index') }}" class="btn btn-danger cancel_cls btn-sm">{{ trans("admin_lang.cancel") }}</a>
            </div>      
      </div>      
   </div>
</div>
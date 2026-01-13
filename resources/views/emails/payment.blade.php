@include('emails.email_header')
@if(isset($data))
   <div class="container">
<div class="row">
    <div class="col-md-12">
        <h2 class=" @if($data->status=='Success') text-success  @else text-success @endif"><i class="fa fa-check-circle-o"></i> {{$data->status}}</h2>  
        <h3>Dear, <small>{{isset($data->getUser->name)?$data->getUser->name:''}},   </small></h3>        
        <h4>Thank you for payment.</h4>
        <div class="alert  @if($data->status=='Success') alert-success @else alert-info @endif">
            {{isset($data->message)?$data->message:''}}
        </div>
       
        <table class="table  table-bordered table-striped">
    <thead>
      <tr>
        <th>Txn Id</th>
        <th>Amount</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <tr class="table-success">
        <td>{{$data->txncd}}</td>
        <td>{{$data->amount}}</td>
        <td>{{$data->status}}</td>
      </tr>
    </tbody>
        </table>
    </div>
</div>
</div>
@endif
@include('emails.email_footer')

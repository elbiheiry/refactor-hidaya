<div class="flash-message">
    @foreach (['danger', 'warning', 'success', 'info'] as $msg)
        @if(Session::has('alert-' . $msg))
            <script>
            $(document).ready(function(){
                notify('flaticon-alarm-1','{{ucfirst($msg)}}','{!! Session::get('alert-' . $msg) !!}','{{$msg}}');            
            });
            </script>
            <?php /*<p class="alert alert-{{ $msg }}">{!! Session::get('alert-' . $msg) !!} 
                <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
            </p>*/?>
        @endif
    @endforeach
</div> <!-- end .flash-message -->
@if(Session::has('alert-error1'))
    <p class="alert alert-danger">
        <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
        @foreach (Session::get('alert-error') as $error)
        {!! $error !!} 
        <br>
        @endforeach
    </p>
@endif
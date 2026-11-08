<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <title>{{ config('app.name') }} {{$page_title}}</title>
  <!-- <link rel="icon" href="{{ asset('/assets/img/icon.ico') }}" type="image/x-icon"/> -->
  <?php $var = substr(str_shuffle(str_repeat($x = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil(15 / strlen($x)))), 1, 15);?>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta content='width=device-width, initial-scale=1.0, shrink-to-fit=no' name='viewport' />

  <!-- Fonts and icons -->
  <script src="{{ asset('/assets/js/plugin/webfont/webfont.min.js') }}"></script>
  <script>
    WebFont.load({
      google: {"families":["Lato:300,400,700,900"]},
      custom: {"families":["Flaticon", "Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"], urls: ["{{ asset('/assets/css/fonts.min.css') }}"]},
      active: function() {
        sessionStorage.fonts = true;
      }
    });
  </script>

  <!-- CSS Files -->
  <link rel="stylesheet" href="{{ asset('/assets/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('/assets/css/atlantis.min.css') }}">
  <!-- CSS Just for demo purpose, don't include it in your project -->
  <link rel="stylesheet" href="{{ asset('/assets/css/demo.css') }}">
  <link rel="stylesheet" href="{{ asset('/assets/css/intlTelInput.css') }}">
  <link rel="stylesheet" href="{{url('assets/css/bootstrap-multiselect.css')}}" type="text/css">
  <link href="{{ asset('/assets/css/jquery.timepicker.css') }}" rel="stylesheet">
  <?php /*<link href="https://fontawesome.com/v4.7.0/assets/font-awesome/css/font-awesome.css" rel="stylesheet">*/?>
  <link href="{{ asset('/assets/css/jquery-ui.min.css') }}" rel="stylesheet">
  <link href="{{ asset('/assets/select2/dist/css/select2.min.css') }}" rel="stylesheet">
  <style>
    .select2-container--default .select2-selection--single,
    .select2-container--default .select2-selection--multiple {
      border: 1px solid #ced4da;
      border-radius: .25rem;
      min-height: 38px;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 36px;
      padding-left: 12px;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 36px;
      right: 8px;
    }

    .select2-container--default .select2-selection--multiple {
      padding: 2px 8px;
    }

    .select2-container--default .select2-selection--multiple .select2-selection__choice {
      margin-top: 4px;
      border: 1px solid #d9d9d9;
      background: #f8f9fa;
      color: #495057;
    }
  </style>
  @yield('styles')
  @livewireStyles

</head>
<body>
  <div class="loding_img" style="display: none;">
    <div class="loader">
    </div>
  </div>
  <div class="wrapper">
    @include('admin.partials.adminheader')
    <!-- admin sidebar -->
    @include('admin.partials.adminsidebar')
    <!-- End Sidebar -->
    <div class="main-panel">
      @yield('content')
      @include('admin.partials.adminfooter')
    </div>
    
    <!-- Custom template | don't include it in your project! -->
    <!--div class="custom-template">
      <div class="title">Settings</div>
      <div class="custom-content">
        <div class="switcher">
          <div class="switch-block">
            <h4>Logo Header</h4>
            <div class="btnSwitch">
              <button type="button" class="changeLogoHeaderColor" data-color="dark"></button>
              <button type="button" class="selected changeLogoHeaderColor" data-color="blue"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="purple"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="light-blue"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="green"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="orange"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="red"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="white"></button>
              <br/>
              <button type="button" class="changeLogoHeaderColor" data-color="dark2"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="blue2"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="purple2"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="light-blue2"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="green2"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="orange2"></button>
              <button type="button" class="changeLogoHeaderColor" data-color="red2"></button>
            </div>
          </div>
          <div class="switch-block">
            <h4>Navbar Header</h4>
            <div class="btnSwitch">
              <button type="button" class="changeTopBarColor" data-color="dark"></button>
              <button type="button" class="changeTopBarColor" data-color="blue"></button>
              <button type="button" class="changeTopBarColor" data-color="purple"></button>
              <button type="button" class="changeTopBarColor" data-color="light-blue"></button>
              <button type="button" class="changeTopBarColor" data-color="green"></button>
              <button type="button" class="changeTopBarColor" data-color="orange"></button>
              <button type="button" class="changeTopBarColor" data-color="red"></button>
              <button type="button" class="changeTopBarColor" data-color="white"></button>
              <br/>
              <button type="button" class="changeTopBarColor" data-color="dark2"></button>
              <button type="button" class="selected changeTopBarColor" data-color="blue2"></button>
              <button type="button" class="changeTopBarColor" data-color="purple2"></button>
              <button type="button" class="changeTopBarColor" data-color="light-blue2"></button>
              <button type="button" class="changeTopBarColor" data-color="green2"></button>
              <button type="button" class="changeTopBarColor" data-color="orange2"></button>
              <button type="button" class="changeTopBarColor" data-color="red2"></button>
            </div>
          </div>
          <div class="switch-block">
            <h4>Sidebar</h4>
            <div class="btnSwitch">
              <button type="button" class="selected changeSideBarColor" data-color="white"></button>
              <button type="button" class="changeSideBarColor" data-color="dark"></button>
              <button type="button" class="changeSideBarColor" data-color="dark2"></button>
            </div>
          </div>
          <div class="switch-block">
            <h4>Background</h4>
            <div class="btnSwitch">
              <button type="button" class="changeBackgroundColor" data-color="bg2"></button>
              <button type="button" class="changeBackgroundColor selected" data-color="bg1"></button>
              <button type="button" class="changeBackgroundColor" data-color="bg3"></button>
              <button type="button" class="changeBackgroundColor" data-color="dark"></button>
            </div>
          </div>
        </div>
      </div>
      <div class="custom-toggle">
        <i class="flaticon-settings"></i>
      </div>
    </div>
    <!-- End Custom template -->
  <!--/div>
  <!--   Core JS Files   -->
                     
  @yield('script-map')
  <script src="{{ asset('/assets/js/core/jquery.3.2.1.min.js') }}"></script>
  <script src="{{ asset('/assets/js/core/popper.min.js') }}"></script>
  <script src="{{ asset('/assets/js/core/bootstrap.min.js') }}"></script>
  <!-- Datatables -->
  <script src="{{ asset('/assets/js/plugin/datatables/datatables.min.js') }}"></script>
  <script src="{{ asset('/assets/js/plugin/bootstrap-notify/bootstrap-notify.min.js') }}"></script>
  <!-- Bootstrap Notify -->
  <script src="{{ asset('/assets/js/plugin/sweetalert/sweetalert.min.js') }}"></script>

  <script src="{{ asset('/assets/js/custom.js') }}"></script>
  <script type="text/javascript" src="{{url('assets/js/bootstrap-multiselect.js')}}"></script>
  <script src="{{ asset('/assets/js/jquery.timepicker.js') }}"></script>
  <script src="{{ asset('/assets/js/jquery.validate.min.js') }}"></script>
  <link rel="stylesheet" href="{{ asset('/assets/js/jquery.datetimepicker.css') }}">
  <script src="{{ asset('/assets/js/jquery.datetimepicker.js') }}"></script>
  <script src="{{ asset('/assets/js/jquery-ui.min.js') }}"></script>
  <script src="{{ asset('/assets/js/jquery.form.js') }}"></script>
  <script src="{{ asset('/assets/select2/dist/js/select2.min.js') }}"></script>
 
  @yield('script')
  <script>
    $(document).ready(function(){
      $('select.select2').select2({
        closeOnSelect: false,
        'placeholder':'Select',
        'allowClear':true
      });

      $('.tenant-selector').each(function() {
        var isMultiple = $(this).prop('multiple');
        $(this).select2({
          width: '100%',
          closeOnSelect: !isMultiple,
          allowClear: true,
          placeholder: isMultiple ? 'Select tenants' : 'Select tenant'
        });
      });

      function normalizeAcceptExtensions(acceptValue) {
        if (!acceptValue) {
          return [];
        }

        return acceptValue
          .split(',')
          .map(function(token) { return token.trim().toLowerCase(); })
          .filter(function(token) { return token.startsWith('.'); });
      }

      function validateFileInputExtensions($input) {
        var allowedExtensions = normalizeAcceptExtensions($input.attr('accept'));

        if (!allowedExtensions.length) {
          return true;
        }

        var files = $input[0] && $input[0].files ? Array.from($input[0].files) : [];
        var invalidFiles = files.filter(function(file) {
          var fileName = (file && file.name ? file.name : '').toLowerCase();
          var extension = fileName.includes('.') ? '.' + fileName.split('.').pop() : '';
          return !extension || !allowedExtensions.includes(extension);
        });

        if (!invalidFiles.length) {
          return true;
        }

        var allowedText = allowedExtensions.map(function(ext) {
          return ext.replace('.', '');
        }).join(', ');

        alert('Invalid file type. Allowed file types: ' + allowedText + '.');

        if (typeof $input.fileinput === 'function' && $input.data('fileinput')) {
          $input.fileinput('clear');
        } else {
          $input.val('');
        }

        return false;
      }

      $(document).on('change', 'input[type="file"]', function() {
        validateFileInputExtensions($(this));
      });

      $(document).on('filebatchselected', 'input[type="file"]', function() {
        validateFileInputExtensions($(this));
      });
      /* set alert show*/
      setInterval(function(){
        $('.alert').hide();
      }, 4000);
           
      /* State change*/
      $(document).on('focus', '.changeStatus', function () {
        s_oldValue = $(this).val();
      });
      $(document).on('change', '.changeStatus', function () {
        var status = $(this).val();
        var id = $(this).attr('id');
        var path = $(this).attr('data-path');
        var url = path;
        if (confirm("{{ucfirst(trans('admin_lang.message_update_status'))}}")) {
          changeStatus(url, status, id);
        } else {
          $(this).val(s_oldValue);
        }
      });
      /*End state Change*/
      $(document).on('click','.del', function () {
        $(".loding_img").show();
        var msg=$(this).attr('data-msg');
        var base_url= $(this).data('base_url');
        var url = $(this).data('route');
     
        if (confirm((msg)?msg:"{{ucfirst(trans('admin_lang.message_delete'))}}")){
          var data = {'_token': '{{ csrf_token() }}'}
          deleteRecored(url,base_url,data);
          tables.ajax.reload();
          $(".loding_img").hide();
        }else{
          $(".loding_img").hide();
        }
      });
         
      $(document).on('click','.delete-cat', function () {
        $(".loding_img").show();
        var msg=$(this).attr('data-msg');
        var base_url= $(this).data('base_url');
        var url = $(this).data('route');
     
        if (confirm((msg)?msg:"{{ucfirst(trans('admin_lang.message_delete'))}}")){
          var data = {'_token': '{{ csrf_token() }}'}
          deleteRecored(url,base_url,data);
          setTimeout(()=>{
            tables.ajax.reload();
            $(".loding_img").hide();
          },1500)
        }else{
          $(".loding_img").hide();
        }
      });
    });
    
    /*set validation*/
    function validateion(rules){
      $(".upload_submit").validate({
        highlight: function(element) {
          $(element).closest('.form-group').addClass('has-error');
        },
        unhighlight: function(element) {
          $(element).closest('.form-group').removeClass('has-error');
        },
        rules: rules,
        errorPlacement: function(error, element) {
          return false;
        },
      });
    }
    /*single profile upload*/
    function FileDetails_single(fi,cla,type,class_name) {
      if (fi.files.length > 0 && fi.files.length < 6) {
        document.getElementById(cla).innerHTML ='Total Files: <b>' + fi.files.length + '</b>';
        for (var i = 0; i <= fi.files.length - 1; i++) {
          var result = readURL_single(fi.files.item(i),cla,type,class_name);
          if(result==false){
            return false;
          }
          var fname = fi.files.item(i).name;
          var fsize = fi.files.item(i).size;
          if(fsize<'10485760'){
            document.getElementById(cla).innerHTML =
            document.getElementById(cla).innerHTML + '<br /> ' +
            fname + ' (<b>' + fsize + '</b> bytes)';
          }else{
            $('#'+cla).html('');
            $(fi.files).val('');
            $('.'+class_name).removeAttr('style');
            $('#'+cla).text('Only flie size 10 MB  allowed');
            return false;
          }
        }
      }
      else{
        $(fi.files).val('');
        $('.'+class_name).removeAttr('style');
        $('.'+cla).text('You can only upload a maximum 1 file');
      }
    }

    function readURL_single(input,cla,type,class_name) {
      var type_reg = /^image\/(jpg|png|jpeg|gif)$/;
      var selecttype =  input.type;
      if (type_reg.test(selecttype)) {
        var reader = new FileReader();
        reader.onload = function (e) {
          $(input).parents('.file-upload').find('abbr').show();
          $('.'+class_name).css("background-image",'url('+e.target.result+')');
          $('.'+class_name).css("background-size",'100% 100%');
        }
        reader.readAsDataURL(input);
      } else {
        $(input).val('');
        $('.'+class_name).removeAttr('style');
        $('#'+cla).text("Only formats are allowed : jpeg,jpg,png,gif");
        return false;
      }
    }
    $(document).ready(function(){
      var minimize_sidebar = false,
      mini_sidebar = 0;

      if(!minimize_sidebar){
        var minibutton = $('.toggle-sidebar');
        if($('.wrapper').hasClass('sidebar_minimize')){
          mini_sidebar = 1;
          minibutton.addClass('toggled');
          minibutton.html('<i class="icon-options-vertical"></i>');
        }

        minibutton.on('click', function() {
          if (mini_sidebar == 1) {
            $('.wrapper').removeClass('sidebar_minimize');
            minibutton.removeClass('toggled');
            minibutton.html('<i class="icon-menu"></i>');
            mini_sidebar = 0;
          } else {
            $('.wrapper').addClass('sidebar_minimize');
            minibutton.addClass('toggled');
            minibutton.html('<i class="icon-options-vertical"></i>');
            mini_sidebar = 1;
          }
          $(window).resize();
        });
        minimize_sidebar = true;
      }
      $('.sidebar').hover(function() {
        if ($('.wrapper').hasClass('sidebar_minimize')){
          $('.wrapper').addClass('sidebar_minimize_hover');
        }
      }, function(){
        if ($('.wrapper').hasClass('sidebar_minimize')){
          $('.wrapper').removeClass('sidebar_minimize_hover');
        }
      });
    });
  </script>

  @include('admin.partials.errors')
  @livewireScripts

</body>
</html>

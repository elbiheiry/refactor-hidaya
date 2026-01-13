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
                      required: "please enter title",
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
      .upload_submit label.error {
      width: auto;
      display: inline;
      font-weight: 500;
      }   
    </style>
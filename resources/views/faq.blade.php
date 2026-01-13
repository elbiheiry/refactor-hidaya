<!doctype html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>FAQ'S</title>
        <link href="https://netdna.bootstrapcdn.com/bootstrap/3.3.2/css/bootstrap.min.css" rel="stylesheet" id="bootstrap-css">
        <script src="https://code.jquery.com/jquery-1.11.0.min.js"></script>
        <script src="https://netdna.bootstrapcdn.com/bootstrap/3.3.2/js/bootstrap.min.js"></script>
        <link src="{{ asset('public/fonts/font.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
        <!------ Include the above in your HEAD tag ---------->
        <style type="text/css">
        @font-face {
            font-family: 'sf_pro_textregular';
            src: url('{{ asset('public/fonts/sf-pro-text-regular-webfont.woff2')}}') format('woff2'),
                 url('{{ asset('public/fonts/sf-pro-text-regular-webfont.woff2')}}') format('woff');
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'sf_pro_textsemibold';
            src: url('{{ asset('public/fonts/sf-pro-text-semibold-webfont.woff2')}}') format('woff2'),
                 url('{{ asset('public/fonts/sf-pro-text-semibold-webfont.woff2')}}') format('woff');
            font-weight: normal;
            font-style: normal;
        }
        .main-gapping {width: 100%; margin:auto; font-family: 'sf_pro_textregular';}
        .main-gapping{ padding: 12px 26px;}
        a:focus, a:hover { text-decoration: none;}
        .panel-default>.panel-heading {
          color: #333;
          background-color:transparent;
          border:none;
          padding: 0;
          position:relative;
        }
        .panel-default>.panel-heading a {
             display: block;
            padding: 10px 1px;
            max-width: 86%;
            font-weight: 550;
            font-size: 14px;
            color: #000;
            line-height: 25px;
            }
        .panel-default>.panel-heading:after {
         content: "";
          transition: transform .25s linear;
          -webkit-transition: -webkit-transform .25s linear;
            font-family: FontAwesome;
            position: absolute;
            right: 16px;
            top: 9px;
            font-size: 23px;
        }
        .panel-body p{line-height: 27px;}
        .panel-body{ padding-left: 0px;}
        .panel-default>.panel-heading[aria-expanded="true"]:after {
         content: "";
          -webkit-transform: rotate(180deg);
          transform: rotate(180deg);
          font-family: FontAwesome;
        }
        .panel-default{
            border: none;
        }
        .panel-default>.panel-heading+.panel-collapse>.panel-body{
            border:none;
        }
        </style>
        </head>
        <body>
            <div class="main-gapping">
                <div class="panel-group" id="faqAccordion">
                    @foreach($faqs as $fq)
                    <div class="panel panel-default ">
                        <div class="panel-heading accordion-toggle question-toggle collapsed" data-toggle="collapse" data-parent="#faqAccordion" data-target="#question{{$fq->id}}">
                            <h4 class="panel-title">
                                <a href="javascript:;" class="ing">{{$fq->title}}</a>
                            </h4>
                        </div>
                        <div id="question{{$fq->id}}" class="panel-collapse collapse " style="height: 0px;">
                            <div class="panel-body">
                                <p>{!! $fq->description !!}</p>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
  </body>
</html>
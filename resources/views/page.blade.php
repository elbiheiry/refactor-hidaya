@if(isset($_GET['type']) && $_GET['type'] == 'web')
    @include('emails.email_header')
@endif

<style>
article, aside, details, figcaption, figure, footer, header, hgroup, main, menu, nav, section, summary {
    display: none;
}
body {
    background: #fff;
    color: #313131ff;
    direction: {{ request()->lang == 'ar' ? 'rtl' : 'ltr' }};
    text-align: {{ request()->lang == 'ar' ? 'right' : 'left' }};
}
/* Ensure h2 follows the direction and alignment */
h2 {
    text-align: {{ request()->lang == 'ar' ? 'right' : 'left' }} !important;
    margin: {{ request()->lang == 'ar' ? '0 0 1rem auto' : '0 auto 1rem 0' }} !important;
}

/* Additional styling for paragraph if needed */
p {
    text-align: {{ request() == 'ar' ? 'right' : 'left' }};
}
</style>

<header>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('public/images/favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('public/admintheme/bootstrap/css/bootstrap.min.css') }}">
</header>

<div class="container">
    <div class="row" style="margin-left: 10%; margin-right: 10%; margin-top: 1%;">
        <h2>{!! ucfirst($page->title) !!}</h2>
        <p>{!! ucfirst($page->content) !!}</p>
    </div>
</div>

@if(isset($_GET['type']) && $_GET['type'] == 'web')
    @include('emails.email_footer')
@endif

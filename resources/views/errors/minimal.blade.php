<!DOCTYPE html>
<html lang="pt-br">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title')</title>

        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            // A tela de erro precisa renderizar mesmo sem o registro de configuração
            // (ex.: banco indisponível), por isso os fallbacks abaixo.
            $siteName = $config->app_name ?? config('app.name');
            $favicon = $config?->getfaveicon() ?? url(asset('theme/images/image.jpg'));
            $logo = $config?->getlogo() ?? asset('theme/images/image.jpg');
        @endphp

        <!-- Bootstrap  -->
        <link rel="stylesheet" type="text/css" href="{{url(asset('frontend/assets/css/bootstrap.min.css'))}}" >

        <!-- Theme Style -->
        <link rel="stylesheet" type="text/css" href="{{url(asset('frontend/assets/css/style.css'))}}">

        
        
        <!-- Google Fonts -->
        <link href='http://fonts.googleapis.com/css?family=Roboto:300,400,500,700' rel='stylesheet' type='text/css'>
        <link href='http://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700' rel='stylesheet' type='text/css'>

        <!-- Favicon and touch icons  -->
        <link href="{{$favicon}}" rel="apple-touch-icon-precomposed" sizes="144x144">
        <link href="{{$favicon}}" rel="apple-touch-icon-precomposed" sizes="114x114">
        <link href="{{$favicon}}" rel="apple-touch-icon-precomposed" sizes="72x72">
        <link href="{{$favicon}}" rel="apple-touch-icon-precomposed">
        <link href="{{$favicon}}" rel="shortcut icon">

        <!--[if lt IE 9]>
            <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
            <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
        <![endif]-->
        
    </head>
    <body>
        <header id="header" class="header">
            <div class="top-wrap">
                <div class="container">
                    <div class="row">
                        <div class="col-md-12">
                            <div id="logo" class="logo">
                                <a href="{{route('web.home')}}" title="{{$siteName}}">
                                    <img src="{{$logo}}" alt="{{$siteName}}" />
                                </a>
                            </div>
                        </div>
                    </div>
                 </div>
            </div>
        </header>           
        @yield('content-error')        
    </body>
</html>

<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="utf-8"/>
    <title>@yield('title', 'Факултет за спорт')</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="{{ asset('images/logo_fzs_favicon.png') }}">
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <meta content="" name="description"/>
    <meta content="" name="author"/>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    @stack('styles')
</head>
<body>
    @yield('body')
    
    @stack('scripts')
</body>
</html>

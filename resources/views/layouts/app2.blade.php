<!doctype html>
<html lang="id" class="motion-safe:scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @stack('prepend-style')
    @include('includes.style')
    @stack('addon-style')

    <title>
        @yield('title')
    </title>
    <link rel="shortcut icon" href="{{ \App\Models\SiteImage::url('favicon') }}" type="image/x-icon">
</head>

<body class="bg-white font-sans text-black">

    @include('includes.navbar', ['transparent' => true])

    @yield('content')

    @include('includes.footer')

    @stack('prepend-script')
    @include('includes.notif')
    @include('includes.script')
    @stack('addon-script')

</body>

</html>

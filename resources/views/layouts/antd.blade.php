<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f59e0b">

    <link rel="icon" href="{{ asset('images/tracer-logo.svg') }}" type="image/svg+xml">

    <title>{{ config('app.name', 'Tracer Study UBT') }} | {{ $title ?? '' }}</title>

    <script>
        window._USER = @json($authUser ?? null);
        window.ASSET_URL = @json(asset('/'));
        window.APP_NAME = @json(config('app.name', 'Tracer Study UBT'));
        window._HOST = @json(url('/'));
    </script>

    @vite(['resources/js/app.js'])
</head>

<body>
    <main id="vue-app">
        <app-entry :menu="{{ json_encode(menu_list(auth()->user()), JSON_HEX_APOS) }}">
            {!! $vue ?? '' !!}
            @yield('content')
        </app-entry>
    </main>
</body>

</html>

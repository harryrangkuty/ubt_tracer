<!DOCTYPE html>
<html lang="id">

@php
        $portalAlumni = $portalAlumni ?? (session('alumni_id') ? \App\Models\MasterData\Alumni::find(session('alumni_id')) : null);
        $alumniJs = $portalAlumni ? $portalAlumni->only(['id', 'nim', 'name', 'photo']) : null;
    $portalConfig = [
        'institution' => setting('institution_name'),
        'short' => setting('institution_short', 'UBT'),
        'unit' => setting('unit_name'),
        'contact_email' => setting('contact_email'),
        'contact_whatsapp' => setting('contact_whatsapp'),
        'website' => config('setting.institution_website'),
        // tombol "Masuk" = langsung ke SSO SI-DARA (pola SIA/SIAKAD)
        'login_url' => \App\Http\Middleware\Sso::getLoginLink(),
        'error' => session('error'),
        'is_admin' => auth()->check() && auth()->user()->canAccessPanel(),
    ];
@endphp
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f59e0b">
    <meta name="description" content="Tracer Study {{ setting('institution_name') }} - studi penelusuran alumni.">

    <link rel="icon" href="{{ asset('images/tracer-logo.svg') }}" type="image/svg+xml">

    <title>{{ isset($title) ? $title . ' | ' : '' }}Tracer Study {{ setting('institution_short', 'UBT') }}</title>

    <script>
        window._USER = null;
        window._ALUMNI = @json($alumniJs);
        window.ASSET_URL = @json(asset('/'));
        window.APP_NAME = @json(config('app.name', 'Tracer Study UBT'));
        window._HOST = @json(url('/'));
        window._PORTAL = @json($portalConfig);
    </script>

    @vite(['resources/js/app.js'])
</head>

<body class="portal-body">
    <main id="vue-app">
        <portal-entry>
            {!! $vue ?? '' !!}
            @yield('content')
        </portal-entry>
    </main>
</body>

</html>

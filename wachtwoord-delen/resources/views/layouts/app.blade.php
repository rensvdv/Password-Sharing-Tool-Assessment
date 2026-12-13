<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') - Avionics International</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <main class="mx-auto max-w-lg px-4 py-16">
        <p class="mb-2 text-sm font-semibold uppercase tracking-wide text-sky-700">Avionics International B.V.</p>
        <div class="rounded-xl bg-white p-8 shadow">
            @if (session('status'))
                <p class="mb-4 rounded-md bg-amber-50 p-3 text-sm text-amber-800">{{ session('status') }}</p>
            @endif
            @yield('content')
        </div>
    </main>
</body>
</html>

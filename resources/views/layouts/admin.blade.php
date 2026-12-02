<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>{{ $title ?? 'Admin' }} · Glacial Studio admin</title>
    @vite(['resources/css/app.css'])
    @livewireStyles
</head>
<body class="bg-glacier-950 text-glacier-100 min-h-screen py-8">
<div class="container-custom">
    @auth
        <x-admin.nav />
    @endauth

    {{ $slot }}
</div>
@livewireScripts
</body>
</html>

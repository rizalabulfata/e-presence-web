<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
        <meta name="theme-color" content="#020617">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'SchoolAbsen') }} Scanner PWA</title>
        <link rel="manifest" href="/scan/manifest.json">
        <link rel="icon" href="/favicon.ico">

        @viteReactRefresh
        @vite(['resources/css/scan.css', 'resources/js/scan/app.tsx'])
        <x-inertia::head />
    </head>
    <body class="bg-slate-950 text-slate-100 antialiased min-h-screen select-none">
        <x-inertia::app />
    </body>
</html>

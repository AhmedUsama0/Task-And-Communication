<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{$title}}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        @livewireStyles
    </head>
    <body class="grid h-screen grid-cols-1 grid-rows-layout lg:grid-cols-layout-desktop bg-canvas text-content">
        @guest
            <x-theme-toggle class="fixed right-4 top-4 z-50" />
        @endguest
        @auth
            @livewire('sidebar')
            @livewire('navbar')
            @livewire('task-modal')
            @livewire('chat-manager')
        @endauth
        @livewire('notification')
        {{$slot}}
        @livewireScriptConfig 
    </body>
</html>

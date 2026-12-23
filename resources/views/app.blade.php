<!DOCTYPE html>
@php($theme = \App\Services\Theme::for(auth()->user()))
<html lang="ja" data-theme="{{ $theme['mode'] }}" style="--accent: {{ $theme['accent'] }}; --accent-text: {{ $theme['ink'] }};">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Workboard') }}</title>
        </x-inertia::head>
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>

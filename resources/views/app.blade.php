<!DOCTYPE html>
{{-- This is the ONE html page Laravel sends for every Inertia page.
     Think of it as an empty picture frame: it loads the CSS/JS and the
     Inertia "page" component fills it in. You will rarely need to edit it. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])> 
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Dark-mode detection: runs before the page paints so there's no white flash.
             `appearance` is shared by the HandleAppearance middleware (reads the cookie). --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Background colors that match resources/css/app.css (light + dark). --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        {{-- @vite loads our CSS and JS. In dev (composer dev) it points at the Vite
             server for instant hot reload; in production it loads the built files
             from public/build. The third entry is the page's own Vue file. --}}
        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])

        {{-- Inertia manages the <title> / <meta> tags injected here. --}}
        <x-inertia::head>
            <title>{{ config('app.name', 'StreamZone') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        {{-- Vue mounts into this element and draws the current page. --}}
        <x-inertia::app />
    </body>
</html>

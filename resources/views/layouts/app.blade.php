@auth
    @php
        filament()->setCurrentPanel('main');
        filament()->bootCurrentPanel();
    @endphp
@endauth
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

    <head>
        <meta charset="utf-8">

        <meta name="application-name" content="{{ config('app.name') }}">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name') }}</title>

        <style>
            [x-cloak] {
                display: none !important;
            }

            :root {
                --sidebar-width: {{ filament()->getSidebarWidth() }};
            }
        </style>
        <script>
            localStorage.setItem('filament:theme:mode', 'light')
        </script>
        @wireUiScripts
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
        <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.4/index.global.min.js'></script>
        @filamentStyles
        @vite(['resources/css/main.css', 'resources/js/app.js', 'resources/js/websocket.js'])
        @livewireStyles
        @filamentScripts(withCore: true)
        @livewireScriptConfig
        @stack('scripts')
    </head>

    <body class="fi-body fi-body-has-navigation">
        <x-banner />

        <div class="min-h-screen bg-primary-100">
            @auth
                @livewire('navigation-menu')

                <div class="fi-layout-sidebar-toggle-btn-ctn">
                    <x-filament::icon-button color="gray" icon="heroicon-o-chevron-double-right" icon-size="lg"
                        label="Open sidebar" class="fi-layout-sidebar-toggle-btn" x-cloak x-data="{}"
                        aria-controls="fi-main-sidebar" x-on:click="$store.sidebar.open($event.currentTarget)" />
                </div>
            @endauth
            <div class="flex">
                @auth
                    <div class="fi-sidebar-close-overlay" x-cloak x-data="{}" x-on:click="$store.sidebar.close()"
                        x-show="$store.sidebar.isOpen" x-transition.opacity.300ms></div>
                    @livewire(filament()->getSidebarLivewireComponent())
                @endauth
                <main class="min-w-0 flex-1">
                    <div class="py-6">
                        <div class="mx-auto max-w-full px-4 sm:px-6 md:px-8">
                            {{ $slot }}
                        </div>
                    </div>
                </main>
            </div>
        </div>
        <x-dialog z-index="z-50" blur="md" align="center" />
        @stack('modals')
        @include('additional-scripts')
    </body>
    @livewire('notifications')

</html>

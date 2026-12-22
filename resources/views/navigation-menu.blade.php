{{-- @php
    $branch = 'unknown';

    if (function_exists('shell_exec')) {
        $output = @shell_exec('git rev-parse --abbrev-ref HEAD');
        if (is_string($output) && trim($output) !== '') {
            $branch = trim($output);
        }
    }


    $database = config('database.connections.mysql.database');


    $shouldShowBanner = ! in_array($branch, ['master', 'main']);
@endphp

@if ($shouldShowBanner)
    <div class="bg-orange-600 text-white text-xs py-0.5 px-3 text-center font-medium shadow">
        <div class="flex justify-center items-center gap-3">

            <span class="text-[11px]">
                Branch: <strong>{{ $branch }}</strong>
            </span>

            <span class="text-[11px]">
                | DB: <strong>{{ $database }}</strong>
            </span>

            <span class="italic text-[10px] opacity-90">
                This is a test version. Differences from the final system may occur.
            </span>
        </div>
    </div>
@endif
 --}}

<nav class="sticky top-0 z-20 border-b border-gray-100 bg-primary-500" x-data="{ open: false }">
    <!-- Primary Navigation Menu -->
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-[calc(var(--topbar-height)-1px)] justify-between">
            <div class="flex">
                <!-- Logo -->
                <div class="flex shrink-0 items-center">
                    <a href="{{ route('filament.main.pages.dashboard') }}">
                        <x-application-mark class="block h-9 w-auto" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-4 lg:-my-px lg:ml-14 lg:flex">
                    @if (auth()->user()->employee_information?->office?->office_group_id != null)
                        <x-nav-link href="{{ route('office.dashboard') }}" :active="request()->routeIs('office.dashboard')">
                            {{ __('Office Dashboard') }}
                        </x-nav-link>
                    @endif
                    <x-nav-link href="{{ route('oic.dashboard') }}" :active="request()->routeIs('oic.dashboard')">
                        {{ __('OIC Dashboard') }}
                    </x-nav-link>
                    <x-nav-link href="{{ route('filament.main.pages.dashboard') }}" :active="request()->routeIs('filament.main.pages.dashboard')">
                        {{ __('My Dashboard') }}
                    </x-nav-link>
                    <x-nav-link href="{{ route('requisitioner.transactions.index') }}" :active="request()->routeIs('requisitioner.transactions.index')">
                        {{ __('Transactions') }}
                    </x-nav-link>
                </div>
            </div>

            <div class="hidden sm:ml-6 sm:flex sm:items-center">
                <!-- Teams Dropdown -->
                @if (Laravel\Jetstream\Jetstream::hasTeamFeatures())
                    <div class="relative ml-3">
                        <x-dropdown align="right" width="60">
                            <x-slot name="trigger">
                                <span class="inline-flex rounded-md">
                                    <button
                                        class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition hover:bg-gray-50 hover:text-gray-700 focus:bg-gray-50 focus:outline-none active:bg-gray-50"
                                        type="button">
                                        {{ Auth::user()->currentTeam->name }}

                                        <svg class="-mr-0.5 ml-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd"
                                                d="M10 3a1 1 0 01.707.293l3 3a1 1 0 01-1.414 1.414L10 5.414 7.707 7.707a1 1 0 01-1.414-1.414l3-3A1 1 0 0110 3zm-3.707 9.293a1 1 0 011.414 0L10 14.586l2.293-2.293a1 1 0 011.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </span>
                            </x-slot>

                            <x-slot name="content">
                                <div class="w-60">
                                    <!-- Team Management -->
                                    <div class="block px-4 py-2 text-xs text-gray-400">
                                        {{ __('Manage Team') }}
                                    </div>

                                    <!-- Team Settings -->
                                    <x-dropdown-link
                                        href="{{ route('teams.show', Auth::user()->currentTeam->id) }}">
                                        {{ __('Team Settings') }}
                                    </x-dropdown-link>

                                    @can('create', Laravel\Jetstream\Jetstream::newTeamModel())
                                        <x-dropdown-link href="{{ route('teams.create') }}">
                                            {{ __('Create New Team') }}
                                        </x-dropdown-link>
                                    @endcan

                                    <div class="border-t border-gray-100"></div>

                                    <!-- Team Switcher -->
                                    <div class="block px-4 py-2 text-xs text-gray-400">
                                        {{ __('Switch Teams') }}
                                    </div>

                                    @foreach (Auth::user()->allTeams() as $team)
                                        <x-switchable-team :team="$team" />
                                    @endforeach
                                </div>
                            </x-slot>
                        </x-dropdown>
                    </div>
                @endif

                <div class="relative ml-3">
                    {{-- @livewire('notification.notification-badge') --}}
                    @livewire('notification.notification-dropdown')
                </div>
                <!-- Settings Dropdown -->
                <details class="relative ml-3 shrink-0" data-profile-menu>
                    @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                        <summary
                            class="flex cursor-pointer list-none rounded-full border-2 border-transparent text-sm transition focus:border-gray-300 focus:outline-none [&::-webkit-details-marker]:hidden">
                            <span class="sr-only">{{ __('Open user menu') }}</span>
                            <img class="h-8 w-8 rounded-full object-cover"
                                src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" />
                        </summary>
                    @else
                        <summary
                            class="inline-flex cursor-pointer list-none items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition hover:text-gray-700 focus:outline-none [&::-webkit-details-marker]:hidden">
                            {{ Auth::user()->name }}

                            <svg class="-mr-0.5 ml-2 h-4 w-4" aria-hidden="true" viewBox="0 0 20 20"
                                fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                    clip-rule="evenodd" />
                            </svg>
                        </summary>
                    @endif

                    <div class="absolute right-0 z-50 mt-2 w-48 overflow-hidden rounded-md bg-white py-1 shadow-lg ring-1 ring-black/5">
                        <div class="px-4 py-2 text-xs text-gray-400">
                            {{ __('Manage Account') }}
                        </div>

                        <a href="{{ route('profile.show') }}"
                            class="block w-full px-4 py-2 text-left text-sm text-gray-700 transition hover:bg-gray-100 focus:bg-gray-100 focus:outline-none">
                            {{ __('Profile') }}
                        </a>

                        @if (\App\Models\SmsDetailAccess::where('user_id', auth()->id())->exists())
                            <a href="{{ route('sms-details') }}"
                                class="block w-full px-4 py-2 text-left text-sm text-gray-700 transition hover:bg-gray-100 focus:bg-gray-100 focus:outline-none">
                                {{ __('SMS Details') }}
                            </a>
                        @endif

                        @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                            <a href="{{ route('api-tokens.index') }}"
                                class="block w-full px-4 py-2 text-left text-sm text-gray-700 transition hover:bg-gray-100 focus:bg-gray-100 focus:outline-none">
                                {{ __('API Tokens') }}
                            </a>
                        @endif

                        <div class="border-t border-gray-100"></div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                class="block w-full px-4 py-2 text-left text-sm text-gray-700 transition hover:bg-gray-100 focus:bg-gray-100 focus:outline-none">
                                {{ __('Log Out') }}
                            </button>
                        </form>
                    </div>
                </details>
            </div>

            <!-- Hamburger -->
            <div class="-mr-2 flex items-center sm:hidden">
                <button
                    class="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none"
                    @click="open = ! open">
                    <svg class="h-6 w-6 text-primary-300" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path class="inline-flex" :class="{ 'hidden': open, 'inline-flex': !open }"
                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                        <path class="hidden" :class="{ 'hidden': !open, 'inline-flex': open }" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div class="hidden sm:hidden" :class="{ 'block': open, 'hidden': !open }">
        <div class="space-y-1 pb-3 pt-2">
            <x-responsive-nav-link href="{{ route('office.dashboard') }}" :active="request()->routeIs('dashboard')">
                {{ __('Office Dashboard') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link href="#" :active="request()->routeIs('mydashboard')">
                {{ __('My Dashboard') }}
            </x-responsive-nav-link>

            <x-responsive-nav-link href="#" :active="request()->routeIs('trans')">
                {{ __('Transactions') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="border-t border-gray-200 pb-1 pt-4">
            <div class="flex items-center px-4">
                @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                    <div class="mr-3 shrink-0">
                        <img class="h-10 w-10 rounded-full object-cover" src="{{ Auth::user()->profile_photo_url }}"
                            alt="{{ Auth::user()->name }}" />
                    </div>
                @endif

                <div>
                    <div class="text-base font-medium text-primary-alt-900">{{ Auth::user()->name }}</div>
                    <div class="text-sm font-medium text-primary-alt-100">{{ Auth::user()->email }}</div>
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <!-- Account Management -->
                <x-responsive-nav-link href="{{ route('profile.show') }}" :active="request()->routeIs('profile.show')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                    <x-responsive-nav-link href="{{ route('api-tokens.index') }}" :active="request()->routeIs('api-tokens.index')">
                        {{ __('API Tokens') }}
                    </x-responsive-nav-link>
                @endif

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}" x-data>
                    @csrf

                    <x-responsive-nav-link href="{{ route('logout') }}" @click.prevent="$root.submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>

                <!-- Team Management -->
                @if (Laravel\Jetstream\Jetstream::hasTeamFeatures())
                    <div class="border-t border-gray-200"></div>

                    <div class="block px-4 py-2 text-xs text-gray-400">
                        {{ __('Manage Team') }}
                    </div>

                    <!-- Team Settings -->
                    <x-responsive-nav-link href="{{ route('teams.show', Auth::user()->currentTeam->id) }}"
                        :active="request()->routeIs('teams.show')">
                        {{ __('Team Settings') }}
                    </x-responsive-nav-link>

                    @can('create', Laravel\Jetstream\Jetstream::newTeamModel())
                        <x-responsive-nav-link href="{{ route('teams.create') }}" :active="request()->routeIs('teams.create')">
                            {{ __('Create New Team') }}
                        </x-responsive-nav-link>
                    @endcan

                    <div class="border-t border-gray-200"></div>

                    <!-- Team Switcher -->
                    <div class="block px-4 py-2 text-xs text-gray-400">
                        {{ __('Switch Teams') }}
                    </div>

                    @foreach (Auth::user()->allTeams() as $team)
                        <x-switchable-team :team="$team" component="jet-responsive-nav-link" />
                    @endforeach
                @endif
            </div>
        </div>
    </div>

    @once
        <script>
            document.addEventListener('click', function (event) {
                document.querySelectorAll('details[data-profile-menu][open]').forEach(function (menu) {
                    if (!menu.contains(event.target)) {
                        menu.removeAttribute('open');
                    }
                });
            });

            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') {
                    return;
                }

                document.querySelectorAll('details[data-profile-menu][open]').forEach(function (menu) {
                    menu.removeAttribute('open');
                    menu.querySelector('summary')?.focus();
                });
            });
        </script>
    @endonce
</nav>

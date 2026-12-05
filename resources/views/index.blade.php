@php
    $resolvedTheme = $theme ?? 'classic';
    $isClassic = $resolvedTheme === 'classic';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-lp-page="index" class="{{ ($isDark ?? false) ? 'dark' : '' }}" @if(! $isClassic) data-login-theme="{{ $resolvedTheme }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $options['title'] ?? config('app.name', 'School E-Presence') }}</title>

    @if ($isDark === null)
        <script>
            (function () {
                try {
                    var saved = localStorage.getItem('filament:theme:mode');
                    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                    if (saved === 'dark' || (!saved && prefersDark)) {
                        document.documentElement.classList.add('dark');
                    } else {
                        document.documentElement.classList.remove('dark');
                    }
                } catch (e) {}
            })();
        </script>
    @endif

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />

    {{-- Styles --}}
    @vite(['resources/css/filament/admin/theme.css', 'resources/css/app.css', 'resources/css/login/base.css'])
    @include('filament.auth.login.head', ['theme' => $resolvedTheme, 'options' => $options])
</head>
<body @class([
    'antialiased min-h-screen flex flex-col justify-center relative selection:bg-primary-500 selection:text-white',
    'bg-gray-50 dark:bg-gray-950 text-gray-900 dark:text-gray-100' => $isClassic,
])>

    {{-- Background Scene for Themes --}}
    @include('filament.auth.login.scene', [
        'theme' => $resolvedTheme,
        'options' => $options,
        'preview' => $preview ?? false,
        'isIndex' => true,
    ])

    {{-- Main Container --}}
    <div @class([
        'fi-simple-layout flex min-h-screen flex-col items-center justify-center px-3.5 pb-8 sm:p-6 lg:p-8 relative z-10',
        'pt-16 sm:pt-6' => ! ($preview ?? false),
        'pt-4 sm:pt-6' => $preview ?? false,
    ])>
        <div class="fi-simple-main-ctn w-full max-w-xl mx-auto flex flex-col items-center">

            {{-- Centered Theme Card Wrapping Header + Portal Actions --}}
            <main @class([
                'fi-simple-main w-full',
                'max-w-xl p-4 sm:p-8 rounded-2xl bg-white/95 dark:bg-gray-900/95 shadow-xl ring-1 ring-gray-950/5 dark:ring-white/10 backdrop-blur-sm' => $isClassic,
            ])>
                {{-- School Branding Header --}}
                <header @class([
                    'fi-simple-header mb-4 sm:mb-6 flex flex-col',
                    'items-center text-center' => $isClassic || $resolvedTheme === 'animated' || ($resolvedTheme === 'modern' && ($options['layout'] ?? 'split') === 'centered'),
                ])>
                    @php
                        use Illuminate\Support\Facades\Storage;
                        $logo = !empty($options['logo_path']) ? Storage::disk('public')->url($options['logo_path']) : null;
                        $logoDark = !empty($options['logo_dark_path']) ? Storage::disk('public')->url($options['logo_dark_path']) : null;
                    @endphp

                    @if ($logo)
                        <div class="fi-simple-header-logo mb-3 sm:mb-4 flex items-center justify-center">
                            <img src="{{ $logo }}" alt="{{ $options['title'] ?? 'School Logo' }}" class="h-11 sm:h-16 w-auto object-contain {{ $logoDark ? 'dark:hidden' : '' }}" />
                            @if ($logoDark)
                                <img src="{{ $logoDark }}" alt="{{ $options['title'] ?? 'School Logo' }}" class="h-11 sm:h-16 w-auto object-contain hidden dark:block" />
                            @endif
                        </div>
                    @else
                        <div class="fi-simple-header-logo h-11 w-11 sm:h-14 sm:w-14 mb-3 sm:mb-4 rounded-xl sm:rounded-2xl flex items-center justify-center bg-primary-600/10 text-primary-600 dark:bg-primary-400/15 dark:text-primary-400 ring-1 ring-primary-500/20 shadow-inner">
                            <svg class="h-6 w-6 sm:h-8 sm:w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.333A48.357 48.357 0 0012 9.75c-2.551 0-5.056.2-7.5.583V21m15 0H3" />
                            </svg>
                        </div>
                    @endif

                    <h1 @class([
                        'fi-simple-header-heading tracking-tight',
                        'text-xl sm:text-3xl font-extrabold text-gray-900 dark:text-white' => $isClassic,
                    ])>
                        {{ $options['title'] ?? 'School E-Presence' }}
                    </h1>

                    <p @class([
                        'fi-simple-header-subheading mt-1.5 sm:mt-2 text-xs sm:text-base max-w-md',
                        'text-gray-600 dark:text-gray-400' => $isClassic,
                    ])>
                        {{ !empty($options['tagline']) ? $options['tagline'] : __('login_appearance.index.default_tagline') }}
                    </p>
                </header>

                <nav class="lp-index-menu" aria-label="{{ __('login_appearance.index.menu_aria_label') }}">

                    {{-- 1. Login Aplikasi --}}
                    <a href="{{ url('/admin/login') }}" class="lp-index-btn group">
                        <div class="lp-index-btn-icon bg-amber-500/10 text-amber-600 dark:bg-amber-400/15 dark:text-amber-400 ring-1 ring-amber-500/25">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                            </svg>
                        </div>
                        <div class="lp-index-btn-content">
                            <span class="lp-index-btn-title">{{ __('login_appearance.index.login_title') }}</span>
                            <span class="lp-index-btn-desc">{{ __('login_appearance.index.login_desc') }}</span>
                        </div>
                        <div class="lp-index-btn-arrow">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </a>

                    {{-- 2. Presensi Kehadiran --}}
                    <a href="{{ url('/scan') }}" class="lp-index-btn group">
                        <div class="lp-index-btn-icon bg-emerald-500/10 text-emerald-600 dark:bg-emerald-400/15 dark:text-emerald-400 ring-1 ring-emerald-500/25">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 21z" />
                            </svg>
                        </div>
                        <div class="lp-index-btn-content">
                            <span class="lp-index-btn-title">{{ __('login_appearance.index.gate_scan_title') }}</span>
                            <span class="lp-index-btn-desc">{{ __('login_appearance.index.gate_scan_desc') }}</span>
                        </div>
                        <div class="lp-index-btn-arrow">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </a>

                    {{-- 3. Presensi Kelas --}}
                    <a href="{{ url('/admin/timetable-sessions') }}" class="lp-index-btn group">
                        <div class="lp-index-btn-icon bg-indigo-500/10 text-indigo-600 dark:bg-indigo-400/15 dark:text-indigo-400 ring-1 ring-indigo-500/25">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5" />
                            </svg>
                        </div>
                        <div class="lp-index-btn-content">
                            <span class="lp-index-btn-title">{{ __('login_appearance.index.class_scan_title') }}</span>
                            <span class="lp-index-btn-desc">{{ __('login_appearance.index.class_scan_desc') }}</span>
                        </div>
                        <div class="lp-index-btn-arrow">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </a>

                </nav>
            </main>

            {{-- Footer (Classic uses inline footer; non-classic themes render .lp-footer inside .lp-scene) --}}
            @if ($isClassic && !empty($options['show_footer']))
                <footer class="mt-8 text-center text-xs text-gray-500 dark:text-gray-400">
                    <p>{{ $options['footer_text'] ?: ('© ' . date('Y') . ' ' . ($options['title'] ?? 'School E-Presence') . '. ' . __('login_appearance.index.footer_rights')) }}</p>
                </footer>
            @endif

        </div>
    </div>

    {{-- Top-Right Controls: Language Switcher & Dark Mode Toggle --}}
    @if (! ($preview ?? false))
        <div class="fixed top-4 right-4 z-50 flex items-center gap-2">
            <x-language-switcher />
            <button
                type="button"
                onclick="(function(){
                    var html = document.documentElement;
                    var isDark = html.classList.toggle('dark');
                    try { localStorage.setItem('filament:theme:mode', isDark ? 'dark' : 'light'); } catch(e){}
                })()"
                class="p-2 rounded-lg bg-white/90 dark:bg-gray-900/90 backdrop-blur border border-slate-200 dark:border-white/15 text-slate-700 dark:text-slate-300 shadow-xs hover:bg-white dark:hover:bg-gray-900 transition flex items-center justify-center cursor-pointer"
                title="{{ __('login_appearance.actions.toggle_dark_mode') }}"
                aria-label="{{ __('login_appearance.actions.toggle_dark_mode') }}"
            >
                <span class="dark:hidden">
                    <svg class="h-4 w-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" /></svg>
                </span>
                <span class="hidden dark:block">
                    <svg class="h-4 w-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                </span>
            </button>
        </div>
    @endif

</body>
</html>

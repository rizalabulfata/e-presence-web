{{--
    Render hook: PanelsRenderHook::BODY_START
    Expects: $theme (string), $options (array), $preview (bool, optional), $isIndex (bool, optional)
--}}
@php
    $theme = in_array($theme ?? 'classic', config('login-appearance.themes'), true) ? $theme : 'classic';
    $o = array_replace(config('login-appearance.defaults'), array_filter($options ?? [], fn ($v) => $v !== null));
    $isPreview = $preview ?? false;
    $isIndexPage = $isIndex ?? false;
@endphp

@if ($theme !== 'classic')
    @include("filament.auth.login.themes.{$theme}", ['o' => $o])
@endif

@if ($isPreview)
    <div class="lp-preview-banner fixed inset-x-0 bottom-0 z-50 px-4 py-1.5 text-center text-xs font-semibold text-white bg-gray-900/90 backdrop-blur-sm" role="note">
        {{ __('login_appearance.preview_banner') }}
    </div>
@elseif (! $isIndexPage)
    {{-- Top-Left Back Link (Login page only) --}}
    <div class="fixed top-4 left-4 z-50">
        <a
            href="{{ route('home') }}"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white/90 px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs backdrop-blur-sm transition hover:bg-white hover:text-slate-950 dark:border-white/15 dark:bg-slate-900/80 dark:text-slate-200 dark:hover:bg-slate-900 dark:hover:text-white"
        >
            <x-filament::icon icon="heroicon-o-arrow-left" class="h-3.5 w-3.5" />
            <span>{{ __('login_appearance.actions.back_home') }}</span>
        </a>
    </div>

    {{-- Top-Right Controls: Language Switcher & Dark Mode Toggle (Login page across all themes) --}}
    <div class="fixed top-4 right-4 z-50 flex items-center gap-2">
        <x-language-switcher />
        <button
            type="button"
            x-data
            x-on:click="$dispatch('theme-changed', $store.theme === 'dark' ? 'light' : 'dark')"
            class="p-2 rounded-lg bg-white/90 dark:bg-slate-900/80 backdrop-blur-sm border border-slate-200 dark:border-white/15 text-slate-700 dark:text-slate-200 shadow-xs hover:bg-white dark:hover:bg-slate-900 transition flex items-center justify-center cursor-pointer"
            title="{{ __('login_appearance.actions.toggle_dark_mode') }}"
            aria-label="{{ __('login_appearance.actions.toggle_dark_mode') }}"
        >
            <span x-show="$store.theme === 'dark'" x-cloak>
                <x-filament::icon icon="heroicon-o-sun" class="h-4 w-4 text-amber-400" />
            </span>
            <span x-show="$store.theme !== 'dark'">
                <x-filament::icon icon="heroicon-o-moon" class="h-4 w-4 text-slate-700 dark:text-slate-200" />
            </span>
        </button>
    </div>
@endif

{{--
    Render hook: PanelsRenderHook::BODY_START
    Expects: $theme (string), $options (array), $preview (bool, optional)
--}}
@php
    $theme = in_array($theme ?? 'classic', config('login-appearance.themes'), true) ? $theme : 'classic';
    $o = array_replace(config('login-appearance.defaults'), array_filter($options ?? [], fn ($v) => $v !== null));
@endphp

@if ($theme !== 'classic')
    @include("filament.auth.login.themes.{$theme}", ['o' => $o])

    @if ($preview ?? false)
        <div class="lp-preview-banner" role="note">{{ __('login_appearance.preview_banner') }}</div>
    @else
        <div class="fixed top-4 right-4 z-50">
            <button
                type="button"
                x-data
                x-on:click="$dispatch('theme-changed', $store.theme === 'dark' ? 'light' : 'dark')"
                class="p-2 rounded-xl bg-white/70 dark:bg-gray-900/70 backdrop-blur border border-gray-200/80 dark:border-gray-800 text-gray-700 dark:text-gray-300 shadow-sm hover:bg-white dark:hover:bg-gray-900 transition flex items-center justify-center cursor-pointer"
                title="{{ __('login_appearance.actions.toggle_dark_mode') }}"
                aria-label="{{ __('login_appearance.actions.toggle_dark_mode') }}"
            >
                <span x-show="$store.theme === 'dark'" x-cloak>
                    <x-filament::icon icon="heroicon-o-sun" class="h-4 w-4 text-amber-400" />
                </span>
                <span x-show="$store.theme !== 'dark'">
                    <x-filament::icon icon="heroicon-o-moon" class="h-4 w-4 text-gray-700 dark:text-gray-300" />
                </span>
            </button>
        </div>
    @endif
@endif

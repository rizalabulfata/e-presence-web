<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Configuration Controls --}}
        <div class="lg:col-span-4 space-y-6">
            {{-- 1. Theme Selection Cards --}}
            <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="mb-4">
                    <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">
                        {{ __('login_appearance.sections.theme_selection') }}
                    </h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('login_appearance.sections.theme_selection_subtitle') }}
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach (\App\Domain\LoginAppearance\Enums\LoginTheme::cases() as $themeCase)
                        @php
                            $isSelected = $theme === $themeCase->value;
                        @endphp
                        <div
                            wire:click="$set('theme', '{{ $themeCase->value }}')"
                            @class([
                                'cursor-pointer rounded-xl p-3.5 transition-all duration-200 border-2 relative flex flex-col justify-between group',
                                'border-primary-600 bg-primary-50/50 dark:bg-primary-950/20 dark:border-primary-500 shadow-md ring-2 ring-primary-500/20' => $isSelected,
                                'border-gray-200 dark:border-gray-800 hover:border-gray-300 dark:hover:border-gray-700 bg-white dark:bg-gray-800/60' => ! $isSelected,
                            ])
                        >
                            {{-- Theme Thumbnail --}}
                            <div class="aspect-[16/10] w-full overflow-hidden rounded-lg bg-gray-100 dark:bg-gray-800 mb-3 border border-gray-200/80 dark:border-gray-700/60 relative">
                                <img
                                    src="/images/login-themes/{{ $themeCase->value }}-{{ $previewThemeMode === 'dark' ? 'dark' : 'light' }}.webp"
                                    alt="{{ $themeCase->label() }}"
                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                    loading="lazy"
                                />
                            </div>

                            <div class="flex items-start justify-between gap-3 mb-2">
                                <div class="flex items-center gap-2">
                                    <div @class([
                                        'p-1.5 rounded-lg',
                                        'bg-primary-500 text-white shadow-sm' => $isSelected,
                                        'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' => ! $isSelected,
                                    ])>
                                        <x-filament::icon :icon="$themeCase->icon()" class="h-4 w-4" />
                                    </div>
                                    <span class="font-bold text-sm text-gray-900 dark:text-white">
                                        {{ $themeCase->label() }}
                                    </span>
                                </div>
                                @if ($isSelected)
                                    <span class="inline-flex items-center rounded-full bg-primary-100 px-2 py-0.5 text-xs font-semibold text-primary-800 dark:bg-primary-900/60 dark:text-primary-300">
                                        {{ __('login_appearance.active_badge') }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                                {{ $themeCase->description() }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- 2. General Identity Options --}}
            <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 space-y-4">
                <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">
                    {{ __('login_appearance.sections.general') }}
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            {{ __('login_appearance.fields.title') }}
                        </label>
                        <input
                            type="text"
                            wire:model.live.debounce.400ms="options.title"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            {{ __('login_appearance.fields.accent_color') }}
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                type="color"
                                wire:model.live.debounce.300ms="options.accent_color"
                                class="h-9 w-12 rounded cursor-pointer border border-gray-300 dark:border-gray-700"
                            />
                            <input
                                type="text"
                                wire:model.live.debounce.400ms="options.accent_color"
                                class="w-full rounded-lg border-gray-300 text-sm font-mono shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        {{ __('login_appearance.fields.tagline') }}
                    </label>
                    <input
                        type="text"
                        wire:model.live.debounce.400ms="options.tagline"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                </div>

                <div class="pt-2 border-t border-gray-100 dark:border-gray-800">
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('login_appearance.fields.show_footer') }}
                        </label>
                        <input
                            type="checkbox"
                            wire:model.live="options.show_footer"
                            class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 h-4 w-4"
                        />
                    </div>
                    @if (! empty($options['show_footer']))
                        <input
                            type="text"
                            wire:model.live.debounce.400ms="options.footer_text"
                            placeholder="{{ __('login_appearance.fields.footer_placeholder') }}"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                    @endif
                </div>
            </div>

            {{-- 3. Form Behavior & Controls --}}
            <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 space-y-3">
                <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white mb-2">
                    {{ __('login_appearance.sections.behavior') }}
                </h3>

                <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <span class="text-sm font-medium text-gray-900 dark:text-white block">
                            {{ __('login_appearance.fields.show_remember_me') }}
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            {{ __('login_appearance.fields.show_remember_me_desc') }}
                        </span>
                    </div>
                    <input
                        type="checkbox"
                        wire:model.live="options.show_remember_me"
                        class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 h-4 w-4"
                    />
                </div>

                <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <span class="text-sm font-medium text-gray-900 dark:text-white block">
                            {{ __('login_appearance.fields.show_password_toggle') }}
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            {{ __('login_appearance.fields.show_password_toggle_desc') }}
                        </span>
                    </div>
                    <input
                        type="checkbox"
                        wire:model.live="options.show_password_toggle"
                        class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 h-4 w-4"
                    />
                </div>

                <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <span class="text-sm font-medium text-gray-900 dark:text-white block">
                            {{ __('login_appearance.fields.show_forgot_password') }}
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            {{ __('login_appearance.fields.show_forgot_password_desc') }}
                        </span>
                    </div>
                    <input
                        type="checkbox"
                        wire:model.live="options.show_forgot_password"
                        class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 h-4 w-4"
                    />
                </div>

                <div class="flex items-center justify-between py-2">
                    <div>
                        <span class="text-sm font-medium text-gray-900 dark:text-white block">
                            {{ __('login_appearance.fields.caps_hint') }}
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            {{ __('login_appearance.fields.caps_hint_desc') }}
                        </span>
                    </div>
                    <input
                        type="checkbox"
                        wire:model.live="options.caps_hint"
                        class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 h-4 w-4"
                    />
                </div>
            </div>

            {{-- 4. Theme-Specific Controls --}}
            @if ($theme === 'retro')
                <div class="fi-section rounded-xl bg-amber-50/60 border border-amber-200/80 p-6 shadow-sm dark:bg-amber-950/20 dark:border-amber-800/40 space-y-4">
                    <h3 class="text-base font-semibold text-amber-950 dark:text-amber-200 flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-newspaper" class="h-5 w-5 text-amber-700 dark:text-amber-400" />
                        {{ __('login_appearance.sections.retro_options') }}
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                {{ __('login_appearance.fields.paper_tone') }}
                            </label>
                            <select
                                wire:model.live="options.paper_tone"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            >
                                <option value="manila">{{ __('login_appearance.fields.paper_tones.manila') }}</option>
                                <option value="sepia">{{ __('login_appearance.fields.paper_tones.sepia') }}</option>
                                <option value="gray">{{ __('login_appearance.fields.paper_tones.gray') }}</option>
                            </select>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    {{ __('login_appearance.fields.grain_intensity') }}
                                </label>
                                <span class="text-xs font-mono font-bold text-amber-800 dark:text-amber-300">
                                    {{ $options['grain_intensity'] ?? 35 }}%
                                </span>
                            </div>
                            <input
                                type="range"
                                min="0"
                                max="100"
                                wire:model.live.debounce.150ms="options.grain_intensity"
                                class="w-full accent-amber-700 h-2 bg-amber-200 rounded-lg cursor-pointer dark:bg-gray-700"
                            />
                        </div>
                    </div>

                    <div class="pt-2 border-t border-amber-200/60 dark:border-amber-800/40">
                        <div class="flex items-center justify-between mb-2">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('login_appearance.fields.show_stamp') }}
                            </label>
                            <input
                                type="checkbox"
                                wire:model.live="options.show_stamp"
                                class="rounded border-gray-300 text-amber-700 focus:ring-amber-600 h-4 w-4"
                            />
                        </div>
                        @if (! empty($options['show_stamp']))
                            <input
                                type="text"
                                wire:model.live.debounce.400ms="options.stamp_text"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm font-mono uppercase tracking-wider dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            />
                        @endif
                    </div>
                </div>
            @elseif ($theme === 'animated')
                <div class="fi-section rounded-xl bg-cyan-50/60 border border-cyan-200/80 p-6 shadow-sm dark:bg-cyan-950/20 dark:border-cyan-800/40 space-y-4">
                    <h3 class="text-base font-semibold text-cyan-950 dark:text-cyan-200 flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-sparkles" class="h-5 w-5 text-cyan-700 dark:text-cyan-400" />
                        {{ __('login_appearance.sections.animated_options') }}
                    </h3>

                    <div class="flex items-center justify-between pb-2 border-b border-cyan-200/60 dark:border-cyan-800/40">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('login_appearance.fields.animation_enabled') }}
                        </label>
                        <input
                            type="checkbox"
                            wire:model.live="options.animation_enabled"
                            class="rounded border-gray-300 text-cyan-600 focus:ring-cyan-500 h-4 w-4"
                        />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                {{ __('login_appearance.fields.animation_style') }}
                            </label>
                            <select
                                wire:model.live="options.animation_style"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            >
                                <option value="aurora">{{ __('login_appearance.fields.animation_styles.aurora') }}</option>
                                <option value="signal">{{ __('login_appearance.fields.animation_styles.signal') }}</option>
                                <option value="particles">{{ __('login_appearance.fields.animation_styles.particles') }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                {{ __('login_appearance.fields.animation_speed') }}
                            </label>
                            <select
                                wire:model.live="options.animation_speed"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            >
                                <option value="slow">{{ __('login_appearance.fields.animation_speeds.slow') }}</option>
                                <option value="normal">{{ __('login_appearance.fields.animation_speeds.normal') }}</option>
                                <option value="fast">{{ __('login_appearance.fields.animation_speeds.fast') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">
                                {{ __('login_appearance.fields.color_a') }}
                            </label>
                            <div class="flex items-center gap-2">
                                <input
                                    type="color"
                                    wire:model.live.debounce.300ms="options.color_a"
                                    class="h-8 w-10 rounded cursor-pointer border"
                                />
                                <input
                                    type="text"
                                    wire:model.live.debounce.400ms="options.color_a"
                                    class="w-full text-xs font-mono rounded border-gray-300 dark:bg-gray-800 dark:text-white"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">
                                {{ __('login_appearance.fields.color_b') }}
                            </label>
                            <div class="flex items-center gap-2">
                                <input
                                    type="color"
                                    wire:model.live.debounce.300ms="options.color_b"
                                    class="h-8 w-10 rounded cursor-pointer border"
                                />
                                <input
                                    type="text"
                                    wire:model.live.debounce.400ms="options.color_b"
                                    class="w-full text-xs font-mono rounded border-gray-300 dark:bg-gray-800 dark:text-white"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            @elseif ($theme === 'modern')
                <div class="fi-section rounded-xl bg-indigo-50/60 border border-indigo-200/80 p-6 shadow-sm dark:bg-indigo-950/20 dark:border-indigo-800/40 space-y-4">
                    <h3 class="text-base font-semibold text-indigo-950 dark:text-indigo-200 flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-window" class="h-5 w-5 text-indigo-700 dark:text-indigo-400" />
                        {{ __('login_appearance.sections.modern_options') }}
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                {{ __('login_appearance.fields.layout') }}
                            </label>
                            <select
                                wire:model.live="options.layout"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            >
                                <option value="split">{{ __('login_appearance.fields.layouts.split') }}</option>
                                <option value="centered">{{ __('login_appearance.fields.layouts.centered') }}</option>
                            </select>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    {{ __('login_appearance.fields.overlay_opacity') }}
                                </label>
                                <span class="text-xs font-mono font-bold text-indigo-800 dark:text-indigo-300">
                                    {{ $options['overlay_opacity'] ?? 60 }}%
                                </span>
                            </div>
                            <input
                                type="range"
                                min="0"
                                max="100"
                                wire:model.live.debounce.150ms="options.overlay_opacity"
                                class="w-full accent-indigo-700 h-2 bg-indigo-200 rounded-lg cursor-pointer dark:bg-gray-700"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-indigo-200/60 dark:border-indigo-800/40">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('login_appearance.fields.glass_effect') }}
                            </span>
                            <input
                                type="checkbox"
                                wire:model.live="options.glass_effect"
                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4"
                            />
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('login_appearance.fields.show_feature_highlights') }}
                            </span>
                            <input
                                type="checkbox"
                                wire:model.live="options.show_feature_highlights"
                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4"
                            />
                        </div>
                    </div>
                </div>
            @endif

            {{-- 5. Action Buttons --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        wire:click="save"
                        class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-primary-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 transition"
                    >
                        <x-filament::icon icon="heroicon-o-check" class="h-4 w-4 mr-2" />
                        {{ __('login_appearance.actions.save') }}
                    </button>

                    <button
                        type="button"
                        wire:click="resetToDefault"
                        wire:confirm="{{ __('login_appearance.actions.reset_confirm') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition"
                    >
                        <x-filament::icon icon="heroicon-o-arrow-path" class="h-4 w-4 mr-1.5" />
                        {{ __('login_appearance.actions.reset') }}
                    </button>
                </div>

                @if ($lastUpdated = $this->getLastUpdatedInfo())
                    <span class="text-xs text-gray-400 dark:text-gray-500">
                        {{ __('login_appearance.preview.last_updated', ['time' => $lastUpdated]) }}
                    </span>
                @endif
            </div>
        </div>

        {{-- Right Column: Live Preview Panel --}}
        <div class="lg:col-span-8 sticky top-24 space-y-3">
            <div class="fi-section rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center justify-between mb-3 pb-3 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                        <span class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ __('login_appearance.sections.preview') }}
                        </span>

                        {{-- Page Target Switcher: Index vs Login --}}
                        <div class="ml-2 flex items-center gap-1 bg-gray-100 dark:bg-gray-800 p-0.5 rounded-lg border border-gray-200 dark:border-gray-700">
                            <button
                                type="button"
                                wire:click="$set('previewTarget', 'index')"
                                @class([
                                    'px-2.5 py-1 rounded-md text-xs font-semibold transition cursor-pointer',
                                    'bg-white text-primary-600 shadow-sm dark:bg-gray-700 dark:text-primary-300' => ($previewTarget ?? 'index') === 'index',
                                    'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' => ($previewTarget ?? 'index') !== 'index',
                                ])
                            >
                                {{ __('login_appearance.preview.target_index') }}
                            </button>
                            <button
                                type="button"
                                wire:click="$set('previewTarget', 'login')"
                                @class([
                                    'px-2.5 py-1 rounded-md text-xs font-semibold transition cursor-pointer',
                                    'bg-white text-primary-600 shadow-sm dark:bg-gray-700 dark:text-primary-300' => ($previewTarget ?? 'index') === 'login',
                                    'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' => ($previewTarget ?? 'index') !== 'login',
                                ])
                            >
                                {{ __('login_appearance.preview.target_login') }}
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            wire:click="$set('previewDevice', 'desktop')"
                            @class([
                                'p-1.5 rounded-md transition',
                                'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-white' => $previewDevice === 'desktop',
                                'text-gray-400 hover:text-gray-600 dark:hover:text-gray-200' => $previewDevice !== 'desktop',
                            ])
                            title="{{ __('login_appearance.actions.device_desktop') }}"
                        >
                            <x-filament::icon icon="heroicon-o-computer-desktop" class="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            wire:click="$set('previewDevice', 'mobile')"
                            @class([
                                'p-1.5 rounded-md transition',
                                'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-white' => $previewDevice === 'mobile',
                                'text-gray-400 hover:text-gray-600 dark:hover:text-gray-200' => $previewDevice !== 'mobile',
                            ])
                            title="{{ __('login_appearance.actions.device_mobile') }}"
                        >
                            <x-filament::icon icon="heroicon-o-device-phone-mobile" class="h-4 w-4" />
                        </button>

                        <div class="h-4 w-px bg-gray-200 dark:bg-gray-700 mx-1"></div>

                        {{-- Light / Dark Mode Toggle for Preview --}}
                        <button
                            type="button"
                            wire:click="$set('previewThemeMode', '{{ $previewThemeMode === 'dark' ? 'light' : 'dark' }}')"
                            @class([
                                'px-2 py-1 rounded-md transition flex items-center gap-1.5 text-xs font-semibold',
                                'bg-gray-900 text-amber-400 dark:bg-gray-800 dark:text-amber-300 ring-1 ring-amber-500/30' => $previewThemeMode === 'dark',
                                'bg-gray-100 text-gray-700 hover:text-gray-900 dark:bg-gray-800 dark:text-gray-300' => $previewThemeMode !== 'dark',
                            ])
                            title="{{ $previewThemeMode === 'dark' ? __('login_appearance.actions.mode_light') : __('login_appearance.actions.mode_dark') }}"
                        >
                            @if ($previewThemeMode === 'dark')
                                <x-filament::icon icon="heroicon-o-moon" class="h-4 w-4 text-amber-400" />
                                <span>{{ __('login_appearance.preview.mode_dark_short') }}</span>
                            @else
                                <x-filament::icon icon="heroicon-o-sun" class="h-4 w-4 text-amber-500" />
                                <span>{{ __('login_appearance.preview.mode_light_short') }}</span>
                            @endif
                        </button>

                        <a
                            href="{{ $this->getPreviewUrl() }}"
                            target="_blank"
                            class="p-1.5 rounded-md text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 transition ml-1"
                            title="{{ __('login_appearance.actions.open_tab') }}"
                        >
                            <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" class="h-4 w-4" />
                        </a>
                    </div>
                </div>

                {{-- IFrame Container --}}
                <div class="flex justify-center bg-gray-100 dark:bg-gray-950 p-2 rounded-lg border border-gray-200 dark:border-gray-800">
                    <div
                        @class([
                            'transition-all duration-300 overflow-hidden shadow-lg border border-gray-300 dark:border-gray-800 bg-white rounded-lg',
                            'w-full h-[620px]' => $previewDevice === 'desktop',
                            'w-[375px] h-[667px] rounded-2xl ring-4 ring-gray-800' => $previewDevice === 'mobile',
                        ])
                    >
                        <iframe
                            wire:key="preview-iframe-{{ $theme }}-{{ $previewTarget ?? 'index' }}-{{ $previewThemeMode }}-{{ $previewDevice }}-{{ md5(json_encode($options)) }}"
                            src="{{ $this->getPreviewUrl() }}"
                            class="w-full h-full border-0 select-none"
                        ></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>

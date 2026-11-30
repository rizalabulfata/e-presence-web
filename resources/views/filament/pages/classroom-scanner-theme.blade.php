<x-filament-panels::page>
    @php
        $themeDefs = $this->getThemeDefinitions();
        $activeThemeDef = $themeDefs[$selectedTheme] ?? $themeDefs['playful'];
        $currentScreenshots = $this->getCurrentScreenshots();
        $isPersisted = $this->isThemePersisted();
    @endphp

    <div class="space-y-6">
        {{-- Unified Control Header --}}
        <div class="rounded-2xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-5 shadow-xs">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                {{-- Theme Info & Status --}}
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-primary-50 dark:bg-primary-950/50 text-2xl flex items-center justify-center border border-primary-200 dark:border-primary-800 shadow-xs">
                        {{ $activeThemeDef['icon'] }}
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-lg font-bold text-gray-950 dark:text-white">
                                {{ $activeThemeDef['title'] }}
                            </h2>
                            @if($isPersisted)
                                <x-filament::badge color="success" icon="heroicon-m-check">
                                    Aktif di Presensi Kelas
                                </x-filament::badge>
                            @else
                                <x-filament::badge color="warning" icon="heroicon-m-clock">
                                    Belum Disimpan
                                </x-filament::badge>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ $activeThemeDef['subtitle'] }} &bull; Tema untuk halaman presensi mata pelajaran <code>/scan/{kode}</code>
                        </p>
                    </div>
                </div>

                {{-- Quick Theme Switcher & Actions --}}
                <div class="flex flex-wrap items-center gap-3">
                    {{-- Theme Segmented Toggle --}}
                    <div class="inline-flex p-1 rounded-xl bg-gray-100 dark:bg-white/5 border border-gray-200/80 dark:border-white/10 text-xs font-semibold">
                        <button
                            type="button"
                            wire:click="selectTheme('playful')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition {{ $selectedTheme === 'playful' ? 'bg-white dark:bg-gray-800 text-primary-600 dark:text-primary-400 shadow-xs font-bold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' }}"
                        >
                            <span>🐱 Playful</span>
                        </button>
                        <button
                            type="button"
                            wire:click="selectTheme('modern_dark')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition {{ $selectedTheme === 'modern_dark' ? 'bg-white dark:bg-gray-800 text-primary-600 dark:text-primary-400 shadow-xs font-bold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' }}"
                        >
                            <span>⚡ Modern Dark</span>
                        </button>
                        <button
                            type="button"
                            wire:click="selectTheme('retro')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition {{ $selectedTheme === 'retro' ? 'bg-white dark:bg-gray-800 text-primary-600 dark:text-primary-400 shadow-xs font-bold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' }}"
                        >
                            <span>📻 Retro Vintage</span>
                        </button>
                    </div>

                    {{-- Save Button --}}
                    <x-filament::button
                        wire:click="save"
                        wire:loading.attr="disabled"
                        size="md"
                        icon="heroicon-m-check"
                    >
                        <span wire:loading.remove wire:target="save">Terapkan Tema Kelas</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </x-filament::button>
                </div>
            </div>
        </div>

        {{-- Theme Comparison & Selection Cards --}}
        <div class="space-y-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                Pilih Tampilan untuk Presensi Kelas / Mata Pelajaran
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach($themeDefs as $themeKey => $tDef)
                    @php
                        $tScreenshots = $this->getThemeScreenshots($themeKey);
                        $isSelected = $selectedTheme === $themeKey;
                        $firstImage = $tScreenshots[0]['url'] ?? null;
                    @endphp
                    <div
                        wire:click="selectTheme('{{ $themeKey }}')"
                        class="cursor-pointer rounded-2xl border-2 transition-all p-5 flex flex-col justify-between space-y-4 {{ $isSelected ? 'border-primary-500 ring-4 ring-primary-500/10 bg-primary-50/10 dark:bg-primary-950/20 shadow-md' : 'border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 hover:border-gray-300 dark:hover:border-white/20' }}"
                    >
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-gray-100 dark:bg-white/10 flex items-center justify-center text-xl">
                                        {{ $tDef['icon'] }}
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-gray-950 dark:text-white">
                                            {{ $tDef['title'] }}
                                        </h4>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $tDef['subtitle'] }}
                                        </p>
                                    </div>
                                </div>

                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-gray-300">
                                    {{ $tDef['badge'] }}
                                </span>
                            </div>

                            <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                                {{ $tDef['description'] }}
                            </p>

                            <div class="flex flex-wrap gap-1.5 pt-1">
                                @foreach($tDef['tags'] as $tag)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-gray-100 dark:bg-white/5 text-gray-700 dark:text-gray-300">
                                        <span class="w-1 h-1 rounded-full bg-primary-500"></span>
                                        {{ $tag }}
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <div class="pt-3 border-t border-gray-100 dark:border-white/5 flex items-center justify-between">
                            <span class="text-xs font-mono text-gray-400">Tema Presensi Kelas</span>
                            <button
                                type="button"
                                wire:click.stop="selectTheme('{{ $themeKey }}')"
                                class="text-xs font-bold px-3 py-1.5 rounded-lg transition {{ $isSelected ? 'bg-primary-600 text-white' : 'bg-gray-100 hover:bg-gray-200 dark:bg-white/10 dark:hover:bg-white/15 text-gray-800 dark:text-gray-200' }}"
                            >
                                {{ $isSelected ? '✓ Tema Terpilih' : 'Pilih Tema Ini' }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Helper Box --}}
        <div class="rounded-xl p-4 bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-white/10 flex items-start gap-3 text-xs text-gray-600 dark:text-gray-400">
            <x-filament::icon icon="heroicon-o-information-circle" class="w-5 h-5 text-primary-500 shrink-0 mt-0.5" />
            <div>
                <span class="font-bold text-gray-900 dark:text-white">Pemisahan Tema Kiosk vs Scanner Kelas:</span>
                Pengaturan di halaman ini khusus mengatur tema antarmuka pada pemindaian presensi mata pelajaran / sesi kelas (<code class="font-mono bg-gray-200/70 dark:bg-white/10 px-1 py-0.5 rounded">/scan/{kode}</code>), terpisah dari terminal presensi gerbang sekolah (<code class="font-mono bg-gray-200/70 dark:bg-white/10 px-1 py-0.5 rounded">/scan</code>).
            </div>
        </div>
    </div>
</x-filament-panels::page>

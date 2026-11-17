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
                                    Aktif di Kiosk
                                </x-filament::badge>
                            @else
                                <x-filament::badge color="warning" icon="heroicon-m-clock">
                                    Belum Disimpan
                                </x-filament::badge>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ $activeThemeDef['subtitle'] }} &bull; <span class="font-mono text-primary-600 dark:text-primary-400">{{ count($currentScreenshots) }} screenshot di public/ss/{{ $selectedTheme }}/</span>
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
                        <span wire:loading.remove wire:target="save">Terapkan Tema</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </x-filament::button>

                    {{-- Open Kiosk /scan --}}
                    <a
                        href="/scan"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 dark:bg-white/10 dark:hover:bg-white/15 text-gray-800 dark:text-gray-200 transition"
                    >
                        <span>Buka /scan</span>
                        <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="w-3.5 h-3.5" />
                    </a>
                </div>
            </div>
        </div>

        {{-- Full-Width Cinema Showcase Gallery --}}
        <div class="rounded-2xl border border-gray-200 dark:border-white/10 bg-slate-950 overflow-hidden shadow-lg">
            @if(count($currentScreenshots) > 0)
                <div
                    x-data="{
                        active: @entangle('activeSlide').live,
                        total: {{ count($currentScreenshots) }},
                        images: {{ Js::from($currentScreenshots) }},
                        next() { this.active = (this.active + 1) % this.total; },
                        prev() { this.active = (this.active - 1 + this.total) % this.total; }
                    }"
                    class="relative w-full select-none"
                >
                    {{-- Main Screenshot Viewport (Zero outer padding, full width & object-contain) --}}
                    <div class="relative w-full h-[460px] sm:h-[540px] lg:h-[620px] bg-slate-950 flex items-center justify-center overflow-hidden">
                        <template x-for="(img, idx) in images" :key="idx">
                            <div
                                x-show="active === idx"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 scale-[0.99]"
                                x-transition:enter-end="opacity-100 scale-100"
                                class="absolute inset-0 w-full h-full flex items-center justify-center p-2 sm:p-4"
                            >
                                <img
                                    :src="img.url"
                                    :alt="img.filename"
                                    class="max-w-full max-h-full object-contain rounded-lg shadow-2xl"
                                    loading="lazy"
                                />
                            </div>
                        </template>

                        {{-- Floating Glass Status Header (inside image canvas) --}}
                        <div class="absolute top-4 inset-x-4 flex items-center justify-between pointer-events-none z-10">
                            <div class="flex items-center gap-2">
                                <span class="px-3 py-1 rounded-lg bg-black/70 backdrop-blur-md text-xs font-mono font-bold text-white shadow-sm border border-white/10">
                                    <span x-text="active + 1"></span> / <span x-text="total"></span>
                                </span>
                                <span class="px-3 py-1 rounded-lg bg-black/70 backdrop-blur-md text-xs font-mono text-amber-300 shadow-sm border border-white/10">
                                    <span x-text="images[active]?.filename"></span>
                                </span>
                            </div>

                            <a
                                :href="images[active]?.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="pointer-events-auto inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-black/70 hover:bg-black/90 backdrop-blur-md text-xs font-semibold text-white transition shadow-sm border border-white/10"
                            >
                                <span>Ukuran Penuh</span>
                                <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="w-3.5 h-3.5" />
                            </a>
                        </div>

                        {{-- Prev Navigation Button --}}
                        <button
                            type="button"
                            x-show="total > 1"
                            @click.stop="prev()"
                            class="absolute left-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-black/60 hover:bg-black/90 text-white flex items-center justify-center transition-all opacity-80 hover:opacity-100 shadow-2xl border border-white/10 z-10"
                            title="Sebelumnya"
                        >
                            <x-filament::icon icon="heroicon-m-chevron-left" class="w-6 h-6" />
                        </button>

                        {{-- Next Navigation Button --}}
                        <button
                            type="button"
                            x-show="total > 1"
                            @click.stop="next()"
                            class="absolute right-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-black/60 hover:bg-black/90 text-white flex items-center justify-center transition-all opacity-80 hover:opacity-100 shadow-2xl border border-white/10 z-10"
                            title="Selanjutnya"
                        >
                            <x-filament::icon icon="heroicon-m-chevron-right" class="w-6 h-6" />
                        </button>

                        {{-- Bottom Floating Dots --}}
                        <div class="absolute bottom-4 inset-x-0 flex items-center justify-center pointer-events-none z-10">
                            <div class="px-3.5 py-1.5 rounded-full bg-black/70 backdrop-blur-md border border-white/10 flex items-center gap-2 pointer-events-auto shadow-md">
                                <template x-for="(img, idx) in images" :key="idx">
                                    <button
                                        type="button"
                                        @click.stop="active = idx"
                                        class="h-2 rounded-full transition-all"
                                        :class="active === idx ? 'w-7 bg-primary-400' : 'w-2 bg-white/40 hover:bg-white/75'"
                                        :title="'Slide ' + (idx + 1)"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Horizontal Thumbnails Bar --}}
                    @if(count($currentScreenshots) > 1)
                        <div class="px-4 py-3 bg-slate-900 border-t border-slate-800 flex items-center justify-center gap-3 overflow-x-auto">
                            <template x-for="(img, idx) in images" :key="idx">
                                <button
                                    type="button"
                                    @click.stop="active = idx"
                                    class="group relative shrink-0 w-28 h-18 rounded-xl overflow-hidden border-2 transition-all bg-slate-950"
                                    :class="active === idx ? 'border-primary-500 ring-2 ring-primary-500/40 scale-105 shadow-md' : 'border-slate-800 opacity-60 hover:opacity-100 hover:border-slate-700'"
                                >
                                    <img :src="img.url" :alt="img.filename" class="w-full h-full object-cover" />
                                    <div class="absolute inset-x-0 bottom-0 px-1 py-0.5 bg-black/80 text-[10px] font-mono text-center text-white/90 truncate">
                                        <span x-text="img.filename"></span>
                                    </div>
                                </button>
                            </template>
                        </div>
                    @endif
                </div>
            @else
                {{-- Empty State --}}
                <div class="w-full h-[400px] flex flex-col items-center justify-center p-8 text-center text-gray-400">
                    <x-filament::icon icon="heroicon-o-photo" class="w-12 h-12 text-gray-500 mb-3" />
                    <h4 class="text-sm font-bold text-gray-200">
                        Belum ada screenshot di <code class="font-mono text-primary-400">public/ss/{{ $selectedTheme }}/</code>
                    </h4>
                    <p class="text-xs text-gray-400 max-w-md mt-1.5">
                        Simpan gambar tangkapan layar dengan nama <code class="font-mono font-bold text-white">1.png</code>, <code class="font-mono font-bold text-white">2.png</code>, dst. Sistem akan otomatis memuatnya di slider ini.
                    </p>
                </div>
            @endif
        </div>

        {{-- Theme Comparison Cards (2 Columns) --}}
        <div>
            <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-3">
                Karakteristik & Varian Tema
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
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
                            <span class="text-xs font-mono text-gray-400">Folder: public/ss/{{ $themeKey }}/ ({{ count($tScreenshots) }} file)</span>
                            <button
                                type="button"
                                wire:click.stop="selectTheme('{{ $themeKey }}')"
                                class="text-xs font-bold px-3 py-1.5 rounded-lg transition {{ $isSelected ? 'bg-primary-600 text-white' : 'bg-gray-100 hover:bg-gray-200 dark:bg-white/10 dark:hover:bg-white/15 text-gray-800 dark:text-gray-200' }}"
                            >
                                {{ $isSelected ? '✓ Sedang Tampil di Galeri' : 'Tampilkan di Galeri' }}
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
                <span class="font-bold text-gray-900 dark:text-white">Auto-Detect Screenshot:</span>
                Tangkapan layar di atas otomatis membaca gambar dari <code class="font-mono bg-gray-200/70 dark:bg-white/10 px-1 py-0.5 rounded">public/ss/playful/</code>, <code class="font-mono bg-gray-200/70 dark:bg-white/10 px-1 py-0.5 rounded">public/ss/modern_dark/</code>, dan <code class="font-mono bg-gray-200/70 dark:bg-white/10 px-1 py-0.5 rounded">public/ss/retro/</code> dengan format penamaan <code class="font-mono">1.png</code>, <code class="font-mono">2.png</code>, <code class="font-mono">3.png</code>, dst. Anda dapat menambah atau mengganti file gambar langsung di folder tersebut.
            </div>
        </div>
    </div>
</x-filament-panels::page>

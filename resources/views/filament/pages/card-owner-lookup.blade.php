<x-filament-panels::page>
    <div class="space-y-6 max-w-2xl mx-auto">
        <x-filament::section
            heading="Pencarian Identitas Pemilik Kartu"
            description="Pindai kartu RFID untuk melihat status kartu dan nama pemilik (disamarkan demi privasi). Aksi ini dilindungi izin khusus, dibatasi kuota (rate-limit), dan dicatat dalam audit log."
            icon="heroicon-o-magnifying-glass"
        >
            <form wire:submit.prevent="lookup" class="space-y-4">
                <x-filament::input.wrapper>
                    <x-filament::input
                        type="password"
                        wire:model="scanInput"
                        autofocus
                        autocomplete="off"
                        placeholder="Tempelkan kartu pada scanner..."
                        class="text-center font-mono text-lg"
                    />
                </x-filament::input.wrapper>

                <div class="flex justify-center">
                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-magnifying-glass"
                        color="primary"
                    >
                        Cari Pemilik Kartu
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        @if($lookupResult)
            <x-filament::section
                heading="Hasil Pemeriksaan Kartu"
                icon="heroicon-o-identification"
            >
                @if($lookupResult['found'])
                    <x-slot name="headerEnd">
                        <x-filament::badge
                            :color="$lookupResult['status'] === 'active' ? 'success' : 'warning'"
                        >
                            {{ $lookupResult['status_label'] }}
                        </x-filament::badge>
                    </x-slot>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="bg-gray-50 dark:bg-white/5 p-3 rounded-lg border border-gray-100 dark:border-white/5">
                            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Pemilik Kartu (Disamarkan)</dt>
                            <dd class="mt-1 text-base font-bold text-gray-950 dark:text-white">{{ $lookupResult['owner_name'] }}</dd>
                        </div>

                        <div class="bg-gray-50 dark:bg-white/5 p-3 rounded-lg border border-gray-100 dark:border-white/5">
                            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Peran & Rombel</dt>
                            <dd class="mt-1 text-sm font-semibold text-gray-950 dark:text-white">{{ $lookupResult['type'] }} &bull; {{ $lookupResult['group'] }}</dd>
                        </div>

                        <div class="bg-gray-50 dark:bg-white/5 p-3 rounded-lg border border-gray-100 dark:border-white/5">
                            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Nomor Fisik / Label</dt>
                            <dd class="mt-1 font-mono text-sm text-gray-700 dark:text-gray-300">{{ $lookupResult['card_number'] }}</dd>
                        </div>

                        <div class="bg-gray-50 dark:bg-white/5 p-3 rounded-lg border border-gray-100 dark:border-white/5">
                            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Masked UID</dt>
                            <dd class="mt-1 font-mono text-sm text-gray-700 dark:text-gray-300">{{ $lookupResult['preview'] }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 pt-3 border-t border-gray-200 dark:border-white/10 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                        <span>Pemeriksaan dicatat pada audit log sistem.</span>
                        <x-filament::button
                            wire:click="$set('lookupResult', null)"
                            color="gray"
                            size="xs"
                            icon="heroicon-o-arrow-path"
                        >
                            Reset
                        </x-filament::button>
                    </div>
                @else
                    <div class="text-center py-4">
                        <x-filament::empty-state
                            icon="heroicon-o-question-mark-circle"
                            heading="Kartu Belum Dikenali"
                            description="{{ $lookupResult['message'] }}"
                        />
                    </div>
                @endif
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>

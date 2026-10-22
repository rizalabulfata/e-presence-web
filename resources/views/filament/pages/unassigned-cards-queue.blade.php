<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section
            heading="Daftar Kartu Belum Terdaftar yang Pernah Di-tap di Kiosk"
            description="Kartu-kartu berikut menghasilkan event scan tak dikenal (unrecognized) di gerbang scanner. Anda dapat langsung menugaskannya kepada siswa atau staf tanpa perlu memindai ulang kartu fisik."
            icon="heroicon-o-inbox-stack"
        >
            <div class="overflow-x-auto -mx-6 -mb-6">
                <table class="fi-ta-table w-full text-start divide-y divide-gray-200 dark:divide-white/5">
                    <thead class="bg-gray-50 dark:bg-white/5">
                        <tr>
                            <th class="px-4 py-3.5 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Hash Kredensial</th>
                            <th class="px-4 py-3.5 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Jumlah Tap</th>
                            <th class="px-4 py-3.5 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Pertama Terlihat</th>
                            <th class="px-4 py-3.5 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Terakhir Terlihat</th>
                            <th class="px-4 py-3.5 text-end text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                        @forelse($this->queueItems as $item)
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                <td class="px-4 py-3.5 font-mono text-xs font-medium text-gray-950 dark:text-white">
                                    {{ substr($item->credential_hash, 0, 16) }}...
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-filament::badge color="warning" size="sm">
                                        {{ $item->scan_count }} kali tap
                                    </x-filament::badge>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-gray-500 dark:text-gray-400">
                                    {{ \Carbon\Carbon::parse($item->first_seen_at)->format('d M Y H:i') }}
                                </td>
                                <td class="px-4 py-3.5 text-xs text-gray-500 dark:text-gray-400">
                                    {{ \Carbon\Carbon::parse($item->last_seen_at)->format('d M Y H:i') }}
                                </td>
                                <td class="px-4 py-3.5 text-end space-x-2">
                                    <x-filament::button
                                        type="button"
                                        wire:click="openAssignModal('{{ $item->credential_hash }}')"
                                        size="xs"
                                        color="primary"
                                        icon="heroicon-o-user-plus"
                                    >
                                        Tugaskan
                                    </x-filament::button>

                                    <x-filament::button
                                        type="button"
                                        wire:click="ignoreHash('{{ $item->credential_hash }}')"
                                        wire:confirm="Yakin ingin mengabaikan kartu ini dari antrean?"
                                        size="xs"
                                        color="gray"
                                        icon="heroicon-o-eye-slash"
                                    >
                                        Abaikan
                                    </x-filament::button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12">
                                    <x-filament::empty-state
                                        icon="heroicon-o-inbox"
                                        heading="Antrean Kosong"
                                        description="Tidak ada kartu tak dikenal yang sedang mengantre saat ini."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        {{-- Assign Modal --}}
        @if($isAssignModalOpen)
            <x-filament::modal
                id="assign-card-modal"
                :visible="true"
                heading="Tugaskan Kartu ke Pengguna"
                icon="heroicon-o-credit-card"
                width="md"
            >
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Hash Kredensial Kartu:</label>
                        <code class="block text-xs bg-gray-100 dark:bg-white/5 p-2 rounded truncate text-gray-800 dark:text-gray-200 font-mono">
                            {{ $selectedHash }}
                        </code>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            Nomor Fisik Kartu / Label Tercetak (Opsional)
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="text"
                                wire:model="cardNumber"
                                placeholder="cth. CRD-00456"
                                class="font-mono text-sm"
                            />
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            Cari Siswa / Staf Penerima
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="text"
                                wire:model.live.debounce.300ms="personSearchQuery"
                                placeholder="Ketik nama atau NIS / NIP..."
                                class="text-sm"
                            />
                        </x-filament::input.wrapper>

                        <div class="mt-2 max-h-48 overflow-y-auto space-y-1 border border-gray-200 dark:border-white/10 rounded-lg p-2">
                            @forelse($this->availablePersons as $p)
                                <label class="flex items-center space-x-3 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-white/5 cursor-pointer {{ $selectedPersonId === $p->id ? 'bg-primary-50 dark:bg-primary-950/60' : '' }}">
                                    <input
                                        type="radio"
                                        name="selectedPerson"
                                        wire:model="selectedPersonId"
                                        value="{{ $p->id }}"
                                        class="text-primary-600 focus:ring-primary-500"
                                    />
                                    <div class="truncate text-xs">
                                        <span class="font-semibold text-gray-950 dark:text-white">{{ $p->name }}</span>
                                        <span class="text-gray-500 dark:text-gray-400">({{ $p->identifier_number }} &bull; {{ $p->type === 'student' ? 'Siswa' : 'Staf' }})</span>
                                    </div>
                                </label>
                            @empty
                                <div class="p-3 text-center text-xs text-gray-400">
                                    Tidak ada pengguna ditemukan.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <x-slot name="footer">
                    <div class="flex items-center justify-end gap-3">
                        <x-filament::button
                            type="button"
                            wire:click="closeAssignModal"
                            color="gray"
                        >
                            Batal
                        </x-filament::button>

                        <x-filament::button
                            type="button"
                            wire:click="assignCard"
                            color="primary"
                            icon="heroicon-o-check"
                        >
                            Simpan Penugasan
                        </x-filament::button>
                    </div>
                </x-slot>
            </x-filament::modal>
        @endif
    </div>
</x-filament-panels::page>

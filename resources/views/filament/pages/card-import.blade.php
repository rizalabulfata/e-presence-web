<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section
            heading="Impor Data Penugasan Kartu Siswa & Staf dari CSV"
            description="Unggah berkas CSV untuk mendaftarkan dan memetakan kartu ke siswa atau staf secara massal."
            icon="heroicon-o-arrow-up-tray"
        >
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Gunakan template CSV dengan urutan kolom: <code class="bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded font-mono text-xs">identifier_number, raw_uid, card_number</code>.
            </p>

            <div class="mt-3 flex items-center gap-2 text-xs text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 p-3 rounded-lg">
                <x-filament::icon icon="heroicon-o-shield-check" class="w-4 h-4 text-amber-600 shrink-0" />
                <span>Keamanan Data: File CSV yang diunggah dan seluruh plaintext UID akan langsung dimusnahkan secara permanen setelah pemrosesan hash server selesai.</span>
            </div>
        </x-filament::section>

        <form wire:submit.prevent="processImport">
            <x-filament::section>
                {{ $this->form }}

                <x-slot name="footer">
                    <div class="flex justify-end">
                        <x-filament::button
                            type="submit"
                            icon="heroicon-o-play"
                            color="primary"
                        >
                            Mulai Proses Impor
                        </x-filament::button>
                    </div>
                </x-slot>
            </x-filament::section>
        </form>

        @if($isProcessed)
            <x-filament::section
                heading="Laporan Hasil Impor"
                icon="heroicon-o-document-chart-bar"
            >
                <x-slot name="headerEnd">
                    <div class="flex items-center gap-2">
                        <x-filament::badge color="success" icon="heroicon-o-check">
                            {{ $successCount }} Berhasil
                        </x-filament::badge>
                        <x-filament::badge color="danger" icon="heroicon-o-x-mark">
                            {{ $errorCount }} Gagal
                        </x-filament::badge>
                    </div>
                </x-slot>

                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="fi-ta-table w-full text-start divide-y divide-gray-200 dark:divide-white/5">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Baris</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">NIS / NIP</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">No. Kartu</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Keterangan / Pesan Error</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @foreach($previewRows as $row)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 text-sm font-mono text-gray-600 dark:text-gray-400">{{ $row['row'] }}</td>
                                    <td class="px-4 py-3 text-sm font-mono font-medium text-gray-950 dark:text-white">{{ $row['identifier_number'] }}</td>
                                    <td class="px-4 py-3 text-sm font-mono text-gray-600 dark:text-gray-400">{{ $row['card_number'] ?? '-' }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        @if($row['status'] === 'success')
                                            <x-filament::badge color="success" size="sm">
                                                Sukses
                                            </x-filament::badge>
                                        @else
                                            <x-filament::badge color="danger" size="sm">
                                                Gagal
                                            </x-filament::badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">{{ $row['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>

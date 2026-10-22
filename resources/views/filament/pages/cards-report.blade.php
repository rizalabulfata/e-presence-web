<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Navigation Tabs & Actions --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-filament::tabs>
                <x-filament::tabs.item
                    :active="$activeTab === 'no_cards'"
                    wire:click="setTab('no_cards')"
                    icon="heroicon-o-user-minus"
                >
                    Tanpa Kartu Aktif
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$activeTab === 'issued_period'"
                    wire:click="setTab('issued_period')"
                    icon="heroicon-o-calendar-days"
                >
                    Penerbitan Periode
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$activeTab === 'replacements'"
                    wire:click="setTab('replacements')"
                    icon="heroicon-o-arrow-path"
                >
                    Riwayat Penggantian
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$activeTab === 'unknown_scans'"
                    wire:click="setTab('unknown_scans')"
                    icon="heroicon-o-question-mark-circle"
                >
                    Scan Belum Terdaftar
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$activeTab === 'blocked_attempts'"
                    wire:click="setTab('blocked_attempts')"
                    icon="heroicon-o-shield-exclamation"
                >
                    Percobaan Kartu Diblokir
                </x-filament::tabs.item>
            </x-filament::tabs>

            <div class="flex items-center gap-2">
                <x-filament::input.wrapper class="w-36">
                    <x-filament::input.select wire:model.live="exportLocale">
                        <option value="id">ID (Indonesia)</option>
                        <option value="en">EN (English)</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <x-filament::button
                    wire:click="exportCsv"
                    icon="heroicon-o-arrow-down-tray"
                    color="gray"
                >
                    Ekspor CSV (Tab Ini)
                </x-filament::button>
            </div>
        </div>

        {{-- TAB 1: Persons Without Active Cards --}}
        @if ($activeTab === 'no_cards')
            <x-filament::section
                heading="Daftar Warga Sekolah Belum Memiliki Kartu RFID Aktif"
                description="Menampilkan siswa dan staf berstatus aktif yang belum terdaftar memiliki kartu RFID aktif."
            >
                <x-slot name="headerEnd">
                    <div class="flex items-center gap-2">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400">Filter Peran:</label>
                        <x-filament::input.wrapper>
                            <select wire:model.live="noCardsRole" class="fi-input block w-full border-none bg-transparent py-1 text-xs text-gray-950 focus:ring-0 dark:text-white">
                                <option value="all">Semua Peran</option>
                                <option value="student">Siswa Saja</option>
                                <option value="teacher">Guru Saja</option>
                                <option value="staff">Staf TU Saja</option>
                            </select>
                        </x-filament::input.wrapper>
                    </div>
                </x-slot>

                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="fi-ta-table w-full text-start divide-y divide-gray-200 dark:divide-white/5">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nama</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nomor Induk (NIS/NIP)</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Peran</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Kelas / Unit</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse ($this->persons_without_cards as $person)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white text-sm">{{ $person->name }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-400">{{ $person->identifier_number ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <x-filament::badge :color="$person->type === 'student' ? 'info' : 'success'" size="sm">
                                            {{ ucfirst($person->type) }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">{{ $person->classGroup?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-end">
                                        <x-filament::link
                                            :href="$person->type === 'student' ? route('filament.admin.resources.students.edit', ['record' => $person->id]) : route('filament.admin.resources.teachers.edit', ['record' => $person->id])"
                                            size="sm"
                                        >
                                            Daftarkan Kartu
                                        </x-filament::link>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-check-circle"
                                            heading="Semua Terdaftar"
                                            description="Semua warga sekolah aktif pada kategori ini sudah memiliki kartu RFID aktif."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- TAB 2: Issued Cards in Period --}}
        @if ($activeTab === 'issued_period')
            <x-filament::section
                heading="Penerbitan Kartu Berdasarkan Periode"
                description="Audit kartu baru yang diterbitkan dalam rentang tanggal tertentu."
            >
                <x-slot name="headerEnd">
                    <div class="flex items-center gap-2">
                        <x-filament::input.wrapper>
                            <input type="date" wire:model.live="issuedFrom" class="fi-input block w-full border-none bg-transparent py-1 text-xs text-gray-950 focus:ring-0 dark:text-white" />
                        </x-filament::input.wrapper>
                        <span class="text-xs text-gray-500">s/d</span>
                        <x-filament::input.wrapper>
                            <input type="date" wire:model.live="issuedTo" class="fi-input block w-full border-none bg-transparent py-1 text-xs text-gray-950 focus:ring-0 dark:text-white" />
                        </x-filament::input.wrapper>
                    </div>
                </x-slot>

                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="fi-ta-table w-full text-start divide-y divide-gray-200 dark:divide-white/5">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nomor Kartu</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Pemilik</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Peran</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Tanggal Terbit</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Petugas</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Kanal</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse ($this->issued_cards as $card)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 font-mono font-medium text-gray-950 dark:text-white text-sm">{{ $card->card_number ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white text-sm">{{ $card->person?->name ?? 'Belum Ditugaskan' }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ ucfirst($card->person?->type ?? '-') }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ $card->assigned_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ $card->assigner?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-xs uppercase text-gray-600 dark:text-gray-400">{{ $card->registration_channel ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <x-filament::badge :color="$card->status === 'active' ? 'success' : 'gray'" size="sm">
                                            {{ ucfirst($card->status) }}
                                        </x-filament::badge>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-calendar"
                                            heading="Tidak Ada Data"
                                            description="Tidak ada kartu yang diterbitkan pada rentang tanggal yang dipilih."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- TAB 3: Replacements / Abuse Signal --}}
        @if ($activeTab === 'replacements')
            <x-filament::section
                heading="Riwayat Penggantian Kartu Berulang"
                description="Indikator potensi penyalahgunaan atau kartu sering hilang/rusak."
            >
                <x-slot name="headerEnd">
                    <div class="flex items-center gap-2">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400">Minimal Penggantian:</label>
                        <x-filament::input.wrapper>
                            <select wire:model.live="minReplacements" class="fi-input block w-full border-none bg-transparent py-1 text-xs text-gray-950 focus:ring-0 dark:text-white">
                                <option value="1">≥ 1 kali</option>
                                <option value="2">≥ 2 kali</option>
                                <option value="3">≥ 3 kali</option>
                            </select>
                        </x-filament::input.wrapper>
                    </div>
                </x-slot>

                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="fi-ta-table w-full text-start divide-y divide-gray-200 dark:divide-white/5">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nama Pemilik</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">NIS/NIP</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Peran</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Jumlah Pergantian / Blokir</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Kartu Aktif Saat Ini</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse ($this->replacements_per_person as $person)
                                @php
                                    $active = $person->cards->firstWhere('status', 'active');
                                @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white text-sm">{{ $person->name }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-400">{{ $person->identifier_number ?? '-' }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ ucfirst($person->type) }}</td>
                                    <td class="px-4 py-3">
                                        <x-filament::badge :color="$person->replaced_count >= 3 ? 'danger' : 'warning'" size="sm">
                                            {{ $person->replaced_count }}x diganti/blokir
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-400">
                                        {{ $active ? ($active->card_number ?? 'Aktif (Tanpa No)') : 'Belum Ada' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-shield-check"
                                            heading="Aman"
                                            description="Tidak ditemukan warga sekolah dengan jumlah penggantian kartu melampaui batas ambang."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- TAB 4: Unassigned/Unknown Scans --}}
        @if ($activeTab === 'unknown_scans')
            <x-filament::section
                heading="Aktivitas Scan Kartu Belum Terdaftar"
                description="Daftar kartu RFID asing atau belum terdaftar yang dicoba tap pada kiosk scanner."
            >
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="fi-ta-table w-full text-start divide-y divide-gray-200 dark:divide-white/5">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Hash Kartu (Masked)</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Frekuensi Scan</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Pertama Terdeteksi</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Terakhir Terdeteksi</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Perangkat Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse ($this->unassigned_scans as $scan)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 font-mono text-xs text-gray-950 dark:text-white">{{ substr($scan->credential_hash, 0, 16) }}...</td>
                                    <td class="px-4 py-3">
                                        <x-filament::badge color="info" size="sm">
                                            {{ $scan->scan_count }} kali
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ \Carbon\Carbon::parse($scan->first_seen_at)->format('d M Y H:i') }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ \Carbon\Carbon::parse($scan->last_seen_at)->format('d M Y H:i') }}</td>
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-400">{{ $scan->device_id ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-inbox"
                                            heading="Bersih"
                                            description="Tidak ada catatan scan kartu asing yang belum terdaftar."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- TAB 5: Blocked Attempts --}}
        @if ($activeTab === 'blocked_attempts')
            <x-filament::section
                heading="Percobaan Akses Kartu Diblokir / Ditangguhkan"
                description="Log percobaan kehadiran menggunakan kartu yang statusnya diblokir atau ditangguhkan."
            >
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="fi-ta-table w-full text-start divide-y divide-gray-200 dark:divide-white/5">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Waktu Scan</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nama Pemilik</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Alasan Penolakan</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Kiosk / Perangkat</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Hash Kartu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse ($this->blocked_attempts as $attempt)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 text-xs font-medium text-gray-950 dark:text-white">{{ $attempt->scanned_at?->format('d M Y H:i:s') ?? '-' }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-950 dark:text-white">{{ $attempt->person?->name ?? 'Tidak Terkait' }}</td>
                                    <td class="px-4 py-3">
                                        <x-filament::badge color="danger" size="sm">
                                            {{ $attempt->reject_reason }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ $attempt->device?->name ?? $attempt->device_id ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ substr($attempt->credential_hash ?? '', 0, 16) }}...</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-shield-check"
                                            heading="Aman"
                                            description="Tidak ada aktivitas percobaan tap kartu yang diblokir."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>

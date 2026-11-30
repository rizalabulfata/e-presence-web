<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter Header Bar --}}
        <x-filament::section>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Kategori Pegawai</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="filterRole">
                            <option value="all_staff">Semua Guru & Staf</option>
                            <option value="teacher">Guru / Tenaga Pendidik</option>
                            <option value="staff">Staf TU / Karyawan</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Status Presensi</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="filterStatus">
                            <option value="all">Semua Status</option>
                            <option value="present">Hadir</option>
                            <option value="late">Terlambat</option>
                            <option value="sick">Sakit</option>
                            <option value="excused">Izin</option>
                            <option value="absent">Alpa</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Rentang Tanggal</label>
                    <div class="flex items-center gap-2">
                        <x-filament::input.wrapper class="w-full">
                            <x-filament::input type="date" wire:model.live="filterDateFrom" />
                        </x-filament::input.wrapper>
                        <span class="text-xs text-gray-400">s/d</span>
                        <x-filament::input.wrapper class="w-full">
                            <x-filament::input type="date" wire:model.live="filterDateTo" />
                        </x-filament::input.wrapper>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <x-filament::input.wrapper class="w-32">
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
                        Ekspor CSV
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>

        {{-- KPI Cards Metrics Overview --}}
        <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Persentase</div>
                <div class="mt-1 text-2xl font-bold text-primary-600 dark:text-primary-400">
                    {{ $this->metrics['rate'] }}%
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">Tingkat Kehadiran</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Hadir Tepat Waktu</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['present'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">Total presensi masuk</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-amber-600 dark:text-amber-400 uppercase tracking-wider">Terlambat</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['late'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">Masuk lewat jam kerja</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider">Sakit</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['sick'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">Surat dokter / istirahat</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-purple-600 dark:text-purple-400 uppercase tracking-wider">Izin / Cuti</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['excused'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">Disetujui kepala sekolah</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider">Alpa</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['absent'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">Tanpa kabar</div>
            </div>
        </div>

        {{-- Navigation Tabs --}}
        <div class="flex items-center gap-2 border-b border-gray-200 dark:border-white/10 pb-3">
            <x-filament::button
                wire:click="setTab('summary')"
                :color="$activeTab === 'summary' ? 'primary' : 'gray'"
                icon="heroicon-o-chart-pie"
                size="sm"
            >
                Ringkasan Kehadiran
            </x-filament::button>

            <x-filament::button
                wire:click="setTab('daily_log')"
                :color="$activeTab === 'daily_log' ? 'primary' : 'gray'"
                icon="heroicon-o-list-bullet"
                size="sm"
            >
                Log Harian Guru & Staf
            </x-filament::button>

            <x-filament::button
                wire:click="setTab('absent_list')"
                :color="$activeTab === 'absent_list' ? 'danger' : 'gray'"
                icon="heroicon-o-exclamation-triangle"
                size="sm"
            >
                Daftar Ketidakhadiran
            </x-filament::button>
        </div>

        {{-- Tab 1: Summary --}}
        @if($activeTab === 'summary')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <x-filament::section heading="Tingkat Kedisiplinan & Kehadiran Pegawai">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500">Total Absensi Pegawai:</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ $this->metrics['total'] }} hari kerja</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-800 rounded-full h-3 overflow-hidden flex">
                            @php
                                $total = max(1, $this->metrics['total']);
                                $pPct = ($this->metrics['present'] / $total) * 100;
                                $lPct = ($this->metrics['late'] / $total) * 100;
                                $sPct = ($this->metrics['sick'] / $total) * 100;
                                $ePct = ($this->metrics['excused'] / $total) * 100;
                                $aPct = ($this->metrics['absent'] / $total) * 100;
                            @endphp
                            <div style="width: {{ $pPct }}%" class="bg-emerald-500" title="Hadir Tepat Waktu"></div>
                            <div style="width: {{ $lPct }}%" class="bg-amber-500" title="Terlambat"></div>
                            <div style="width: {{ $sPct }}%" class="bg-blue-500" title="Sakit"></div>
                            <div style="width: {{ $ePct }}%" class="bg-purple-500" title="Izin"></div>
                            <div style="width: {{ $aPct }}%" class="bg-rose-500" title="Alpa"></div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs text-gray-600 dark:text-gray-400">
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Hadir Tepat Waktu ({{ round($pPct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Terlambat ({{ round($lPct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> Sakit ({{ round($sPct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span> Izin / Cuti ({{ round($ePct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Alpa ({{ round($aPct, 1) }}%)</div>
                        </div>
                    </div>
                </x-filament::section>

                <x-filament::section heading="Informasi & Kebijakan Presensi Pegawai">
                    <div class="space-y-3 text-xs text-gray-600 dark:text-gray-300">
                        <div class="p-3 bg-gray-50 dark:bg-white/5 rounded-lg border border-gray-100 dark:border-white/5">
                            <div class="font-bold text-gray-900 dark:text-white text-sm mb-1">Presensi Masuk & Pulang</div>
                            <p>Seluruh guru dan staf melakukan presensi gerbang melalui <code>/scan</code> saat kedatangan dan kepulangan kerja.</p>
                        </div>
                        <div class="p-3 bg-gray-50 dark:bg-white/5 rounded-lg border border-gray-100 dark:border-white/5">
                            <div class="font-bold text-gray-900 dark:text-white text-sm mb-1">Pulang Lebih Awal</div>
                            <p>Apabila pegawai melakukan tap pulang sebelum jam berakhirnya jam kerja resmi, sistem akan meminta input alasan kepulangan lebih awal.</p>
                        </div>
                    </div>
                </x-filament::section>
            </div>
        @endif

        {{-- Tab 2: Daily Logs --}}
        @if($activeTab === 'daily_log')
            <x-filament::section heading="Log Presensi Harian Guru & Staf">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Tanggal</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nama Pegawai</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">NIP / ID</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Kategori</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Jam Masuk</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Jam Pulang</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse($this->daily_logs as $log)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-300">
                                        {{ $log->date ? \Carbon\Carbon::parse($log->date)->format('d M Y') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white text-sm">
                                        {{ $log->person?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500">
                                        {{ $log->person?->identifier_number ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                        @if($log->person?->type === 'teacher')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">Guru</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">Staf TU</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @php
                                            $badgeColor = match($log->status) {
                                                'present' => 'success',
                                                'late' => 'warning',
                                                'sick' => 'info',
                                                'excused' => 'purple',
                                                'absent' => 'danger',
                                                default => 'gray',
                                            };
                                            $statusLabel = match($log->status) {
                                                'present' => 'Hadir',
                                                'late' => "Terlambat ({$log->late_minutes}m)",
                                                'sick' => 'Sakit',
                                                'excused' => 'Izin',
                                                'absent' => 'Alpa',
                                                default => $log->status,
                                            };
                                        @endphp
                                        <x-filament::badge :color="$badgeColor" size="sm">
                                            {{ $statusLabel }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-300">
                                        {{ $log->in_time ? \Carbon\Carbon::parse($log->in_time)->format('H:i:s') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-300">
                                        {{ $log->out_time ? \Carbon\Carbon::parse($log->out_time)->format('H:i:s') : '-' }}
                                        @if($log->early_departure_minutes > 0)
                                            <span class="text-amber-500 text-[10px] block">({{ $log->early_departure_minutes }}m cepat)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-500">
                                        {{ $log->notes ?? '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-briefcase"
                                            heading="Tidak ada log presensi"
                                            description="Tidak ditemukan catatan kehadiran guru atau staf untuk kriteria filter ini."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- Tab 3: Absent List --}}
        @if($activeTab === 'absent_list')
            <x-filament::section heading="Daftar Guru & Staf Tidak Hadir (Sakit, Izin/Cuti, Alpa)">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Tanggal</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nama Pegawai</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">NIP / ID</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Kategori</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Keterangan / Alasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse($this->absent_list as $item)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-300">
                                        {{ $item->date ? \Carbon\Carbon::parse($item->date)->format('d M Y') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white text-sm">
                                        {{ $item->person?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500">
                                        {{ $item->person?->identifier_number ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $item->person?->type === 'teacher' ? 'Guru' : 'Staf TU' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @php
                                            $badgeColor = match($item->status) {
                                                'sick' => 'info',
                                                'excused' => 'purple',
                                                'absent' => 'danger',
                                                default => 'gray',
                                            };
                                            $statusLabel = match($item->status) {
                                                'sick' => 'Sakit',
                                                'excused' => 'Izin / Cuti',
                                                'absent' => 'Alpa / Tanpa Keterangan',
                                                default => $item->status,
                                            };
                                        @endphp
                                        <x-filament::badge :color="$badgeColor" size="sm">
                                            {{ $statusLabel }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $item->notes ?? 'Tidak ada keterangan tertulis' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-check-circle"
                                            heading="Semua Pegawai Hadir!"
                                            description="Tidak ada catatan guru atau staf yang sakit, izin, atau alpa pada periode ini."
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

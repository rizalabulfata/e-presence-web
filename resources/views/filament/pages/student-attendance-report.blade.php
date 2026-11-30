<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter Header Bar --}}
        <x-filament::section>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Filter Kelas / Rombel</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="filterClassGroupId">
                            <option value="">Semua Kelas</option>
                            @foreach($this->classGroups as $cg)
                                <option value="{{ $cg->id }}">{{ $cg->name }}</option>
                            @endforeach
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
                <div class="text-[11px] text-gray-400 mt-0.5">Masuk lewat cutoff</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider">Sakit</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['sick'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">Surat keterangan dokter</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-purple-600 dark:text-purple-400 uppercase tracking-wider">Izin</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['excused'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">Disetujui wali kelas</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider">Alpa</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['absent'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">Tanpa konfirmasi</div>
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
                Ringkasan Eksekutif
            </x-filament::button>

            <x-filament::button
                wire:click="setTab('daily_log')"
                :color="$activeTab === 'daily_log' ? 'primary' : 'gray'"
                icon="heroicon-o-list-bullet"
                size="sm"
            >
                Log Harian Siswa
            </x-filament::button>

            <x-filament::button
                wire:click="setTab('class_recap')"
                :color="$activeTab === 'class_recap' ? 'primary' : 'gray'"
                icon="heroicon-o-table-cells"
                size="sm"
            >
                Rekap Per Kelas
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

        {{-- Tab 1: Executive Summary --}}
        @if($activeTab === 'summary')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <x-filament::section heading="Tingkat Kehadiran Siswa">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500">Total Absensi Tercatat:</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ $this->metrics['total'] }} record</span>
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
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Hadir ({{ round($pPct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Terlambat ({{ round($lPct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> Sakit ({{ round($sPct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span> Izin ({{ round($ePct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Alpa ({{ round($aPct, 1) }}%)</div>
                        </div>
                    </div>
                </x-filament::section>

                <x-filament::section heading="Rangkuman Performa Kelas Teratas">
                    <div class="space-y-3">
                        @forelse($this->class_recap->take(5) as $idx => $class)
                            <div class="flex items-center justify-between p-2.5 rounded-lg border border-gray-100 dark:border-white/5 bg-gray-50/50 dark:bg-white/5">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full bg-primary-100 dark:bg-primary-900/50 text-primary-600 dark:text-primary-400 font-bold text-xs flex items-center justify-center">{{ $idx + 1 }}</span>
                                    <span class="font-medium text-sm text-gray-900 dark:text-white">{{ $class->class_name }}</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-xs text-gray-500">{{ $class->present + $class->late }}/{{ $class->total_students }} Siswa</span>
                                    <span class="font-bold text-sm {{ $class->rate >= 90 ? 'text-emerald-600' : ($class->rate >= 75 ? 'text-amber-600' : 'text-rose-600') }}">{{ $class->rate }}%</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500 text-center py-4">Belum ada data presensi pada periode ini.</p>
                        @endforelse
                    </div>
                </x-filament::section>
            </div>
        @endif

        {{-- Tab 2: Daily Logs --}}
        @if($activeTab === 'daily_log')
            <x-filament::section heading="Log Presensi Harian Siswa">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Tanggal</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nama Siswa</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">NIS</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Kelas</th>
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
                                        {{ $log->person?->classGroup?->name ?? '-' }}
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
                                            icon="heroicon-o-clipboard-document"
                                            heading="Tidak ada log presensi"
                                            description="Tidak ditemukan catatan kehadiran siswa untuk kriteria filter ini."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- Tab 3: Class Recap --}}
        @if($activeTab === 'class_recap')
            <x-filament::section heading="Rekapitulasi Kehadiran Siswa Per Kelas">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nama Kelas</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Total Catatan</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-emerald-600 uppercase tracking-wider">Hadir</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-amber-600 uppercase tracking-wider">Terlambat</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-blue-600 uppercase tracking-wider">Sakit</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-purple-600 uppercase tracking-wider">Izin</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-rose-600 uppercase tracking-wider">Alpa</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Persentase</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse($this->class_recap as $row)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 font-semibold text-gray-950 dark:text-white">{{ $row->class_name }}</td>
                                    <td class="px-4 py-3 text-end font-mono text-xs">{{ $row->total_students }}</td>
                                    <td class="px-4 py-3 text-end font-mono text-xs text-emerald-600 font-bold">{{ $row->present }}</td>
                                    <td class="px-4 py-3 text-end font-mono text-xs text-amber-600">{{ $row->late }}</td>
                                    <td class="px-4 py-3 text-end font-mono text-xs text-blue-600">{{ $row->sick }}</td>
                                    <td class="px-4 py-3 text-end font-mono text-xs text-purple-600">{{ $row->excused }}</td>
                                    <td class="px-4 py-3 text-end font-mono text-xs text-rose-600 font-bold">{{ $row->absent }}</td>
                                    <td class="px-4 py-3 text-end">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold {{ $row->rate >= 90 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : ($row->rate >= 75 ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300') }}">
                                            {{ $row->rate }}%
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-academic-cap"
                                            heading="Tidak ada data kelas"
                                            description="Belum ada catatan presensi siswa pada periode ini."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- Tab 4: Absent List --}}
        @if($activeTab === 'absent_list')
            <x-filament::section heading="Daftar Siswa Tidak Hadir (Sakit, Izin, Alpa)">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Tanggal</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nama Siswa</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">NIS</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Kelas</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Keterangan</th>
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
                                        {{ $item->person?->classGroup?->name ?? '-' }}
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
                                                'excused' => 'Izin',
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
                                            heading="Semua Siswa Hadir!"
                                            description="Tidak ada catatan siswa yang sakit, izin, atau alpa pada periode ini."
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

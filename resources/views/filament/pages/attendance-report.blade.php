<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter Header Bar --}}
        <x-filament::section>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Kategori Warga Sekolah</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="filterRole">
                            <option value="student">Siswa</option>
                            <option value="teacher">Guru</option>
                            <option value="staff">Staf TU / Karyawan</option>
                            <option value="all">Semua Kategori</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                @if($filterRole === 'student')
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
                @else
                    <div></div>
                @endif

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
                <div class="text-[11px] text-gray-400 mt-0.5">Izin orang tua / dinas</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider">Alpa / Tanpa Ket.</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['absent'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">Tidak hadir tanpa izin</div>
            </div>
        </div>

        {{-- Tabs Navigation --}}
        <div class="flex items-center justify-between">
            <x-filament::tabs>
                <x-filament::tabs.item
                    :active="$activeTab === 'summary'"
                    wire:click="setTab('summary')"
                    icon="heroicon-o-chart-pie"
                >
                    Ringkasan Kehadiran
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$activeTab === 'daily_log'"
                    wire:click="setTab('daily_log')"
                    icon="heroicon-o-table-cells"
                >
                    Log Detail Harian
                </x-filament::tabs.item>

                @if($filterRole === 'student')
                    <x-filament::tabs.item
                        :active="$activeTab === 'class_recap'"
                        wire:click="setTab('class_recap')"
                        icon="heroicon-o-academic-cap"
                    >
                        Rekapitulasi per Kelas
                    </x-filament::tabs.item>
                @endif

                <x-filament::tabs.item
                    :active="$activeTab === 'absent_list'"
                    wire:click="setTab('absent_list')"
                    icon="heroicon-o-exclamation-circle"
                >
                    Daftar Ketidakhadiran
                </x-filament::tabs.item>
            </x-filament::tabs>

            @if($activeTab === 'daily_log')
                <div class="flex items-center gap-2">
                    <label class="text-xs text-gray-500">Status:</label>
                    <x-filament::input.wrapper class="w-36">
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
            @endif
        </div>

        {{-- TAB 1: SUMMARY / STATS --}}
        @if($activeTab === 'summary')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <x-filament::section heading="Rincian Komposisi Kehadiran" icon="heroicon-o-chart-bar">
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-emerald-700 dark:text-emerald-400">Hadir Tepat Waktu</span>
                                <span class="font-bold">{{ $this->metrics['total'] > 0 ? round(($this->metrics['present'] / $this->metrics['total']) * 100, 1) : 0 }}% ({{ $this->metrics['present'] }})</span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-white/10 rounded-full h-2">
                                <div class="bg-emerald-500 h-2 rounded-full" style="width: {{ $this->metrics['total'] > 0 ? round(($this->metrics['present'] / $this->metrics['total']) * 100, 1) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-amber-700 dark:text-amber-400">Terlambat</span>
                                <span class="font-bold">{{ $this->metrics['total'] > 0 ? round(($this->metrics['late'] / $this->metrics['total']) * 100, 1) : 0 }}% ({{ $this->metrics['late'] }})</span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-white/10 rounded-full h-2">
                                <div class="bg-amber-500 h-2 rounded-full" style="width: {{ $this->metrics['total'] > 0 ? round(($this->metrics['late'] / $this->metrics['total']) * 100, 1) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-blue-700 dark:text-blue-400">Sakit</span>
                                <span class="font-bold">{{ $this->metrics['total'] > 0 ? round(($this->metrics['sick'] / $this->metrics['total']) * 100, 1) : 0 }}% ({{ $this->metrics['sick'] }})</span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-white/10 rounded-full h-2">
                                <div class="bg-blue-500 h-2 rounded-full" style="width: {{ $this->metrics['total'] > 0 ? round(($this->metrics['sick'] / $this->metrics['total']) * 100, 1) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-purple-700 dark:text-purple-400">Izin</span>
                                <span class="font-bold">{{ $this->metrics['total'] > 0 ? round(($this->metrics['excused'] / $this->metrics['total']) * 100, 1) : 0 }}% ({{ $this->metrics['excused'] }})</span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-white/10 rounded-full h-2">
                                <div class="bg-purple-500 h-2 rounded-full" style="width: {{ $this->metrics['total'] > 0 ? round(($this->metrics['excused'] / $this->metrics['total']) * 100, 1) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-rose-700 dark:text-rose-400">Alpa / Tanpa Keterangan</span>
                                <span class="font-bold">{{ $this->metrics['total'] > 0 ? round(($this->metrics['absent'] / $this->metrics['total']) * 100, 1) : 0 }}% ({{ $this->metrics['absent'] }})</span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-white/10 rounded-full h-2">
                                <div class="bg-rose-500 h-2 rounded-full" style="width: {{ $this->metrics['total'] > 0 ? round(($this->metrics['absent'] / $this->metrics['total']) * 100, 1) : 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                </x-filament::section>

                <x-filament::section heading="Petunjuk & Ringkasan Kebijakan" icon="heroicon-o-information-circle">
                    <div class="text-xs text-gray-600 dark:text-gray-300 space-y-3 leading-relaxed">
                        <p>
                            <strong>Ketentuan Jam Masuk & Pulang:</strong> Jam kehadiran dihitung berdasarkan jadwal aktif masing-masing hari yang telah diatur pada menu Pengaturan Sekolah & Aturan Presensi Harian.
                        </p>
                        <p>
                            <strong>Verifikasi Izin & Sakit:</strong> Data status sakit dan izin terintegrasi otomatis dari pengajuan wali murid via aplikasi mobile setelah disetujui wali kelas atau admin sekolah.
                        </p>
                        <p>
                            <strong>Format Ekspor:</strong> Anda dapat mengunduh seluruh data dalam format CSV untuk pelaporan dinas atau pencetakan buku agenda kelas.
                        </p>
                    </div>
                </x-filament::section>
            </div>
        @endif

        {{-- TAB 2: DAILY LOGS --}}
        @if($activeTab === 'daily_log')
            <x-filament::section heading="Log Rekam Presensi Harian">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Tanggal</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nama Lengkap</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">NIS / NIP</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Kelas / Unit</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Jam Masuk</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Jam Pulang</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Keterangan</th>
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
                                        {{ $log->person?->classGroup?->name ?? ($log->person?->type === 'teacher' ? 'Guru' : 'Staf') }}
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
                                                'late' => 'Terlambat (' . $log->late_minutes . 'm)',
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
                                    <td class="px-4 py-3 font-mono text-xs text-gray-700 dark:text-gray-300">
                                        {{ $log->in_time ? \Carbon\Carbon::parse($log->in_time)->format('H:i') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-700 dark:text-gray-300">
                                        {{ $log->out_time ? \Carbon\Carbon::parse($log->out_time)->format('H:i') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-500">
                                        {{ $log->notes ?? '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-clipboard-document-list"
                                            heading="Tidak Ada Catatan Presensi"
                                            description="Tidak ditemukan log presensi pada rentang tanggal dan filter yang dipilih."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- TAB 3: CLASS RECAP --}}
        @if($activeTab === 'class_recap' && $filterRole === 'student')
            <x-filament::section heading="Rekapitulasi Kehadiran per Rombongan Belajar (Kelas)">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nama Kelas</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Total Siswa Aktif</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Hadir</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Terlambat</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Sakit</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Izin</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Alpa</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Persentase</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse($this->class_recap as $recap)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 font-bold text-gray-950 dark:text-white text-sm">{{ $recap->class_name }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">{{ $recap->total_students }} Siswa</td>
                                    <td class="px-4 py-3 text-xs text-emerald-600 font-medium">{{ $recap->present }}</td>
                                    <td class="px-4 py-3 text-xs text-amber-600 font-medium">{{ $recap->late }}</td>
                                    <td class="px-4 py-3 text-xs text-blue-600 font-medium">{{ $recap->sick }}</td>
                                    <td class="px-4 py-3 text-xs text-purple-600 font-medium">{{ $recap->excused }}</td>
                                    <td class="px-4 py-3 text-xs text-rose-600 font-medium">{{ $recap->absent }}</td>
                                    <td class="px-4 py-3 text-end">
                                        <x-filament::badge :color="$recap->rate >= 90 ? 'success' : ($recap->rate >= 75 ? 'warning' : 'danger')" size="sm">
                                            {{ $recap->rate }}%
                                        </x-filament::badge>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-academic-cap"
                                            heading="Tidak Ada Data Kelas"
                                            description="Belum ada data presensi kelas yang tercatat pada periode ini."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- TAB 4: ABSENT LIST --}}
        @if($activeTab === 'absent_list')
            <x-filament::section heading="Daftar Siswa & Personil Tidak Hadir (Sakit, Izin, Alpa)">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Tanggal</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Nama Lengkap</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">NIS / NIP</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Kelas / Unit</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">Kategori Ketidakhadiran</th>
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
                                        {{ $item->person?->classGroup?->name ?? ($item->person?->type === 'teacher' ? 'Guru' : 'Staf') }}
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
                                            heading="Semua Hadir!"
                                            description="Tidak ada catatan siswa atau personil yang sakit, izin, atau alpa pada periode ini."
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

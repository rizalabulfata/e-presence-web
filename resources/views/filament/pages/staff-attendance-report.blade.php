<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Mobile Filter Bar & Modal --}}
        <div class="flex flex-wrap items-center justify-between gap-2 md:hidden">
            @php
                $activeFilterCount = ($filterRole !== 'all_staff' ? 1 : 0)
                    + ($filterStatus !== 'all' ? 1 : 0);
            @endphp
            <div class="flex items-center gap-2 min-w-0">
                <x-filament::button
                    color="gray"
                    icon="heroicon-o-funnel"
                    size="sm"
                    x-on:click="$dispatch('open-modal', { id: 'mobile-filters-modal' })"
                >
                    {{ __('attendance.reports.filters.modal_trigger') }}
                    @if($activeFilterCount > 0)
                        <x-slot name="badge">{{ $activeFilterCount }}</x-slot>
                    @endif
                </x-filament::button>
                <span class="truncate text-xs text-gray-500 dark:text-gray-400">
                    {{ \Carbon\Carbon::parse($filterDateFrom)->translatedFormat('d M') }} – {{ \Carbon\Carbon::parse($filterDateTo)->translatedFormat('d M Y') }}
                </span>
            </div>
            <x-filament::button
                wire:click="exportCsv"
                icon="heroicon-o-arrow-down-tray"
                color="gray"
                size="sm"
            >
                {{ __('admin.common.export_csv') }}
            </x-filament::button>
        </div>

        <x-filament::modal
            id="mobile-filters-modal"
            icon="heroicon-o-funnel"
            width="md"
            :heading="__('attendance.reports.filters.modal_heading')"
        >
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.staff_category') }}</label>
                    <x-filament::input.wrapper class="w-full">
                        <x-filament::input.select wire:model.live="filterRole">
                            <option value="all_staff">{{ __('attendance.reports.filters.staff_all') }}</option>
                            <option value="teacher">{{ __('attendance.reports.filters.staff_teacher') }}</option>
                            <option value="staff">{{ __('attendance.reports.filters.staff_office') }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.status') }}</label>
                    <x-filament::input.wrapper class="w-full">
                        <x-filament::input.select wire:model.live="filterStatus">
                            <option value="all">{{ __('attendance.reports.filters.all_statuses') }}</option>
                            <option value="present">{{ __('attendance.present') }}</option>
                            <option value="late">{{ __('attendance.late') }}</option>
                            <option value="sick">{{ __('attendance.sick') }}</option>
                            <option value="excused">{{ __('attendance.excused') }}</option>
                            <option value="absent">{{ __('attendance.reports.kpi.absent') }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.date_range') }}</label>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <x-filament::input.wrapper class="w-full">
                            <x-filament::input type="date" wire:model.live="filterDateFrom" />
                        </x-filament::input.wrapper>
                        <x-filament::input.wrapper class="w-full">
                            <x-filament::input type="date" wire:model.live="filterDateTo" />
                        </x-filament::input.wrapper>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.export_locale') }}</label>
                    <x-filament::input.wrapper class="w-full">
                        <x-filament::input.select wire:model.live="exportLocale">
                            <option value="id">{{ __('admin.common.locale_id') }}</option>
                            <option value="en">{{ __('admin.common.locale_en') }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
            </div>

            <x-slot name="footerActions">
                <x-filament::button
                    color="primary"
                    class="w-full sm:w-auto"
                    x-on:click="$dispatch('close-modal', { id: 'mobile-filters-modal' })"
                >
                    {{ __('attendance.reports.filters.modal_done') }}
                </x-filament::button>
            </x-slot>
        </x-filament::modal>

        {{-- Desktop Filter Header Bar --}}
        <x-filament::section class="hidden md:block">
            <div class="grid grid-cols-1 gap-4 items-end sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-12">
                <div class="xl:col-span-3 min-w-0">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.staff_category') }}</label>
                    <x-filament::input.wrapper class="w-full">
                        <x-filament::input.select wire:model.live="filterRole">
                            <option value="all_staff">{{ __('attendance.reports.filters.staff_all') }}</option>
                            <option value="teacher">{{ __('attendance.reports.filters.staff_teacher') }}</option>
                            <option value="staff">{{ __('attendance.reports.filters.staff_office') }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div class="xl:col-span-2 min-w-0">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.status') }}</label>
                    <x-filament::input.wrapper class="w-full">
                        <x-filament::input.select wire:model.live="filterStatus">
                            <option value="all">{{ __('attendance.reports.filters.all_statuses') }}</option>
                            <option value="present">{{ __('attendance.present') }}</option>
                            <option value="late">{{ __('attendance.late') }}</option>
                            <option value="sick">{{ __('attendance.sick') }}</option>
                            <option value="excused">{{ __('attendance.excused') }}</option>
                            <option value="absent">{{ __('attendance.reports.kpi.absent') }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div class="sm:col-span-2 lg:col-span-2 xl:col-span-4 min-w-0">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.date_range') }}</label>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <x-filament::input.wrapper class="w-full min-w-0 flex-1">
                            <x-filament::input type="date" wire:model.live="filterDateFrom" />
                        </x-filament::input.wrapper>
                        <span class="text-xs text-gray-400 shrink-0">{{ __('admin.common.date_to') }}</span>
                        <x-filament::input.wrapper class="w-full min-w-0 flex-1">
                            <x-filament::input type="date" wire:model.live="filterDateTo" />
                        </x-filament::input.wrapper>
                    </div>
                </div>

                <div class="sm:col-span-2 lg:col-span-4 xl:col-span-3 flex flex-wrap items-center gap-2 sm:justify-end">
                    <x-filament::input.wrapper class="w-full sm:w-32">
                        <x-filament::input.select wire:model.live="exportLocale">
                            <option value="id">{{ __('admin.common.locale_id') }}</option>
                            <option value="en">{{ __('admin.common.locale_en') }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    <x-filament::button
                        wire:click="exportCsv"
                        icon="heroicon-o-arrow-down-tray"
                        color="gray"
                        class="w-full sm:w-auto"
                    >
                        {{ __('admin.common.export_csv') }}
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>

        {{-- KPI Cards Metrics Overview --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">{{ __('attendance.reports.kpi.percentage') }}</div>
                <div class="mt-1 text-2xl font-bold text-primary-600 dark:text-primary-400">
                    {{ $this->metrics['rate'] }}%
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.attendance_rate') }}</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">{{ __('attendance.reports.kpi.present_on_time') }}</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['present'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.total_checkins') }}</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-amber-600 dark:text-amber-400 uppercase tracking-wider">{{ __('attendance.reports.kpi.late') }}</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['late'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.past_work_hour') }}</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider">{{ __('attendance.reports.kpi.sick') }}</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['sick'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.sick_rest') }}</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-purple-600 dark:text-purple-400 uppercase tracking-wider">{{ __('attendance.reports.kpi.excused_leave') }}</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['excused'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.excused_note_staff') }}</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider">{{ __('attendance.reports.kpi.absent') }}</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['absent'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.absent_note_staff') }}</div>
            </div>
        </div>

        {{-- Navigation Tabs --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 dark:border-white/10 pb-3">
            <x-filament::button
                wire:click="setTab('summary')"
                :color="$activeTab === 'summary' ? 'primary' : 'gray'"
                icon="heroicon-o-chart-pie"
                size="sm"
            >
                {{ __('attendance.reports.tabs.summary') }}
            </x-filament::button>

            <x-filament::button
                wire:click="setTab('daily_log')"
                :color="$activeTab === 'daily_log' ? 'primary' : 'gray'"
                icon="heroicon-o-list-bullet"
                size="sm"
            >
                {{ __('attendance.reports.tabs.daily_log_staff') }}
            </x-filament::button>

            <x-filament::button
                wire:click="setTab('absent_list')"
                :color="$activeTab === 'absent_list' ? 'danger' : 'gray'"
                icon="heroicon-o-exclamation-triangle"
                size="sm"
            >
                {{ __('attendance.reports.tabs.absent_list') }}
            </x-filament::button>
        </div>

        {{-- Tab 1: Summary --}}
        @if($activeTab === 'summary')
            <x-filament::section :heading="__('attendance.reports.sections.staff_discipline')">
                <div class="space-y-4">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500">{{ __('attendance.reports.sections.total_staff_attendance') }}</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $this->metrics['total'] }} {{ __('attendance.reports.sections.workdays_unit') }}</span>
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
                        <div style="width: {{ $pPct }}%" class="bg-emerald-500" title="{{ __('attendance.reports.kpi.present_on_time') }}"></div>
                        <div style="width: {{ $lPct }}%" class="bg-amber-500" title="{{ __('attendance.reports.kpi.late') }}"></div>
                        <div style="width: {{ $sPct }}%" class="bg-blue-500" title="{{ __('attendance.reports.kpi.sick') }}"></div>
                        <div style="width: {{ $ePct }}%" class="bg-purple-500" title="{{ __('attendance.reports.kpi.excused') }}"></div>
                        <div style="width: {{ $aPct }}%" class="bg-rose-500" title="{{ __('attendance.reports.kpi.absent') }}"></div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-2 text-xs text-gray-600 dark:text-gray-400">
                        <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> {{ __('attendance.reports.kpi.present_on_time') }} ({{ round($pPct, 1) }}%)</div>
                        <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> {{ __('attendance.reports.kpi.late') }} ({{ round($lPct, 1) }}%)</div>
                        <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> {{ __('attendance.reports.kpi.sick') }} ({{ round($sPct, 1) }}%)</div>
                        <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span> {{ __('attendance.reports.kpi.excused_leave') }} ({{ round($ePct, 1) }}%)</div>
                        <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> {{ __('attendance.reports.kpi.absent') }} ({{ round($aPct, 1) }}%)</div>
                    </div>
                </div>
            </x-filament::section>
        @endif

        {{-- Tab 2: Daily Logs --}}
        @if($activeTab === 'daily_log')
            <x-filament::section :heading="__('attendance.reports.sections.daily_log_staff')">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.date') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.staff_name') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.nip_id') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.category') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.status') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.in_time') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.out_time') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.notes_short') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse($this->daily_logs as $log)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                        {{ $log->date ? \Carbon\Carbon::parse($log->date)->translatedFormat('d M Y') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white text-sm whitespace-nowrap">
                                        {{ $log->person?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500 whitespace-nowrap">
                                        {{ $log->person?->identifier_number ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                        @if($log->person?->type === 'teacher')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">{{ __('attendance.reports.labels.teacher_short') }}</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('attendance.reports.labels.staff_office_short') }}</span>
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
                                                'present' => __('attendance.present'),
                                                'late' => __('attendance.reports.labels.late_minutes', ['minutes' => $log->late_minutes]),
                                                'sick' => __('attendance.sick'),
                                                'excused' => __('attendance.excused'),
                                                'absent' => __('attendance.reports.kpi.absent'),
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
                                            <span class="text-amber-500 text-[10px] block">{{ __('attendance.reports.labels.early_minutes', ['minutes' => $log->early_departure_minutes]) }}</span>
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
                                            :heading="__('attendance.reports.empty.logs_heading')"
                                            :description="__('attendance.reports.empty.staff_logs_desc')"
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
            <x-filament::section :heading="__('attendance.reports.sections.absent_list_staff')">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.date') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.staff_name') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.nip_id') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.category') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.status') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.reason') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse($this->absent_list as $item)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                        {{ $item->date ? \Carbon\Carbon::parse($item->date)->translatedFormat('d M Y') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white text-sm whitespace-nowrap">
                                        {{ $item->person?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500 whitespace-nowrap">
                                        {{ $item->person?->identifier_number ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                        {{ $item->person?->type === 'teacher' ? __('attendance.reports.labels.teacher_short') : __('attendance.reports.labels.staff_office_short') }}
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
                                                'sick' => __('attendance.sick'),
                                                'excused' => __('attendance.reports.kpi.excused_leave'),
                                                'absent' => __('attendance.reports.labels.absent_unexcused'),
                                                default => $item->status,
                                            };
                                        @endphp
                                        <x-filament::badge :color="$badgeColor" size="sm">
                                            {{ $statusLabel }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $item->notes ?? __('attendance.reports.labels.no_written_notes') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-check-circle"
                                            :heading="__('attendance.reports.empty.absent_all_present_staff')"
                                            :description="__('attendance.reports.empty.absent_desc_staff')"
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

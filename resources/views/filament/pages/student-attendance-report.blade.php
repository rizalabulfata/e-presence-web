<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Mobile Filter Bar & Modal --}}
        <div class="flex flex-wrap items-center justify-between gap-2 md:hidden">
            @php
                $activeFilterCount = ($filterClassGroupId ? 1 : 0)
                    + ($activeTab === 'subject_attendance' && $filterSubjectId ? 1 : 0)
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
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.class_group') }}</label>
                    <x-filament::input.wrapper class="w-full">
                        <x-filament::input.select wire:model.live="filterClassGroupId">
                            <option value="">{{ __('attendance.reports.filters.all_classes') }}</option>
                            @foreach($this->classGroups as $cg)
                                <option value="{{ $cg->id }}">{{ $cg->name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                @if($activeTab === 'subject_attendance')
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.subject') }}</label>
                        <x-filament::input.wrapper class="w-full">
                            <x-filament::input.select wire:model.live="filterSubjectId">
                                <option value="">{{ __('attendance.reports.filters.all_subjects') }}</option>
                                @foreach($this->subjects as $subj)
                                    <option value="{{ $subj->id }}">{{ $subj->name }} ({{ $subj->code }})</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                @endif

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
                <div class="{{ $activeTab === 'subject_attendance' ? 'xl:col-span-2' : 'xl:col-span-3' }} min-w-0">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.class_group') }}</label>
                    <x-filament::input.wrapper class="w-full">
                        <x-filament::input.select wire:model.live="filterClassGroupId">
                            <option value="">{{ __('attendance.reports.filters.all_classes') }}</option>
                            @foreach($this->classGroups as $cg)
                                <option value="{{ $cg->id }}">{{ $cg->name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                @if($activeTab === 'subject_attendance')
                    <div class="xl:col-span-2 min-w-0">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.subject') }}</label>
                        <x-filament::input.wrapper class="w-full">
                            <x-filament::input.select wire:model.live="filterSubjectId">
                                <option value="">{{ __('attendance.reports.filters.all_subjects') }}</option>
                                @foreach($this->subjects as $subj)
                                    <option value="{{ $subj->id }}">{{ $subj->name }} ({{ $subj->code }})</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                @endif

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

                <div class="sm:col-span-2 lg:col-span-2 {{ $activeTab === 'subject_attendance' ? 'xl:col-span-3' : 'xl:col-span-4' }} min-w-0">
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
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.past_cutoff') }}</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider">{{ __('attendance.reports.kpi.sick') }}</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['sick'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.sick_note') }}</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-purple-600 dark:text-purple-400 uppercase tracking-wider">{{ __('attendance.reports.kpi.excused') }}</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['excused'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.excused_note_student') }}</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider">{{ __('attendance.reports.kpi.absent') }}</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['absent'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.absent_note_student') }}</div>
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
                {{ __('attendance.reports.tabs.executive_summary') }}
            </x-filament::button>

            <x-filament::button
                wire:click="setTab('daily_log')"
                :color="$activeTab === 'daily_log' ? 'primary' : 'gray'"
                icon="heroicon-o-list-bullet"
                size="sm"
            >
                {{ __('attendance.reports.tabs.daily_log_student') }}
            </x-filament::button>

            <x-filament::button
                wire:click="setTab('class_recap')"
                :color="$activeTab === 'class_recap' ? 'primary' : 'gray'"
                icon="heroicon-o-table-cells"
                size="sm"
            >
                {{ __('attendance.reports.tabs.class_recap_student') }}
            </x-filament::button>

            <x-filament::button
                wire:click="setTab('subject_attendance')"
                :color="$activeTab === 'subject_attendance' ? 'primary' : 'gray'"
                icon="heroicon-o-book-open"
                size="sm"
            >
                {{ __('attendance.reports.tabs.subject_attendance') }}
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

        {{-- Tab 1: Executive Summary --}}
        @if($activeTab === 'summary')
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <x-filament::section :heading="__('attendance.reports.sections.student_rate')">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500">{{ __('attendance.reports.sections.total_recorded') }}</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ $this->metrics['total'] }} {{ __('attendance.reports.sections.records_unit') }}</span>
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
                        <div class="grid grid-cols-2 gap-2 text-xs text-gray-600 dark:text-gray-400">
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> {{ __('attendance.present') }} ({{ round($pPct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> {{ __('attendance.late') }} ({{ round($lPct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> {{ __('attendance.sick') }} ({{ round($sPct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span> {{ __('attendance.excused') }} ({{ round($ePct, 1) }}%)</div>
                            <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> {{ __('attendance.reports.kpi.absent') }} ({{ round($aPct, 1) }}%)</div>
                        </div>
                    </div>
                </x-filament::section>

                <x-filament::section :heading="__('attendance.reports.sections.top_classes')">
                    <div class="space-y-3">
                        @forelse($this->class_recap->take(5) as $idx => $class)
                            <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-lg border border-gray-100 dark:border-white/5 bg-gray-50/50 dark:bg-white/5">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full bg-primary-100 dark:bg-primary-900/50 text-primary-600 dark:text-primary-400 font-bold text-xs flex items-center justify-center">{{ $idx + 1 }}</span>
                                    <span class="font-medium text-sm text-gray-900 dark:text-white">{{ $class->class_name }}</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-xs text-gray-500">{{ $class->present + $class->late }}/{{ $class->total_students }} {{ __('attendance.reports.sections.students_unit') }}</span>
                                    <span class="font-bold text-sm {{ $class->rate >= 90 ? 'text-emerald-600' : ($class->rate >= 75 ? 'text-amber-600' : 'text-rose-600') }}">{{ $class->rate }}%</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500 text-center py-4">{{ __('attendance.reports.sections.no_period_data') }}</p>
                        @endforelse
                    </div>
                </x-filament::section>
            </div>
        @endif

        {{-- Tab 2: Daily Logs --}}
        @if($activeTab === 'daily_log')
            <x-filament::section :heading="__('attendance.reports.sections.daily_log_student')">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.date') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.student_name') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.nis') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.class') }}</th>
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
                                        {{ $log->person?->classGroup?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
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
                                            icon="heroicon-o-clipboard-document"
                                            :heading="__('attendance.reports.empty.logs_heading')"
                                            :description="__('attendance.reports.empty.student_logs_desc')"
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
            <x-filament::section :heading="__('attendance.reports.sections.class_recap_student')">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.class_name') }}</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.total_records') }}</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-emerald-600 uppercase tracking-wider">{{ __('attendance.present') }}</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-amber-600 uppercase tracking-wider">{{ __('attendance.late') }}</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-blue-600 uppercase tracking-wider">{{ __('attendance.sick') }}</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-purple-600 uppercase tracking-wider">{{ __('attendance.excused') }}</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-rose-600 uppercase tracking-wider">{{ __('attendance.reports.kpi.absent') }}</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.rate') }}</th>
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
                                            :heading="__('attendance.reports.empty.class_heading')"
                                            :description="__('attendance.reports.empty.class_desc')"
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- Tab 4: Subject Attendance --}}
        @if($activeTab === 'subject_attendance')
            <x-filament::section :heading="__('attendance.reports.sections.subject_attendance')">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.date') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.subject') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.class') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.student_name') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.teacher') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.status') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.source') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.notes') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse($this->subject_logs as $log)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                        <div>{{ $log->date ? \Carbon\Carbon::parse($log->date)->translatedFormat('d M Y') : '-' }}</div>
                                        @if($log->session)
                                            <div class="text-[11px] text-gray-400">
                                                {{ substr((string) $log->session->start_time, 0, 5) }} - {{ substr((string) $log->session->end_time, 0, 5) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="font-semibold text-gray-950 dark:text-white">{{ $log->session?->subject?->name ?? '-' }}</div>
                                        <div class="text-[11px] font-mono text-gray-500">{{ $log->session?->subject?->code ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $log->session?->classGroup?->name ?? $log->person?->classGroup?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="font-medium text-gray-950 dark:text-white">{{ $log->person?->name ?? '-' }}</div>
                                        <div class="text-[11px] font-mono text-gray-500">{{ $log->person?->identifier_number ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $log->substituteTeacher?->name ?? $log->session?->teacher?->name ?? '-' }}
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
                                                'late' => __('attendance.late'),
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
                                    <td class="px-4 py-3 text-xs text-gray-500">
                                        @php
                                            $sourceLabel = match($log->source) {
                                                'subject_scan' => __('attendance.reports.labels.source_subject_scan'),
                                                'teacher_mark' => __('attendance.reports.labels.source_teacher_mark'),
                                                'derived_gate' => __('attendance.reports.labels.source_derived_gate'),
                                                default => $log->source ?? '-',
                                            };
                                        @endphp
                                        {{ $sourceLabel }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $log->remarks ?? '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-book-open"
                                            :heading="__('attendance.reports.empty.subject_heading')"
                                            :description="__('attendance.reports.empty.subject_desc')"
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- Tab 5: Absent List --}}
        @if($activeTab === 'absent_list')
            <x-filament::section :heading="__('attendance.reports.sections.absent_list_student')">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.date') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.student_name') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.nis') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.class') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.status') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.notes') }}</th>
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
                                        {{ $item->person?->classGroup?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @php
                                            $badgeColor = match($item->status) {
                                                'sick' => 'info',
                                                'excused' => 'purple',
                                                'absent' => 'danger',
                                                default => 'gray',
                                            };
                                            $statusLabel = match($item->status) {
                                                'sick' => __('attendance.sick'),
                                                'excused' => __('attendance.excused'),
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
                                            :heading="__('attendance.reports.empty.absent_all_present_student')"
                                            :description="__('attendance.reports.empty.absent_desc_student')"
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

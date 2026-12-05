<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Mobile Filter Bar & Modal --}}
        <div class="flex flex-wrap items-center justify-between gap-2 md:hidden">
            @php
                $activeFilterCount = ($filterRole !== 'student' ? 1 : 0)
                    + ($filterRole === 'student' && $filterClassGroupId ? 1 : 0)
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
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.role_category') }}</label>
                    <x-filament::input.wrapper class="w-full">
                        <x-filament::input.select wire:model.live="filterRole">
                            <option value="student">{{ __('attendance.reports.filters.role_student') }}</option>
                            <option value="teacher">{{ __('attendance.reports.filters.role_teacher') }}</option>
                            <option value="staff">{{ __('attendance.reports.filters.role_staff') }}</option>
                            <option value="all">{{ __('attendance.reports.filters.role_all') }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                @if($filterRole === 'student')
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
                <div class="{{ $filterRole === 'student' ? 'xl:col-span-2' : 'xl:col-span-4' }} min-w-0">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.role_category') }}</label>
                    <x-filament::input.wrapper class="w-full">
                        <x-filament::input.select wire:model.live="filterRole">
                            <option value="student">{{ __('attendance.reports.filters.role_student') }}</option>
                            <option value="teacher">{{ __('attendance.reports.filters.role_teacher') }}</option>
                            <option value="staff">{{ __('attendance.reports.filters.role_staff') }}</option>
                            <option value="all">{{ __('attendance.reports.filters.role_all') }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                @if($filterRole === 'student')
                    <div class="xl:col-span-3 min-w-0">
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
                @endif

                <div class="sm:col-span-2 {{ $filterRole === 'student' ? 'lg:col-span-2 xl:col-span-4' : 'lg:col-span-3 xl:col-span-5' }} min-w-0">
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
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.excused_note_hub') }}</div>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 bg-white dark:bg-gray-900 shadow-sm">
                <div class="text-xs font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider">{{ __('attendance.reports.kpi.absent_short') }}</div>
                <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $this->metrics['absent'] }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ __('attendance.reports.kpi.absent_note_hub') }}</div>
            </div>
        </div>

        {{-- Tabs Navigation --}}
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="w-full min-w-0 overflow-x-auto pb-1 lg:w-auto lg:pb-0">
                <x-filament::tabs class="w-max min-w-full sm:w-auto">
                <x-filament::tabs.item
                    :active="$activeTab === 'summary'"
                    wire:click="setTab('summary')"
                    icon="heroicon-o-chart-pie"
                >
                    {{ __('attendance.reports.tabs.summary') }}
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$activeTab === 'daily_log'"
                    wire:click="setTab('daily_log')"
                    icon="heroicon-o-table-cells"
                >
                    {{ __('attendance.reports.tabs.daily_log_hub') }}
                </x-filament::tabs.item>

                @if($filterRole === 'student')
                    <x-filament::tabs.item
                        :active="$activeTab === 'class_recap'"
                        wire:click="setTab('class_recap')"
                        icon="heroicon-o-academic-cap"
                    >
                        {{ __('attendance.reports.tabs.class_recap_hub') }}
                    </x-filament::tabs.item>
                @endif

                <x-filament::tabs.item
                    :active="$activeTab === 'absent_list'"
                    wire:click="setTab('absent_list')"
                    icon="heroicon-o-exclamation-circle"
                >
                    {{ __('attendance.reports.tabs.absent_list') }}
                </x-filament::tabs.item>
            </x-filament::tabs>
            </div>

            @if($activeTab === 'daily_log')
                <div class="hidden md:flex flex-wrap items-center gap-2 shrink-0">
                    <label class="text-xs text-gray-500">{{ __('attendance.reports.filters.status_short') }}</label>
                    <x-filament::input.wrapper class="w-36">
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
            @endif
        </div>

        {{-- TAB 1: SUMMARY / STATS --}}
        @if($activeTab === 'summary')
            <x-filament::section :heading="__('attendance.reports.sections.composition')" icon="heroicon-o-chart-bar">
                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="font-medium text-emerald-700 dark:text-emerald-400">{{ __('attendance.reports.kpi.present_on_time') }}</span>
                            <span class="font-bold">{{ $this->metrics['total'] > 0 ? round(($this->metrics['present'] / $this->metrics['total']) * 100, 1) : 0 }}% ({{ $this->metrics['present'] }})</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-white/10 rounded-full h-2">
                            <div class="bg-emerald-500 h-2 rounded-full" style="width: {{ $this->metrics['total'] > 0 ? round(($this->metrics['present'] / $this->metrics['total']) * 100, 1) : 0 }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="font-medium text-amber-700 dark:text-amber-400">{{ __('attendance.reports.kpi.late') }}</span>
                            <span class="font-bold">{{ $this->metrics['total'] > 0 ? round(($this->metrics['late'] / $this->metrics['total']) * 100, 1) : 0 }}% ({{ $this->metrics['late'] }})</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-white/10 rounded-full h-2">
                            <div class="bg-amber-500 h-2 rounded-full" style="width: {{ $this->metrics['total'] > 0 ? round(($this->metrics['late'] / $this->metrics['total']) * 100, 1) : 0 }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="font-medium text-blue-700 dark:text-blue-400">{{ __('attendance.reports.kpi.sick') }}</span>
                            <span class="font-bold">{{ $this->metrics['total'] > 0 ? round(($this->metrics['sick'] / $this->metrics['total']) * 100, 1) : 0 }}% ({{ $this->metrics['sick'] }})</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-white/10 rounded-full h-2">
                            <div class="bg-blue-500 h-2 rounded-full" style="width: {{ $this->metrics['total'] > 0 ? round(($this->metrics['sick'] / $this->metrics['total']) * 100, 1) : 0 }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="font-medium text-purple-700 dark:text-purple-400">{{ __('attendance.reports.kpi.excused') }}</span>
                            <span class="font-bold">{{ $this->metrics['total'] > 0 ? round(($this->metrics['excused'] / $this->metrics['total']) * 100, 1) : 0 }}% ({{ $this->metrics['excused'] }})</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-white/10 rounded-full h-2">
                            <div class="bg-purple-500 h-2 rounded-full" style="width: {{ $this->metrics['total'] > 0 ? round(($this->metrics['excused'] / $this->metrics['total']) * 100, 1) : 0 }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="font-medium text-rose-700 dark:text-rose-400">{{ __('attendance.reports.labels.absent_unexcused') }}</span>
                            <span class="font-bold">{{ $this->metrics['total'] > 0 ? round(($this->metrics['absent'] / $this->metrics['total']) * 100, 1) : 0 }}% ({{ $this->metrics['absent'] }})</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-white/10 rounded-full h-2">
                            <div class="bg-rose-500 h-2 rounded-full" style="width: {{ $this->metrics['total'] > 0 ? round(($this->metrics['absent'] / $this->metrics['total']) * 100, 1) : 0 }}%"></div>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        @endif

        {{-- TAB 2: DAILY LOGS --}}
        @if($activeTab === 'daily_log')
            <x-filament::section :heading="__('attendance.reports.sections.daily_log_hub')">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.date') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.full_name') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.nis_nip') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.class_unit') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.status') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.in_time') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.out_time') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.notes') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse($this->daily_logs as $log)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-300">
                                        {{ $log->date ? \Carbon\Carbon::parse($log->date)->translatedFormat('d M Y') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white text-sm">
                                        {{ $log->person?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500">
                                        {{ $log->person?->identifier_number ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $log->person?->classGroup?->name ?? ($log->person?->type === 'teacher' ? __('attendance.reports.labels.teacher_short') : __('attendance.reports.labels.staff_short')) }}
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
                                            :heading="__('attendance.reports.empty.logs_heading')"
                                            :description="__('attendance.reports.empty.logs_desc')"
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
            <x-filament::section :heading="__('attendance.reports.sections.class_recap_hub')">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.class_name') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.active_students') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.present') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.late') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.sick') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.excused') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.kpi.absent') }}</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.rate') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse($this->class_recap as $recap)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 font-bold text-gray-950 dark:text-white text-sm">{{ $recap->class_name }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">{{ $recap->total_students }} {{ __('attendance.reports.sections.students_unit') }}</td>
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

        {{-- TAB 4: ABSENT LIST --}}
        @if($activeTab === 'absent_list')
            <x-filament::section :heading="__('attendance.reports.sections.absent_list_hub')">
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.date') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.full_name') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.nis_nip') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.class_unit') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.absent_category') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('attendance.reports.columns.reason') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse($this->absent_list as $item)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-300">
                                        {{ $item->date ? \Carbon\Carbon::parse($item->date)->translatedFormat('d M Y') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white text-sm">
                                        {{ $item->person?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500">
                                        {{ $item->person?->identifier_number ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $item->person?->classGroup?->name ?? ($item->person?->type === 'teacher' ? __('attendance.reports.labels.teacher_short') : __('attendance.reports.labels.staff_short')) }}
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
                                            :heading="__('attendance.reports.empty.absent_all_present_hub')"
                                            :description="__('attendance.reports.empty.absent_desc_hub')"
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

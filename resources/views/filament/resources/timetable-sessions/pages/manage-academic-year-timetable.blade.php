@php
    $canEdit = $this->canEdit();
    $yearOptionsData = $this->academicYears->map(fn ($y) => [
        'value' => (string) $y->id,
        'label' => $y->name . ($y->is_active ? ' (' . __('academic.timetable.grid.active_year_tag') . ')' : ''),
    ])->values()->all();
    $classGroupsData = $this->classGroupsPayload();
    $subjectsData = $this->subjects->map(fn ($s) => [
        'id' => (string) $s->id,
        'code' => $s->code,
        'name' => $s->name,
        'unique_code' => $s->unique_code,
        'default_teacher_id' => $s->default_teacher_id ? (string) $s->default_teacher_id : '',
    ])->values()->all();
    $teachersData = $this->teachers->map(fn ($t) => [
        'id' => (string) $t->id,
        'name' => $t->name,
    ])->values()->all();
    $daysData = collect($this->days)->mapWithKeys(fn ($label, $key) => [(string) $key => $label])->all();
@endphp

<x-filament-panels::page>
    <div
        x-data="academicTimetableSpreadsheet({
            initialRows: @js($this->rows),
            academicYearId: @js((string) $this->academicYearId),
            yearOptions: @js($yearOptionsData),
            classGroups: @js($classGroupsData),
            subjects: @js($subjectsData),
            teachers: @js($teachersData),
            days: @js($daysData),
            subjectDefaults: @js($this->subjectDefaultTeacherMap),
            canEdit: @js($canEdit),
            initialMode: @js($this->mode),
            initialLayout: @js($this->layoutMode),
            scanBaseUrl: @js(url('/scan')),
            labels: {
                unsaved: @js(__('academic.timetable.grid.unsaved')),
                saving: @js(__('academic.timetable.grid.saving')),
                confirmDiscard: @js(__('academic.timetable.grid.confirm_discard')),
                conflictClass: @js(__('academic.timetable.grid.conflict_class')),
                conflictTeacher: @js(__('academic.timetable.grid.conflict_teacher')),
                conflictTime: @js(__('academic.timetable.grid.conflict_time')),
                conflictRequired: @js(__('academic.timetable.grid.conflict_required')),
                unassigned: @js(__('academic.timetable.unassigned')),
                inactive: @js(__('academic.timetable.grid.inactive_badge')),
                noSessions: @js(__('academic.timetable.grid.no_sessions')),
                searchOption: @js(__('academic.timetable.grid.search_option_placeholder')),
                noOptions: @js(__('academic.timetable.grid.no_options')),
                allClasses: @js(__('academic.timetable.grid.all_classes')),
                allDays: @js(__('academic.timetable.grid.all_days')),
                allSubjects: @js(__('academic.timetable.grid.all_subjects')),
                selectClass: @js('-- ' . __('academic.timetable.col_class') . ' --'),
                selectDay: @js('-- ' . __('academic.timetable.day') . ' --'),
                selectSubject: @js('-- ' . __('academic.timetable.subject') . ' --'),
                cloneSameTarget: @js(__('academic.timetable.grid.clone_same_target')),
                cloneNoSource: @js(__('academic.timetable.grid.clone_no_source')),
                cloneDone: @js(__('academic.timetable.grid.clone_done')),
                defaultTeachersFilled: @js(__('academic.timetable.grid.default_teachers_filled')),
                defaultTeachersNone: @js(__('academic.timetable.grid.default_teachers_none')),
            }
        })"
        x-on:keydown.window.ctrl.s.prevent="if (isEditMode()) saveAll()"
        x-on:keydown.window.meta.s.prevent="if (isEditMode()) saveAll()"
        x-on:timetable-mode-changed.window="mode = $event.detail.mode; layout = $event.detail.layout;"
        x-on:timetable-rows-reloaded.window="reloadFromServerPayload($event.detail)"
        class="space-y-4"
    >
        {{-- Top Workspace Toolbar: Year Switcher, Layout Switch, Live Metrics --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ __('academic.timetable.academic_year') }}
                        </span>
                        <div
                            x-data="sheetCombobox({
                                getValue: () => academicYearId,
                                setValue: (val) => { if (val && val !== academicYearId) $wire.switchAcademicYear(Number(val)); },
                                getOptions: () => yearOptions,
                                placeholder: @js(__('academic.timetable.academic_year')),
                                searchPlaceholder: labels.searchOption,
                                emptyText: labels.noOptions,
                                allowEmpty: false,
                            })"
                            class="min-w-[180px]"
                        >
                            @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-semibold text-gray-900 shadow-xs hover:border-gray-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-800 dark:text-white'])
                        </div>
                    </div>

                    <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5 dark:border-white/10 dark:bg-gray-800">
                        <button
                            type="button"
                            x-on:click="layout = 'sheet'; $wire.set('layoutMode', 'sheet', false)"
                            :class="layout === 'sheet'
                                ? 'bg-white text-gray-900 shadow-xs dark:bg-gray-700 dark:text-white'
                                : 'text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white'"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1 text-xs font-semibold transition"
                        >
                            <x-filament::icon icon="heroicon-o-table-cells" class="h-4 w-4" />
                            <span>{{ __('academic.timetable.grid.layout_sheet') }}</span>
                        </button>
                        <button
                            type="button"
                            x-on:click="layout = 'matrix'; $wire.set('layoutMode', 'matrix', false)"
                            :class="layout === 'matrix'
                                ? 'bg-white text-gray-900 shadow-xs dark:bg-gray-700 dark:text-white'
                                : 'text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white'"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1 text-xs font-semibold transition"
                        >
                            <x-filament::icon icon="heroicon-o-squares-2x2" class="h-4 w-4" />
                            <span>{{ __('academic.timetable.grid.layout_matrix') }}</span>
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 rounded-md bg-gray-100 px-2.5 py-1 font-medium text-gray-700 dark:bg-white/10 dark:text-gray-200">
                        <span x-text="filteredRows.length"></span>
                        <span>/</span>
                        <span x-text="rows.length"></span>
                        <span>{{ __('academic.timetable.grid.rows_label') }}</span>
                    </span>

                    <template x-if="conflictSummary.total > 0">
                        <span
                            class="inline-flex items-center gap-1 rounded-md bg-amber-100 px-2.5 py-1 font-semibold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300"
                            :title="conflictSummary.details"
                        >
                            <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-4 w-4" />
                            <span x-text="conflictSummary.total"></span>
                            <span>{{ __('academic.timetable.grid.conflicts_label') }}</span>
                        </span>
                    </template>

                    <template x-if="dirty && isEditMode()">
                        <span class="inline-flex items-center gap-1 rounded-md bg-primary-100 px-2.5 py-1 font-semibold text-primary-800 dark:bg-primary-500/20 dark:text-primary-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-primary-500"></span>
                            <span x-text="labels.unsaved"></span>
                        </span>
                    </template>
                </div>
            </div>

            {{-- Filter Bar (Searchable Comboboxes) --}}
            <div class="mt-3 grid grid-cols-1 gap-2 border-t border-gray-100 pt-3 sm:grid-cols-2 lg:grid-cols-5 dark:border-white/10">
                <div
                    x-data="sheetCombobox({
                        getValue: () => filterClassId,
                        setValue: (val) => { filterClassId = val; },
                        getOptions: () => classOptions,
                        placeholder: labels.allClasses,
                        searchPlaceholder: labels.searchOption,
                        emptyText: labels.noOptions,
                        allowEmpty: true,
                        emptyLabel: labels.allClasses,
                    })"
                >
                    @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-800 hover:border-gray-400 focus:border-primary-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-gray-100'])
                </div>

                <div
                    x-data="sheetCombobox({
                        getValue: () => filterDay,
                        setValue: (val) => { filterDay = val; },
                        getOptions: () => dayOptions,
                        placeholder: labels.allDays,
                        searchPlaceholder: labels.searchOption,
                        emptyText: labels.noOptions,
                        allowEmpty: true,
                        emptyLabel: labels.allDays,
                    })"
                >
                    @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-800 hover:border-gray-400 focus:border-primary-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-gray-100'])
                </div>

                <div
                    x-data="sheetCombobox({
                        getValue: () => filterSubjectId,
                        setValue: (val) => { filterSubjectId = val; },
                        getOptions: () => subjectOptions,
                        placeholder: labels.allSubjects,
                        searchPlaceholder: labels.searchOption,
                        emptyText: labels.noOptions,
                        allowEmpty: true,
                        emptyLabel: labels.allSubjects,
                    })"
                >
                    @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-800 hover:border-gray-400 focus:border-primary-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-gray-100'])
                </div>

                <div>
                    <input
                        type="text"
                        x-model.debounce.150ms="filterQuery"
                        placeholder="{{ __('academic.timetable.grid.search_placeholder') }}"
                        class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-800 placeholder-gray-400 focus:border-primary-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-gray-100"
                    />
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button
                        type="button"
                        x-show="filterClassId || filterDay || filterSubjectId || filterQuery"
                        x-on:click="filterClassId = ''; filterDay = ''; filterSubjectId = ''; filterQuery = ''"
                        class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-white/15 dark:text-gray-200 dark:hover:bg-white/5"
                    >
                        {{ __('academic.timetable.grid.reset_filters') }}
                    </button>
                </div>
            </div>

            {{-- Edit Action Ribbon --}}
            @if ($canEdit)
                <div
                    x-show="isEditMode() && layout === 'sheet'"
                    x-cloak
                    class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3 dark:border-white/10"
                >
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            type="button"
                            x-on:click="addRows(1)"
                            class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-800 shadow-2xs hover:bg-gray-50 dark:border-white/15 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-white/10"
                        >
                            <x-filament::icon icon="heroicon-o-plus" class="h-3.5 w-3.5" />
                            <span>{{ __('academic.timetable.grid.add_row') }}</span>
                        </button>

                        <button
                            type="button"
                            x-on:click="addRows(5)"
                            class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-800 shadow-2xs hover:bg-gray-50 dark:border-white/15 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-white/10"
                        >
                            <span>+5</span>
                            <span>{{ __('academic.timetable.grid.rows_label') }}</span>
                        </button>

                        <button
                            type="button"
                            x-on:click="sortRows()"
                            class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-white/15 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-white/10"
                        >
                            <x-filament::icon icon="heroicon-o-bars-arrow-down" class="h-3.5 w-3.5" />
                            <span>{{ __('academic.timetable.grid.sort_rows') }}</span>
                        </button>

                        <button
                            type="button"
                            x-on:click="fillDefaultTeachers()"
                            class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-white/15 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-white/10"
                        >
                            <x-filament::icon icon="heroicon-o-user-plus" class="h-3.5 w-3.5" />
                            <span>{{ __('academic.timetable.grid.fill_default_teachers') }}</span>
                        </button>

                        <button
                            type="button"
                            x-on:click="showQuickTools = !showQuickTools"
                            :class="showQuickTools ? 'border-primary-500 bg-primary-50 text-primary-700 dark:bg-primary-950/50 dark:text-primary-300' : 'border-gray-300 bg-white text-gray-700 dark:border-white/15 dark:bg-gray-800 dark:text-gray-200'"
                            class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-xs font-medium hover:bg-gray-50 dark:hover:bg-white/10"
                        >
                            <x-filament::icon icon="heroicon-o-document-duplicate" class="h-3.5 w-3.5" />
                            <span>{{ __('academic.timetable.grid.quick_clone') }}</span>
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            x-show="dirty"
                            x-on:click="discardChanges()"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-white/15 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-white/10"
                        >
                            {{ __('academic.timetable.grid.discard') }}
                        </button>

                        <button
                            type="button"
                            x-on:click="saveAll()"
                            :disabled="saving"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-primary-500 disabled:opacity-60"
                        >
                            <x-filament::icon icon="heroicon-o-check" class="h-4 w-4" />
                            <span x-text="saving ? labels.saving : @js(__('academic.timetable.grid.save_all'))"></span>
                        </button>
                    </div>
                </div>

                {{-- General Sheet Ribbon Feedback Banner (always visible when set) --}}
                <template x-if="sheetNotice">
                    <div
                        :class="sheetNoticeType === 'warning'
                            ? 'mt-3 bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30'
                            : 'mt-3 bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30'"
                        class="flex items-center justify-between rounded-lg border px-3 py-2 text-xs font-medium"
                    >
                        <span x-text="sheetNotice"></span>
                        <button type="button" x-on:click="sheetNotice = ''" class="ml-2 opacity-70 hover:opacity-100">×</button>
                    </div>
                </template>

                {{-- Quick Clone Helper Strip (Clone Day->Day or Class->Class inside sheet) --}}
                <div
                    x-show="isEditMode() && layout === 'sheet' && showQuickTools"
                    x-cloak
                    class="mt-3 space-y-2 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-white/10 dark:bg-gray-800/60"
                >
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">{{ __('academic.timetable.grid.clone_day_label') }}</span>
                            <div
                                x-data="sheetCombobox({
                                    getValue: () => cloneSourceDay,
                                    setValue: (val) => { cloneSourceDay = val; },
                                    getOptions: () => dayOptions,
                                    placeholder: labels.selectDay,
                                    searchPlaceholder: labels.searchOption,
                                    emptyText: labels.noOptions,
                                    allowEmpty: false,
                                })"
                                class="min-w-[120px]"
                            >
                                @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'w-full rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-900 dark:border-white/15 dark:bg-gray-800 dark:text-white'])
                            </div>
                            <span class="text-xs text-gray-500">→</span>
                            <div
                                x-data="sheetCombobox({
                                    getValue: () => cloneTargetDay,
                                    setValue: (val) => { cloneTargetDay = val; },
                                    getOptions: () => dayOptions,
                                    placeholder: labels.selectDay,
                                    searchPlaceholder: labels.searchOption,
                                    emptyText: labels.noOptions,
                                    allowEmpty: false,
                                })"
                                class="min-w-[120px]"
                            >
                                @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'w-full rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-900 dark:border-white/15 dark:bg-gray-800 dark:text-white'])
                            </div>
                            <button
                                type="button"
                                x-on:click="cloneDaySchedule()"
                                class="rounded-md bg-gray-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-gray-700 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200"
                            >
                                {{ __('academic.timetable.grid.apply_clone') }}
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">{{ __('academic.timetable.grid.clone_class_label') }}</span>
                            <div
                                x-data="sheetCombobox({
                                    getValue: () => cloneSourceClassId,
                                    setValue: (val) => { cloneSourceClassId = val; },
                                    getOptions: () => classOptions,
                                    placeholder: labels.selectClass,
                                    searchPlaceholder: labels.searchOption,
                                    emptyText: labels.noOptions,
                                    allowEmpty: false,
                                })"
                                class="min-w-[130px]"
                            >
                                @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'w-full rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-900 dark:border-white/15 dark:bg-gray-800 dark:text-white'])
                            </div>
                            <span class="text-xs text-gray-500">→</span>
                            <div
                                x-data="sheetCombobox({
                                    getValue: () => cloneTargetClassId,
                                    setValue: (val) => { cloneTargetClassId = val; },
                                    getOptions: () => classOptions,
                                    placeholder: labels.selectClass,
                                    searchPlaceholder: labels.searchOption,
                                    emptyText: labels.noOptions,
                                    allowEmpty: false,
                                })"
                                class="min-w-[130px]"
                            >
                                @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'w-full rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-900 dark:border-white/15 dark:bg-gray-800 dark:text-white'])
                            </div>
                            <button
                                type="button"
                                x-on:click="cloneClassSchedule()"
                                class="rounded-md bg-gray-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-gray-700 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200"
                            >
                                {{ __('academic.timetable.grid.apply_clone') }}
                            </button>
                        </div>
                    </div>

                    <template x-if="cloneNotice">
                        <div
                            :class="cloneNoticeType === 'warning'
                                ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30'
                                : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30'"
                            class="flex items-center justify-between rounded-md border px-2.5 py-1.5 text-xs font-medium"
                        >
                            <span x-text="cloneNotice"></span>
                            <button type="button" x-on:click="cloneNotice = ''" class="ml-2 opacity-70 hover:opacity-100">×</button>
                        </div>
                    </template>
                </div>
            @endif
        </div>

        @if ($this->validationErrors !== [])
            <div class="rounded-xl border border-danger-300 bg-danger-50 p-3 text-xs text-danger-800 dark:border-danger-500/30 dark:bg-danger-950/40 dark:text-danger-200">
                <ul class="list-disc space-y-0.5 pl-4">
                    @foreach ($this->validationErrors as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($this->classGroups->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center dark:border-white/15 dark:bg-gray-900">
                <p class="text-sm font-medium text-gray-700 dark:text-gray-200">
                    {{ __('academic.timetable.grid.no_classes_in_year', ['year' => $this->academicYear->name]) }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ __('academic.timetable.grid.no_classes_hint') }}
                </p>
            </div>
        @else
            {{-- EXCEL-LIKE SPREADSHEET VIEW --}}
            <div
                x-show="layout === 'sheet'"
                class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-white/10 dark:bg-gray-900"
            >
                <div
                    class="max-h-[70vh] overflow-auto"
                    x-on:scroll="window.dispatchEvent(new CustomEvent('timetable-sheet-scrolled'))"
                >
                    <table role="grid" class="w-full border-collapse text-left text-xs">
                        <thead class="sticky top-0 z-10 bg-gray-100 text-[11px] font-semibold uppercase tracking-wide text-gray-600 shadow-[inset_0_-1px_0_0_rgba(0,0,0,0.1)] dark:bg-gray-800 dark:text-gray-300 dark:shadow-[inset_0_-1px_0_0_rgba(255,255,255,0.1)]">
                            <tr>
                                <th class="w-12 border-r border-gray-200 px-2 py-2 text-center dark:border-white/10">#</th>
                                <th class="min-w-[140px] border-r border-gray-200 px-2.5 py-2 dark:border-white/10">{{ __('academic.timetable.col_class') }}</th>
                                <th class="min-w-[125px] border-r border-gray-200 px-2.5 py-2 dark:border-white/10">{{ __('academic.timetable.day') }}</th>
                                <th class="w-28 border-r border-gray-200 px-2.5 py-2 dark:border-white/10">{{ __('academic.timetable.start_time') }}</th>
                                <th class="w-28 border-r border-gray-200 px-2.5 py-2 dark:border-white/10">{{ __('academic.timetable.end_time') }}</th>
                                <th class="min-w-[200px] border-r border-gray-200 px-2.5 py-2 dark:border-white/10">{{ __('academic.timetable.subject') }}</th>
                                <th class="min-w-[200px] border-r border-gray-200 px-2.5 py-2 dark:border-white/10">{{ __('academic.timetable.teacher') }}</th>
                                <th class="min-w-[125px] border-r border-gray-200 px-2.5 py-2 dark:border-white/10">{{ __('academic.timetable.col_room') }}</th>
                                <th class="w-16 border-r border-gray-200 px-2 py-2 text-center dark:border-white/10">{{ __('academic.timetable.is_active') }}</th>
                                <th class="w-24 px-2 py-2 text-center">{{ __('academic.timetable.grid.actions_col') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                            <template x-if="filteredRows.length === 0">
                                <tr>
                                    <td colspan="10" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                        <span x-text="labels.noSessions"></span>
                                    </td>
                                </tr>
                            </template>

                            <template x-for="(row, visibleIdx) in filteredRows" :key="row.uid">
                                <tr
                                    :class="[
                                        rowConflicts(row).length > 0
                                            ? 'bg-amber-50/70 dark:bg-amber-950/25'
                                            : (visibleIdx % 2 === 1 ? 'bg-gray-50/40 dark:bg-white/[0.02]' : 'bg-white dark:bg-gray-900'),
                                        !row.is_active ? 'opacity-65' : ''
                                    ]"
                                    class="group transition-colors hover:bg-primary-50/30 dark:hover:bg-primary-950/20"
                                >
                                    {{-- Row Gutter # + Conflict tooltip --}}
                                    <td class="border-r border-gray-200 bg-gray-50/80 px-2 py-1 text-center font-mono text-[11px] text-gray-500 select-none dark:border-white/10 dark:bg-white/5 dark:text-gray-400">
                                        <div class="flex items-center justify-center gap-1">
                                            <span x-text="visibleIdx + 1"></span>
                                            <template x-if="rowConflicts(row).length > 0">
                                                <span
                                                    class="inline-flex h-4 w-4 items-center justify-center rounded-full bg-amber-500 text-[10px] font-bold text-white"
                                                    :title="rowConflicts(row).join(' • ')"
                                                >!</span>
                                            </template>
                                        </div>
                                    </td>

                                    {{-- Class Group (Searchable Combobox) --}}
                                    <td class="border-r border-gray-200 p-0 dark:border-white/10">
                                        <template x-if="isEditMode()">
                                            <div
                                                x-data="sheetCombobox({
                                                    getValue: () => row.class_group_id,
                                                    setValue: (val) => { row.class_group_id = val; markDirty(); },
                                                    getOptions: () => classOptions,
                                                    placeholder: labels.selectClass,
                                                    searchPlaceholder: labels.searchOption,
                                                    emptyText: labels.noOptions,
                                                    allowEmpty: false,
                                                    rowIndex: () => visibleIdx,
                                                    colIndex: 0,
                                                    onNavigate: (ev, r, c) => handleCellKey(ev, r, c, true),
                                                })"
                                            >
                                                @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'h-9 w-full border-0 bg-transparent px-2 text-xs font-semibold text-gray-900 focus:bg-primary-50/50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 dark:text-white dark:focus:bg-primary-950/40'])
                                            </div>
                                        </template>
                                        <template x-if="!isEditMode()">
                                            <div class="px-2.5 py-2 font-semibold text-gray-900 dark:text-white" x-text="className(row.class_group_id)"></div>
                                        </template>
                                    </td>

                                    {{-- Day of Week (Searchable Combobox) --}}
                                    <td class="border-r border-gray-200 p-0 dark:border-white/10">
                                        <template x-if="isEditMode()">
                                            <div
                                                x-data="sheetCombobox({
                                                    getValue: () => row.day_of_week,
                                                    setValue: (val) => { row.day_of_week = val; markDirty(); },
                                                    getOptions: () => dayOptions,
                                                    placeholder: labels.selectDay,
                                                    searchPlaceholder: labels.searchOption,
                                                    emptyText: labels.noOptions,
                                                    allowEmpty: false,
                                                    rowIndex: () => visibleIdx,
                                                    colIndex: 1,
                                                    onNavigate: (ev, r, c) => handleCellKey(ev, r, c, true),
                                                })"
                                            >
                                                @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'h-9 w-full border-0 bg-transparent px-2 text-xs text-gray-800 focus:bg-primary-50/50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 dark:text-gray-100 dark:focus:bg-primary-950/40'])
                                            </div>
                                        </template>
                                        <template x-if="!isEditMode()">
                                            <div class="px-2.5 py-2 text-gray-700 dark:text-gray-200" x-text="dayName(row.day_of_week)"></div>
                                        </template>
                                    </td>

                                    {{-- Start Time --}}
                                    <td class="border-r border-gray-200 p-0 dark:border-white/10">
                                        <template x-if="isEditMode()">
                                            <input
                                                type="time"
                                                x-model="row.start_time"
                                                x-on:change="markDirty()"
                                                :data-row="visibleIdx"
                                                data-col="2"
                                                x-on:keydown="handleCellKey($event, visibleIdx, 2, false)"
                                                class="h-9 w-full border-0 bg-transparent px-2 font-mono text-xs text-gray-900 focus:bg-primary-50/50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 dark:text-white dark:focus:bg-primary-950/40"
                                            />
                                        </template>
                                        <template x-if="!isEditMode()">
                                            <div class="px-2.5 py-2 font-mono text-gray-800 dark:text-gray-100" x-text="row.start_time"></div>
                                        </template>
                                    </td>

                                    {{-- End Time --}}
                                    <td class="border-r border-gray-200 p-0 dark:border-white/10">
                                        <template x-if="isEditMode()">
                                            <input
                                                type="time"
                                                x-model="row.end_time"
                                                x-on:change="markDirty()"
                                                :data-row="visibleIdx"
                                                data-col="3"
                                                x-on:keydown="handleCellKey($event, visibleIdx, 3, false)"
                                                class="h-9 w-full border-0 bg-transparent px-2 font-mono text-xs text-gray-900 focus:bg-primary-50/50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 dark:text-white dark:focus:bg-primary-950/40"
                                            />
                                        </template>
                                        <template x-if="!isEditMode()">
                                            <div class="px-2.5 py-2 font-mono text-gray-800 dark:text-gray-100" x-text="row.end_time"></div>
                                        </template>
                                    </td>

                                    {{-- Subject (Searchable Combobox, auto-fills default teacher on change!) --}}
                                    <td class="border-r border-gray-200 p-0 dark:border-white/10">
                                        <template x-if="isEditMode()">
                                            <div
                                                x-data="sheetCombobox({
                                                    getValue: () => row.subject_id,
                                                    setValue: (val) => { row.subject_id = val; onSubjectChange(row); },
                                                    getOptions: () => subjectOptions,
                                                    placeholder: labels.selectSubject,
                                                    searchPlaceholder: labels.searchOption,
                                                    emptyText: labels.noOptions,
                                                    allowEmpty: false,
                                                    rowIndex: () => visibleIdx,
                                                    colIndex: 4,
                                                    onNavigate: (ev, r, c) => handleCellKey(ev, r, c, true),
                                                })"
                                            >
                                                @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'h-9 w-full border-0 bg-transparent px-2 text-xs font-medium text-gray-900 focus:bg-primary-50/50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 dark:text-white dark:focus:bg-primary-950/40'])
                                            </div>
                                        </template>
                                        <template x-if="!isEditMode()">
                                            <div class="px-2.5 py-2 font-medium text-gray-900 dark:text-white" x-text="subjectName(row.subject_id)"></div>
                                        </template>
                                    </td>

                                    {{-- Teacher (Searchable Combobox) --}}
                                    <td class="border-r border-gray-200 p-0 dark:border-white/10">
                                        <template x-if="isEditMode()">
                                            <div
                                                x-data="sheetCombobox({
                                                    getValue: () => row.teacher_id,
                                                    setValue: (val) => { row.teacher_id = val; markDirty(); },
                                                    getOptions: () => teacherOptions,
                                                    placeholder: labels.unassigned,
                                                    searchPlaceholder: labels.searchOption,
                                                    emptyText: labels.noOptions,
                                                    allowEmpty: true,
                                                    emptyLabel: labels.unassigned,
                                                    rowIndex: () => visibleIdx,
                                                    colIndex: 5,
                                                    onNavigate: (ev, r, c) => handleCellKey(ev, r, c, true),
                                                })"
                                            >
                                                @include('filament.resources.timetable-sessions.partials.combobox-markup', ['triggerClass' => 'h-9 w-full border-0 bg-transparent px-2 text-xs text-gray-800 focus:bg-primary-50/50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 dark:text-gray-100 dark:focus:bg-primary-950/40'])
                                            </div>
                                        </template>
                                        <template x-if="!isEditMode()">
                                            <div class="px-2.5 py-2 text-gray-700 dark:text-gray-200" x-text="teacherName(row.teacher_id)"></div>
                                        </template>
                                    </td>

                                    {{-- Room --}}
                                    <td class="border-r border-gray-200 p-0 dark:border-white/10">
                                        <template x-if="isEditMode()">
                                            <input
                                                type="text"
                                                x-model="row.room"
                                                x-on:input="markDirty()"
                                                :data-row="visibleIdx"
                                                data-col="6"
                                                x-on:keydown="handleCellKey($event, visibleIdx, 6, false)"
                                                placeholder="-"
                                                maxlength="100"
                                                class="h-9 w-full border-0 bg-transparent px-2.5 text-xs text-gray-800 placeholder-gray-400 focus:bg-primary-50/50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 dark:text-gray-100 dark:focus:bg-primary-950/40"
                                            />
                                        </template>
                                        <template x-if="!isEditMode()">
                                            <div class="px-2.5 py-2 text-gray-600 dark:text-gray-300" x-text="row.room || '-'"></div>
                                        </template>
                                    </td>

                                    {{-- Active Toggle --}}
                                    <td class="border-r border-gray-200 px-2 py-1 text-center dark:border-white/10">
                                        <template x-if="isEditMode()">
                                            <input
                                                type="checkbox"
                                                x-model="row.is_active"
                                                x-on:change="markDirty()"
                                                class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/20 dark:bg-gray-800"
                                            />
                                        </template>
                                        <template x-if="!isEditMode()">
                                            <span
                                                :class="row.is_active
                                                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300'
                                                    : 'bg-gray-200 text-gray-600 dark:bg-white/10 dark:text-gray-400'"
                                                class="inline-flex rounded px-1.5 py-0.5 text-[10px] font-semibold"
                                                x-text="row.is_active ? 'ON' : 'OFF'"
                                            ></span>
                                        </template>
                                    </td>

                                    {{-- Row Actions --}}
                                    <td class="px-2 py-1 text-center">
                                        <div class="flex items-center justify-center gap-1">
                                            <template x-if="subjectScanUrl(row)">
                                                <a
                                                    :href="subjectScanUrl(row)"
                                                    target="_blank"
                                                    rel="noopener"
                                                    title="{{ __('academic.timetable.action_scan') }}"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded text-info-600 hover:bg-info-50 dark:text-info-400 dark:hover:bg-info-500/10"
                                                >
                                                    <x-filament::icon icon="heroicon-o-qr-code" class="h-4 w-4" />
                                                </a>
                                            </template>
                                            <template x-if="isEditMode()">
                                                <div class="flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        x-on:click="duplicateRow(row)"
                                                        title="{{ __('academic.timetable.grid.duplicate_row') }}"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10"
                                                    >
                                                        <x-filament::icon icon="heroicon-o-document-duplicate" class="h-3.5 w-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        x-on:click="removeRow(row.uid)"
                                                        title="{{ __('academic.timetable.grid.delete_row') }}"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded text-danger-600 hover:bg-danger-50 dark:text-danger-400 dark:hover:bg-danger-500/10"
                                                    >
                                                        <x-filament::icon icon="heroicon-o-trash" class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 bg-gray-50 px-3 py-2 text-[11px] text-gray-500 dark:border-white/10 dark:bg-gray-800/70 dark:text-gray-400">
                    <span>{{ __('academic.timetable.grid.keyboard_hint') }}</span>
                    @if ($canEdit)
                        <button
                            type="button"
                            x-show="isEditMode()"
                            x-on:click="addRows(1)"
                            class="font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400"
                        >
                            + {{ __('academic.timetable.grid.add_row') }}
                        </button>
                    @endif
                </div>
            </div>

            {{-- WEEKLY MATRIX VIEW --}}
            <div x-show="layout === 'matrix'" x-cloak class="space-y-4">
                <template x-for="cg in matrixClasses" :key="cg.id">
                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-white/10 dark:bg-gray-900">
                        <div class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-4 py-2.5 dark:border-white/10 dark:bg-gray-800/70">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold text-gray-900 dark:text-white" x-text="cg.name"></span>
                                <span
                                    class="rounded bg-primary-100 px-2 py-0.5 text-[11px] font-semibold text-primary-700 dark:bg-primary-500/20 dark:text-primary-300"
                                    x-text="classRowCount(cg.id) + ' ' + @js(__('academic.timetable.grid.sessions_unit'))"
                                ></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 divide-y divide-gray-200 md:grid-cols-6 md:divide-x md:divide-y-0 dark:divide-white/10">
                            <template x-for="dayKey in matrixDayKeys" :key="dayKey">
                                <div class="flex flex-col p-2.5">
                                    <div class="mb-2 border-b border-gray-100 pb-1 text-xs font-bold uppercase tracking-wide text-gray-600 dark:border-white/10 dark:text-gray-300" x-text="days[dayKey]"></div>
                                    <div class="space-y-2">
                                        <template x-for="cell in matrixCells(cg.id, dayKey)" :key="cell.uid">
                                            <div
                                                :class="[
                                                    rowConflicts(cell).length > 0
                                                        ? 'border-amber-400 bg-amber-50/70 dark:border-amber-500/50 dark:bg-amber-950/30'
                                                        : 'border-gray-200 bg-gray-50/60 dark:border-white/10 dark:bg-white/[0.03]',
                                                    !cell.is_active ? 'opacity-55' : ''
                                                ]"
                                                class="rounded-lg border p-2 text-xs"
                                            >
                                                <div class="flex items-center justify-between gap-1">
                                                    <span class="font-mono text-[11px] font-bold text-primary-700 dark:text-primary-300" x-text="cell.start_time + ' - ' + cell.end_time"></span>
                                                    <template x-if="!cell.is_active">
                                                        <span class="rounded bg-gray-200 px-1 text-[10px] text-gray-600 dark:bg-white/10 dark:text-gray-300" x-text="labels.inactive"></span>
                                                    </template>
                                                </div>
                                                <div class="mt-1 font-semibold text-gray-900 dark:text-white" x-text="subjectName(cell.subject_id)"></div>
                                                <div class="mt-0.5 text-[11px] text-gray-600 dark:text-gray-300" x-text="teacherName(cell.teacher_id)"></div>
                                                <div class="mt-1 flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
                                                    <span x-text="cell.room || '-'"></span>
                                                    <template x-if="subjectScanUrl(cell)">
                                                        <a
                                                            :href="subjectScanUrl(cell)"
                                                            target="_blank"
                                                            rel="noopener"
                                                            class="inline-flex items-center gap-0.5 font-medium text-info-600 hover:underline dark:text-info-400"
                                                        >
                                                            <span>QR</span>
                                                        </a>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="matrixCells(cg.id, dayKey).length === 0">
                                            <p class="py-3 text-center text-[11px] text-gray-400 dark:text-gray-600">—</p>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        @endif
    </div>

    <script>
        function clonePlain(value) {
            if (value === undefined || value === null) {
                return value;
            }
            return JSON.parse(JSON.stringify(value));
        }

        function sheetCombobox(cfg) {
            return {
                open: false,
                search: '',
                highlightedIndex: 0,
                panelStyle: '',
                searchPlaceholderText: cfg.searchPlaceholder || '',
                emptyTextLabel: cfg.emptyText || '',

                init() {
                    window.addEventListener('timetable-sheet-scrolled', () => {
                        if (this.open) this.close();
                    });
                },

                getRowIndex() {
                    return typeof cfg.rowIndex === 'function' ? cfg.rowIndex() : null;
                },

                getColIndex() {
                    return cfg.colIndex !== undefined ? cfg.colIndex : null;
                },

                get currentValue() {
                    const val = cfg.getValue ? cfg.getValue() : '';
                    return val === null || val === undefined ? '' : String(val);
                },

                get allOptions() {
                    const opts = cfg.getOptions ? cfg.getOptions() : [];
                    if (cfg.allowEmpty) {
                        return [
                            { value: '', label: cfg.emptyLabel || cfg.placeholder || '—' },
                            ...opts,
                        ];
                    }
                    return opts;
                },

                get filteredOptions() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) return this.allOptions;
                    return this.allOptions.filter((opt) =>
                        String(opt.label || '').toLowerCase().includes(q)
                    );
                },

                get selectedLabel() {
                    const cur = this.currentValue;
                    if (!cur) {
                        return cfg.emptyLabel || cfg.placeholder || '—';
                    }
                    const found = this.allOptions.find((o) => String(o.value) === cur);
                    return found ? found.label : (cfg.placeholder || '—');
                },

                get hasValue() {
                    return this.currentValue !== '';
                },

                toggle() {
                    if (this.open) {
                        this.close();
                    } else {
                        this.openMenu();
                    }
                },

                openMenu() {
                    this.search = '';
                    this.open = true;
                    const cur = this.currentValue;
                    const idx = this.filteredOptions.findIndex((o) => String(o.value) === cur);
                    this.highlightedIndex = idx >= 0 ? idx : 0;
                    this.positionPanel();
                    this.$nextTick(() => {
                        this.positionPanel();
                        this.$refs.searchInput?.focus();
                    });
                },

                positionPanel() {
                    const el = this.$refs.trigger;
                    if (!el) return;
                    const rect = el.getBoundingClientRect();
                    const width = Math.max(rect.width, 230);
                    const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
                    const spaceBelow = window.innerHeight - rect.bottom;
                    const openUp = spaceBelow < 250 && rect.top > 250;

                    if (openUp) {
                        const bottom = window.innerHeight - rect.top + 4;
                        this.panelStyle = `position:fixed;left:${left}px;bottom:${bottom}px;width:${width}px;z-index:9999;`;
                    } else {
                        const top = rect.bottom + 4;
                        this.panelStyle = `position:fixed;left:${left}px;top:${top}px;width:${width}px;z-index:9999;`;
                    }
                },

                close(refocusTrigger = false) {
                    this.open = false;
                    if (refocusTrigger) {
                        this.$nextTick(() => this.$refs.trigger?.focus());
                    }
                },

                selectOption(opt) {
                    if (cfg.setValue) {
                        cfg.setValue(String(opt.value));
                    }
                    this.close(true);
                },

                moveHighlight(delta) {
                    const list = this.filteredOptions;
                    if (!list.length) return;
                    this.highlightedIndex = (this.highlightedIndex + delta + list.length) % list.length;
                    this.$nextTick(() => {
                        const item = this.$refs.listbox?.children?.[this.highlightedIndex];
                        item?.scrollIntoView({ block: 'nearest' });
                    });
                },

                selectHighlighted() {
                    const opt = this.filteredOptions[this.highlightedIndex];
                    if (opt) {
                        this.selectOption(opt);
                    }
                },

                handleTriggerKey(event) {
                    if (event.altKey && (event.key === 'ArrowUp' || event.key === 'ArrowDown' || event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
                        if (cfg.onNavigate && cfg.rowIndex !== undefined) {
                            cfg.onNavigate(event, cfg.rowIndex(), cfg.colIndex);
                        }
                        return;
                    }
                    if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === ' ' || event.key === 'Enter') {
                        event.preventDefault();
                        this.openMenu();
                    }
                },
            };
        }

        function academicTimetableSpreadsheet(config) {
            return {
                rows: clonePlain(config.initialRows || []),
                academicYearId: String(config.academicYearId || ''),
                yearOptions: config.yearOptions || [],
                classGroups: config.classGroups || [],
                subjects: config.subjects || [],
                teachers: config.teachers || [],
                days: config.days || {},
                subjectDefaults: config.subjectDefaults || {},
                canEdit: Boolean(config.canEdit),
                mode: config.initialMode || 'view',
                layout: config.initialLayout || 'sheet',
                scanBaseUrl: config.scanBaseUrl || '',
                labels: config.labels || {},
                filterClassId: '',
                filterDay: '',
                filterSubjectId: '',
                filterQuery: '',
                dirty: false,
                saving: false,
                showQuickTools: false,
                cloneSourceDay: '1',
                cloneTargetDay: '2',
                cloneSourceClassId: (config.classGroups?.[0]?.id) || '',
                cloneTargetClassId: (config.classGroups?.[1]?.id || config.classGroups?.[0]?.id) || '',
                cloneNotice: '',
                cloneNoticeType: 'success',
                sheetNotice: '',
                sheetNoticeType: 'success',
                fillingDefaults: false,
                uidCounter: 0,

                nextUid(prefix = 'row') {
                    this.uidCounter++;
                    return `${prefix}-${Date.now()}-${this.uidCounter}-${Math.random().toString(36).slice(2, 6)}`;
                },

                reloadFromServerPayload(detail) {
                    if (detail?.rows) {
                        this.rows = clonePlain(detail.rows);
                    }
                    if (detail?.classGroups) {
                        this.classGroups = clonePlain(detail.classGroups);
                        if (!this.cloneSourceClassId && this.classGroups[0]) {
                            this.cloneSourceClassId = String(this.classGroups[0].id);
                        }
                        if (!this.cloneTargetClassId && (this.classGroups[1] || this.classGroups[0])) {
                            this.cloneTargetClassId = String((this.classGroups[1] || this.classGroups[0]).id);
                        }
                    }
                    this.dirty = false;
                },

                get classOptions() {
                    return this.classGroups.map((cg) => ({
                        value: String(cg.id),
                        label: cg.name,
                    }));
                },

                get dayOptions() {
                    return Object.entries(this.days).map(([key, label]) => ({
                        value: String(key),
                        label: String(label),
                    }));
                },

                get subjectOptions() {
                    return this.subjects.map((s) => ({
                        value: String(s.id),
                        label: `${s.name} (${s.code})`,
                    }));
                },

                get teacherOptions() {
                    return this.teachers.map((t) => ({
                        value: String(t.id),
                        label: t.name,
                    }));
                },

                isEditMode() {
                    return this.canEdit && this.$wire.mode === 'edit';
                },

                markDirty() {
                    this.dirty = true;
                },

                get filteredRows() {
                    const query = this.filterQuery.trim().toLowerCase();

                    return this.rows.filter((row) => {
                        if (this.filterClassId && String(row.class_group_id) !== String(this.filterClassId)) {
                            return false;
                        }
                        if (this.filterDay && String(row.day_of_week) !== String(this.filterDay)) {
                            return false;
                        }
                        if (this.filterSubjectId && String(row.subject_id) !== String(this.filterSubjectId)) {
                            return false;
                        }
                        if (query) {
                            const hay = [
                                this.className(row.class_group_id),
                                this.subjectName(row.subject_id),
                                this.teacherName(row.teacher_id),
                                row.room || '',
                            ].join(' ').toLowerCase();

                            if (!hay.includes(query)) {
                                return false;
                            }
                        }

                        return true;
                    });
                },

                get matrixClasses() {
                    if (this.filterClassId) {
                        return this.classGroups.filter((cg) => String(cg.id) === String(this.filterClassId));
                    }

                    return this.classGroups;
                },

                get matrixDayKeys() {
                    if (this.filterDay) {
                        return [String(this.filterDay)];
                    }

                    const baseDays = ['1', '2', '3', '4', '5', '6'];
                    const hasSunday = this.rows.some((r) => String(r.day_of_week) === '7');

                    return hasSunday ? [...baseDays, '7'] : baseDays;
                },

                matrixCells(classGroupId, dayKey) {
                    return this.filteredRows
                        .filter((r) => String(r.class_group_id) === String(classGroupId) && String(r.day_of_week) === String(dayKey))
                        .slice()
                        .sort((a, b) => (a.start_time || '').localeCompare(b.start_time || ''));
                },

                classRowCount(classGroupId) {
                    return this.filteredRows.filter((r) => String(r.class_group_id) === String(classGroupId)).length;
                },

                className(id) {
                    return this.classGroups.find((c) => String(c.id) === String(id))?.name || '—';
                },

                dayName(day) {
                    return this.days[String(day)] || '—';
                },

                subjectName(id) {
                    const subj = this.subjects.find((s) => String(s.id) === String(id));
                    return subj ? `${subj.name} (${subj.code})` : '—';
                },

                teacherName(id) {
                    if (!id) {
                        return this.labels.unassigned;
                    }
                    return this.teachers.find((t) => String(t.id) === String(id))?.name || this.labels.unassigned;
                },

                subjectScanUrl(row) {
                    const subj = this.subjects.find((s) => String(s.id) === String(row.subject_id));
                    const code = subj?.unique_code || row.subject_unique_code;
                    return code ? `${this.scanBaseUrl}/${code}` : null;
                },

                onSubjectChange(row) {
                    const defaultTeacherId = this.subjectDefaults[String(row.subject_id)] || '';
                    if (defaultTeacherId) {
                        row.teacher_id = defaultTeacherId;
                    }
                    this.markDirty();
                },

                newEmptyRow() {
                    return {
                        uid: this.nextUid('new'),
                        id: null,
                        class_group_id: this.filterClassId || (this.classGroups[0]?.id || ''),
                        day_of_week: this.filterDay || '1',
                        start_time: '07:30',
                        end_time: '09:00',
                        subject_id: this.filterSubjectId || '',
                        teacher_id: this.filterSubjectId ? (this.subjectDefaults[String(this.filterSubjectId)] || '') : '',
                        room: '',
                        is_active: true,
                        subject_unique_code: null,
                    };
                },

                addRows(count = 1) {
                    for (let i = 0; i < count; i++) {
                        this.rows.push(this.newEmptyRow());
                    }
                    this.markDirty();
                },

                duplicateRow(source) {
                    const idx = this.rows.findIndex((r) => r.uid === source.uid);
                    const clone = {
                        ...clonePlain(source),
                        uid: this.nextUid('dup'),
                        id: null,
                    };
                    if (idx >= 0) {
                        this.rows.splice(idx + 1, 0, clone);
                    } else {
                        this.rows.push(clone);
                    }
                    this.markDirty();
                },

                removeRow(uid) {
                    this.rows = this.rows.filter((r) => r.uid !== uid);
                    this.markDirty();
                },

                sortRows() {
                    const classOrder = new Map(this.classGroups.map((cg, idx) => [String(cg.id), idx]));
                    this.rows = this.rows.slice().sort((a, b) => {
                        const ca = classOrder.get(String(a.class_group_id)) ?? 9999;
                        const cb = classOrder.get(String(b.class_group_id)) ?? 9999;
                        if (ca !== cb) return ca - cb;

                        const da = Number(a.day_of_week || 99);
                        const db = Number(b.day_of_week || 99);
                        if (da !== db) return da - db;

                        return (a.start_time || '').localeCompare(b.start_time || '');
                    });
                },

                async fillDefaultTeachers() {
                    if (this.fillingDefaults) return;
                    this.fillingDefaults = true;
                    try {
                        const fresh = await this.$wire.getFreshSubjectDefaults();
                        if (fresh?.subjectDefaults) {
                            this.subjectDefaults = clonePlain(fresh.subjectDefaults);
                        }
                        if (fresh?.teachers) {
                            this.teachers = clonePlain(fresh.teachers);
                        }
                    } finally {
                        this.fillingDefaults = false;
                    }

                    const targets = this.filteredRows;
                    let filled = 0;

                    targets.forEach((row) => {
                        const currentTeacher = String(row.teacher_id ?? '').trim();
                        const subjectId = String(row.subject_id ?? '').trim();
                        const defaultTeacherId = subjectId ? String(this.subjectDefaults[subjectId] ?? '').trim() : '';

                        if (currentTeacher === '' && defaultTeacherId !== '') {
                            row.teacher_id = defaultTeacherId;
                            filled++;
                        }
                    });

                    if (filled > 0) {
                        this.markDirty();
                        this.sheetNoticeType = 'success';
                        this.sheetNotice = this.labels.defaultTeachersFilled.replace(':count', String(filled));
                    } else {
                        this.sheetNoticeType = 'warning';
                        this.sheetNotice = this.labels.defaultTeachersNone;
                    }
                },

                slotKey(row) {
                    return [
                        String(row.class_group_id || ''),
                        String(row.day_of_week || ''),
                        String(row.start_time || ''),
                        String(row.end_time || ''),
                        String(row.subject_id || ''),
                    ].join('|');
                },

                cloneDaySchedule() {
                    if (!this.cloneSourceDay || !this.cloneTargetDay || String(this.cloneSourceDay) === String(this.cloneTargetDay)) {
                        this.cloneNoticeType = 'warning';
                        this.cloneNotice = this.labels.cloneSameTarget;
                        return;
                    }

                    const sourceRows = this.rows.filter((r) => {
                        if (String(r.day_of_week) !== String(this.cloneSourceDay)) return false;
                        if (this.filterClassId && String(r.class_group_id) !== String(this.filterClassId)) return false;
                        return true;
                    });

                    if (sourceRows.length === 0) {
                        this.cloneNoticeType = 'warning';
                        this.cloneNotice = this.labels.cloneNoSource;
                        return;
                    }

                    const existingKeys = new Set(this.rows.map((r) => this.slotKey(r)));
                    let copied = 0;
                    let skipped = 0;

                    sourceRows.forEach((r) => {
                        const candidate = {
                            ...clonePlain(r),
                            uid: this.nextUid('clone-day'),
                            id: null,
                            day_of_week: String(this.cloneTargetDay),
                        };
                        const key = this.slotKey(candidate);
                        if (existingKeys.has(key)) {
                            skipped++;
                            return;
                        }
                        existingKeys.add(key);
                        this.rows.push(candidate);
                        copied++;
                    });

                    if (copied > 0) {
                        if (this.filterDay && String(this.filterDay) !== String(this.cloneTargetDay)) {
                            this.filterDay = '';
                        }
                        this.markDirty();
                    }

                    this.cloneNoticeType = copied > 0 ? 'success' : 'warning';
                    this.cloneNotice = this.labels.cloneDone
                        .replace(':copied', String(copied))
                        .replace(':skipped', String(skipped));
                },

                cloneClassSchedule() {
                    if (!this.cloneSourceClassId || !this.cloneTargetClassId || String(this.cloneSourceClassId) === String(this.cloneTargetClassId)) {
                        this.cloneNoticeType = 'warning';
                        this.cloneNotice = this.labels.cloneSameTarget;
                        return;
                    }

                    const sourceRows = this.rows.filter((r) => {
                        if (String(r.class_group_id) !== String(this.cloneSourceClassId)) return false;
                        if (this.filterDay && String(r.day_of_week) !== String(this.filterDay)) return false;
                        return true;
                    });

                    if (sourceRows.length === 0) {
                        this.cloneNoticeType = 'warning';
                        this.cloneNotice = this.labels.cloneNoSource;
                        return;
                    }

                    const existingKeys = new Set(this.rows.map((r) => this.slotKey(r)));
                    let copied = 0;
                    let skipped = 0;

                    sourceRows.forEach((r) => {
                        const candidate = {
                            ...clonePlain(r),
                            uid: this.nextUid('clone-class'),
                            id: null,
                            class_group_id: String(this.cloneTargetClassId),
                        };
                        const key = this.slotKey(candidate);
                        if (existingKeys.has(key)) {
                            skipped++;
                            return;
                        }
                        existingKeys.add(key);
                        this.rows.push(candidate);
                        copied++;
                    });

                    if (copied > 0) {
                        if (this.filterClassId && String(this.filterClassId) !== String(this.cloneTargetClassId)) {
                            this.filterClassId = '';
                        }
                        this.markDirty();
                    }

                    this.cloneNoticeType = copied > 0 ? 'success' : 'warning';
                    this.cloneNotice = this.labels.cloneDone
                        .replace(':copied', String(copied))
                        .replace(':skipped', String(skipped));
                },

                rowConflicts(targetRow) {
                    const issues = [];
                    if (!targetRow.class_group_id || !targetRow.day_of_week || !targetRow.subject_id || !targetRow.start_time || !targetRow.end_time) {
                        issues.push(this.labels.conflictRequired);
                    }
                    if (targetRow.start_time && targetRow.end_time && targetRow.start_time >= targetRow.end_time) {
                        issues.push(this.labels.conflictTime);
                    }

                    if (!targetRow.is_active || !targetRow.day_of_week || !targetRow.start_time || !targetRow.end_time || targetRow.start_time >= targetRow.end_time) {
                        return issues;
                    }

                    const hasClassConflict = this.rows.some((other) =>
                        other.uid !== targetRow.uid &&
                        other.is_active &&
                        other.class_group_id &&
                        String(other.class_group_id) === String(targetRow.class_group_id) &&
                        String(other.day_of_week) === String(targetRow.day_of_week) &&
                        other.start_time < targetRow.end_time &&
                        targetRow.start_time < other.end_time
                    );
                    if (hasClassConflict) {
                        issues.push(this.labels.conflictClass);
                    }

                    if (targetRow.teacher_id) {
                        const hasTeacherConflict = this.rows.some((other) =>
                            other.uid !== targetRow.uid &&
                            other.is_active &&
                            String(other.teacher_id) === String(targetRow.teacher_id) &&
                            String(other.day_of_week) === String(targetRow.day_of_week) &&
                            other.start_time < targetRow.end_time &&
                            targetRow.start_time < other.end_time
                        );
                        if (hasTeacherConflict) {
                            issues.push(this.labels.conflictTeacher);
                        }
                    }

                    return issues;
                },

                get conflictSummary() {
                    let total = 0;
                    const messages = new Set();
                    this.rows.forEach((row) => {
                        const list = this.rowConflicts(row);
                        if (list.length > 0) {
                            total++;
                            list.forEach((msg) => messages.add(msg));
                        }
                    });
                    return {
                        total,
                        details: Array.from(messages).join('\n'),
                    };
                },

                handleCellKey(event, rowIndex, colIndex, isSelect) {
                    const key = event.key;
                    let targetRow = rowIndex;
                    let targetCol = colIndex;

                    if (key === 'Enter') {
                        event.preventDefault();
                        targetRow = rowIndex + 1;
                    } else if (key === 'ArrowDown' && (!isSelect || event.altKey)) {
                        event.preventDefault();
                        targetRow = rowIndex + 1;
                    } else if (key === 'ArrowUp' && (!isSelect || event.altKey)) {
                        event.preventDefault();
                        targetRow = Math.max(0, rowIndex - 1);
                    } else if (key === 'ArrowRight' && (event.altKey || (!isSelect && event.target.selectionStart === event.target.value?.length))) {
                        event.preventDefault();
                        targetCol = Math.min(6, colIndex + 1);
                    } else if (key === 'ArrowLeft' && (event.altKey || (!isSelect && event.target.selectionStart === 0))) {
                        event.preventDefault();
                        targetCol = Math.max(0, colIndex - 1);
                    } else {
                        return;
                    }

                    this.$nextTick(() => {
                        const selector = `[data-row="${targetRow}"][data-col="${targetCol}"]`;
                        const el = this.$root.querySelector(selector);
                        if (el) {
                            el.focus();
                        }
                    });
                },

                async discardChanges() {
                    if (this.dirty && !window.confirm(this.labels.confirmDiscard)) {
                        return;
                    }
                    await this.$wire.loadRows();
                    this.rows = clonePlain(await this.$wire.get('rows'));
                    this.dirty = false;
                },

                async saveAll() {
                    if (this.saving) return;
                    this.saving = true;
                    try {
                        const result = await this.$wire.saveSchedule(clonePlain(this.rows));
                        if (result && result.ok) {
                            this.rows = clonePlain(await this.$wire.get('rows'));
                            this.dirty = false;
                        }
                    } finally {
                        this.saving = false;
                    }
                },
            };
        }
    </script>
</x-filament-panels::page>

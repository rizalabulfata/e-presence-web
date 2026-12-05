<x-filament-widgets::widget>
    @if (isset($user))
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
                <div class="min-w-0 space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-lg font-bold tracking-tight text-gray-950 sm:text-xl dark:text-white">
                            {{ $greeting }}
                        </h2>
                        <x-filament::badge :color="$roleColor" size="sm">
                            {{ $role->label() }}
                        </x-filament::badge>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-gray-600 dark:text-gray-400">
                        <span class="inline-flex items-center gap-1.5 font-medium text-gray-700 dark:text-gray-300">
                            <x-filament::icon icon="heroicon-m-calendar" class="h-4 w-4 text-primary-500" />
                            {{ $formattedDate }}
                        </span>

                        @if ($isMultiSchoolAggregate)
                            <span class="inline-flex items-center gap-1.5">
                                <x-filament::icon icon="heroicon-m-building-library" class="h-4 w-4 text-info-500" />
                                {{ __('dashboard.context.foundation_monitoring', ['count' => $context['active_schools_count']]) }}
                            </span>
                        @elseif ($context['school'])
                            <span class="inline-flex items-center gap-1.5 font-medium text-gray-700 dark:text-gray-300">
                                <x-filament::icon icon="heroicon-m-building-office-2" class="h-4 w-4 text-primary-500" />
                                {{ $context['school']->name }}
                                <span class="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-[11px] text-gray-600 dark:bg-white/10 dark:text-gray-300">
                                    {{ $context['school']->code }}
                                </span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 text-warning-600 dark:text-warning-400">
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="h-4 w-4" />
                                {{ __('dashboard.context.no_school_selected') }}
                            </span>
                        @endif

                        @if ($context['academic_year'])
                            <span class="inline-flex items-center gap-1.5">
                                <x-filament::icon icon="heroicon-m-academic-cap" class="h-4 w-4 text-gray-400" />
                                {{ __('dashboard.context.academic_year', ['name' => $context['academic_year']->name]) }}
                                @if ($context['semester'])
                                    · {{ $context['semester']->name }}
                                @endif
                            </span>
                        @endif

                        @if ($isTeacherScoped)
                            @if (! empty($context['homeroom_classes']))
                                <span class="inline-flex items-center gap-1.5 font-medium text-success-700 dark:text-success-400">
                                    <x-filament::icon icon="heroicon-m-user-group" class="h-4 w-4" />
                                    {{ __('dashboard.context.homeroom_classes', ['classes' => implode(', ', $context['homeroom_classes'])]) }}
                                </span>
                            @elseif ($context['teaching_class_count'] > 0)
                                <span class="inline-flex items-center gap-1.5 font-medium text-success-700 dark:text-success-400">
                                    <x-filament::icon icon="heroicon-m-book-open" class="h-4 w-4" />
                                    {{ __('dashboard.context.teaching_classes', ['count' => $context['teaching_class_count']]) }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-warning-600 dark:text-warning-400">
                                    <x-filament::icon icon="heroicon-m-information-circle" class="h-4 w-4" />
                                    {{ __('dashboard.context.no_classes_assigned') }}
                                </span>
                            @endif
                        @endif

                        @if (! $isMultiSchoolAggregate && $context['school'])
                            @if ($context['calendar_day'] && ! $context['calendar_day']->is_school_day)
                                <span class="inline-flex items-center gap-1.5 text-amber-600 dark:text-amber-400">
                                    <x-filament::icon icon="heroicon-m-sparkles" class="h-4 w-4" />
                                    {{ __('dashboard.context.holiday_today', ['label' => $context['calendar_day']->description ?: $context['calendar_day']->type]) }}
                                </span>
                            @elseif ($context['today_schedule'])
                                <span class="inline-flex items-center gap-1.5">
                                    <x-filament::icon icon="heroicon-m-clock" class="h-4 w-4 text-emerald-500" />
                                    {{ __('dashboard.context.gate_schedule', [
                                        'start' => substr((string) $context['today_schedule']->checkin_start, 0, 5),
                                        'cutoff' => substr((string) $context['today_schedule']->checkin_cutoff, 0, 5),
                                        'out_start' => substr((string) $context['today_schedule']->checkout_start, 0, 5),
                                        'out_end' => substr((string) $context['today_schedule']->checkout_end, 0, 5),
                                    ]) }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-gray-500">
                                    <x-filament::icon icon="heroicon-m-clock" class="h-4 w-4 text-gray-400" />
                                    {{ __('dashboard.context.no_schedule_today') }}
                                </span>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="flex w-full flex-col gap-3 xl:w-auto xl:items-end">
                    @if ($user->isSuperAdmin() && $schools->isNotEmpty())
                        <div class="flex w-full flex-col gap-1.5 sm:w-auto sm:flex-row sm:items-center sm:gap-2">
                            <label for="dashboard-school-switcher" class="text-xs font-medium text-gray-500 dark:text-gray-400 sm:whitespace-nowrap">
                                {{ __('dashboard.context.switch_school') }}:
                            </label>
                            <x-filament::input.wrapper class="w-full sm:w-auto sm:min-w-[220px]">
                                <x-filament::input.select
                                    id="dashboard-school-switcher"
                                    wire:model.live="selectedSchoolId"
                                >
                                    @foreach ($schools as $schoolOption)
                                        <option value="{{ $schoolOption->id }}">
                                            {{ $schoolOption->name }} ({{ $schoolOption->code }})
                                        </option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </div>
                    @endif

                    @if ($quickActions->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-2 xl:justify-end">
                            @foreach ($quickActions as $action)
                                <x-filament::button
                                    tag="a"
                                    :href="$action['url']"
                                    :icon="$action['icon']"
                                    :color="$action['color']"
                                    size="sm"
                                >
                                    {{ $action['label'] }}
                                </x-filament::button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</x-filament-widgets::widget>

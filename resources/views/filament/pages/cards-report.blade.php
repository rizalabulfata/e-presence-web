<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Navigation Tabs & Actions --}}
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="w-full min-w-0 overflow-x-auto pb-1 lg:w-auto lg:pb-0">
                <x-filament::tabs class="w-max min-w-full sm:w-auto">
                    <x-filament::tabs.item
                        :active="$activeTab === 'no_cards'"
                        wire:click="setTab('no_cards')"
                        icon="heroicon-o-user-minus"
                    >
                        {{ __('card.report.tabs.no_cards') }}
                    </x-filament::tabs.item>

                    <x-filament::tabs.item
                        :active="$activeTab === 'issued_period'"
                        wire:click="setTab('issued_period')"
                        icon="heroicon-o-calendar-days"
                    >
                        {{ __('card.report.tabs.issued_period') }}
                    </x-filament::tabs.item>

                    <x-filament::tabs.item
                        :active="$activeTab === 'replacements'"
                        wire:click="setTab('replacements')"
                        icon="heroicon-o-arrow-path"
                    >
                        {{ __('card.report.tabs.replacements') }}
                    </x-filament::tabs.item>

                    <x-filament::tabs.item
                        :active="$activeTab === 'unknown_scans'"
                        wire:click="setTab('unknown_scans')"
                        icon="heroicon-o-question-mark-circle"
                    >
                        {{ __('card.report.tabs.unknown_scans') }}
                    </x-filament::tabs.item>

                    <x-filament::tabs.item
                        :active="$activeTab === 'blocked_attempts'"
                        wire:click="setTab('blocked_attempts')"
                        icon="heroicon-o-shield-exclamation"
                    >
                        {{ __('card.report.tabs.blocked_attempts') }}
                    </x-filament::tabs.item>
                </x-filament::tabs>
            </div>

            {{-- Mobile Filter Trigger & Export --}}
            <div class="flex flex-wrap items-center justify-between gap-2 md:hidden">
                @php
                    $activeFilterCount = match ($activeTab) {
                        'no_cards' => $noCardsRole !== 'all' ? 1 : 0,
                        'replacements' => $minReplacements > 1 ? 1 : 0,
                        default => 0,
                    };
                @endphp
                <x-filament::button
                    color="gray"
                    icon="heroicon-o-funnel"
                    size="sm"
                    x-on:click="$dispatch('open-modal', { id: 'mobile-filters-modal' })"
                >
                    {{ __('attendance.reports.filters.modal_trigger') }}
                    @if ($activeFilterCount > 0)
                        <x-slot name="badge">{{ $activeFilterCount }}</x-slot>
                    @endif
                </x-filament::button>

                <x-filament::button
                    wire:click="exportCsv"
                    icon="heroicon-o-arrow-down-tray"
                    color="gray"
                    size="sm"
                >
                    {{ __('card.report.export_csv_tab') }}
                </x-filament::button>
            </div>

            {{-- Desktop Export Controls --}}
            <div class="hidden md:flex flex-wrap items-center gap-2 shrink-0 sm:justify-end">
                <x-filament::input.wrapper class="w-36">
                    <x-filament::input.select wire:model.live="exportLocale">
                        <option value="id">{{ __('admin.common.locale_id') }}</option>
                        <option value="en">{{ __('admin.common.locale_en') }}</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <x-filament::button
                    wire:click="exportCsv"
                    icon="heroicon-o-arrow-down-tray"
                    color="gray"
                >
                    {{ __('card.report.export_csv_tab') }}
                </x-filament::button>
            </div>
        </div>

        {{-- Mobile Filters Modal --}}
        <x-filament::modal
            id="mobile-filters-modal"
            icon="heroicon-o-funnel"
            width="md"
            :heading="__('attendance.reports.filters.modal_heading')"
        >
            <div class="space-y-4">
                @if ($activeTab === 'no_cards')
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('card.report.no_cards.filter_role') }}</label>
                        <x-filament::input.wrapper class="w-full">
                            <x-filament::input.select wire:model.live="noCardsRole">
                                <option value="all">{{ __('card.report.no_cards.role_all') }}</option>
                                <option value="student">{{ __('card.report.no_cards.role_student') }}</option>
                                <option value="teacher">{{ __('card.report.no_cards.role_teacher') }}</option>
                                <option value="staff">{{ __('card.report.no_cards.role_staff') }}</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                @elseif ($activeTab === 'issued_period')
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('attendance.reports.filters.date_range') }}</label>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <x-filament::input.wrapper class="w-full">
                                <x-filament::input type="date" wire:model.live="issuedFrom" />
                            </x-filament::input.wrapper>
                            <x-filament::input.wrapper class="w-full">
                                <x-filament::input type="date" wire:model.live="issuedTo" />
                            </x-filament::input.wrapper>
                        </div>
                    </div>
                @elseif ($activeTab === 'replacements')
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('card.report.replacements.min_label') }}</label>
                        <x-filament::input.wrapper class="w-full">
                            <x-filament::input.select wire:model.live="minReplacements">
                                <option value="1">{{ __('card.report.replacements.times_gte', ['count' => 1]) }}</option>
                                <option value="2">{{ __('card.report.replacements.times_gte', ['count' => 2]) }}</option>
                                <option value="3">{{ __('card.report.replacements.times_gte', ['count' => 3]) }}</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                @endif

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

        {{-- TAB 1: Persons Without Active Cards --}}
        @if ($activeTab === 'no_cards')
            <x-filament::section
                :heading="__('card.report.no_cards.heading')"
                :description="__('card.report.no_cards.description')"
            >
                <x-slot name="afterHeader">
                    <div class="hidden md:flex flex-wrap items-center gap-2">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400">{{ __('card.report.no_cards.filter_role') }}</label>
                        <x-filament::input.wrapper class="w-full sm:w-40">
                            <x-filament::input.select wire:model.live="noCardsRole">
                                <option value="all">{{ __('card.report.no_cards.role_all') }}</option>
                                <option value="student">{{ __('card.report.no_cards.role_student') }}</option>
                                <option value="teacher">{{ __('card.report.no_cards.role_teacher') }}</option>
                                <option value="staff">{{ __('card.report.no_cards.role_staff') }}</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                </x-slot>

                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.no_cards.col_name') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.no_cards.col_id') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.no_cards.col_role') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.no_cards.col_class') }}</th>
                                <th class="px-4 py-3 text-end text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.no_cards.col_action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse ($this->persons_without_cards as $person)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white text-sm whitespace-nowrap">{{ $person->name }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $person->identifier_number ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <x-filament::badge :color="$person->type === 'student' ? 'info' : 'success'" size="sm">
                                            {{ \Illuminate\Support\Facades\Lang::has('roster.type.'.$person->type) ? __('roster.type.'.$person->type) : ucfirst($person->type) }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $person->classGroup?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-end whitespace-nowrap">
                                        <x-filament::link
                                            :href="$person->type === 'student' ? route('filament.admin.resources.students.edit', ['record' => $person->id]) : route('filament.admin.resources.teachers.edit', ['record' => $person->id])"
                                            size="sm"
                                        >
                                            {{ __('card.report.no_cards.register_action') }}
                                        </x-filament::link>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-check-circle"
                                            :heading="__('card.report.no_cards.empty_heading')"
                                            :description="__('card.report.no_cards.empty_desc')"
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
                :heading="__('card.report.issued.heading')"
                :description="__('card.report.issued.description')"
            >
                <x-slot name="afterHeader">
                    <div class="hidden md:flex items-center gap-2">
                        <x-filament::input.wrapper class="w-full min-w-0 sm:w-auto">
                            <x-filament::input type="date" wire:model.live="issuedFrom" />
                        </x-filament::input.wrapper>
                        <span class="text-xs text-gray-500 shrink-0">{{ __('admin.common.date_to') }}</span>
                        <x-filament::input.wrapper class="w-full min-w-0 sm:w-auto">
                            <x-filament::input type="date" wire:model.live="issuedTo" />
                        </x-filament::input.wrapper>
                    </div>
                </x-slot>

                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.issued.col_number') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.issued.col_owner') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.issued.col_role') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.issued.col_date') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.issued.col_officer') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.issued.col_channel') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.issued.col_status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse ($this->issued_cards as $card)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 font-mono font-medium text-gray-950 dark:text-white text-sm">{{ $card->card_number ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white text-sm">{{ $card->person?->name ?? __('card.lookup.unassigned_owner') }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">
                                        {{ $card->person?->type && \Illuminate\Support\Facades\Lang::has('roster.type.'.$card->person->type) ? __('roster.type.'.$card->person->type) : ucfirst($card->person?->type ?? '-') }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ $card->assigned_at?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ $card->assigner?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-xs uppercase text-gray-600 dark:text-gray-400">{{ $card->registration_channel ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <x-filament::badge :color="$card->status === 'active' ? 'success' : 'gray'" size="sm">
                                            {{ \Illuminate\Support\Facades\Lang::has('card.status.'.$card->status) ? __('card.status.'.$card->status) : ucfirst($card->status) }}
                                        </x-filament::badge>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-calendar"
                                            :heading="__('card.report.issued.empty_heading')"
                                            :description="__('card.report.issued.empty_desc')"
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
                :heading="__('card.report.replacements.heading')"
                :description="__('card.report.replacements.description')"
            >
                <x-slot name="afterHeader">
                    <div class="hidden md:flex flex-wrap items-center gap-2">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-400">{{ __('card.report.replacements.min_label') }}</label>
                        <x-filament::input.wrapper class="w-full sm:w-36">
                            <x-filament::input.select wire:model.live="minReplacements">
                                <option value="1">{{ __('card.report.replacements.times_gte', ['count' => 1]) }}</option>
                                <option value="2">{{ __('card.report.replacements.times_gte', ['count' => 2]) }}</option>
                                <option value="3">{{ __('card.report.replacements.times_gte', ['count' => 3]) }}</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                </x-slot>

                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.replacements.col_name') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.replacements.col_id') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.replacements.col_role') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.replacements.col_count') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.replacements.col_active') }}</th>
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
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">
                                        {{ \Illuminate\Support\Facades\Lang::has('roster.type.'.$person->type) ? __('roster.type.'.$person->type) : ucfirst($person->type) }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-filament::badge :color="$person->replaced_count >= 3 ? 'danger' : 'warning'" size="sm">
                                            {{ __('card.report.replacements.count_badge', ['count' => $person->replaced_count]) }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-400">
                                        {{ $active ? ($active->card_number ?? __('card.report.replacements.active_no_number')) : __('card.report.replacements.no_active_card') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-shield-check"
                                            :heading="__('card.report.replacements.empty_heading')"
                                            :description="__('card.report.replacements.empty_desc')"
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
                :heading="__('card.report.unknown_scans.heading')"
                :description="__('card.report.unknown_scans.description')"
            >
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.unknown_scans.col_hash') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.unknown_scans.col_freq') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.unknown_scans.col_first') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.unknown_scans.col_last') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.unknown_scans.col_device') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse ($this->unassigned_scans as $scan)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 font-mono text-xs text-gray-950 dark:text-white">{{ substr($scan->credential_hash, 0, 16) }}...</td>
                                    <td class="px-4 py-3">
                                        <x-filament::badge color="info" size="sm">
                                            {{ __('card.report.unknown_scans.times_badge', ['count' => $scan->scan_count]) }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ \Carbon\Carbon::parse($scan->first_seen_at)->translatedFormat('d M Y H:i') }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ \Carbon\Carbon::parse($scan->last_seen_at)->translatedFormat('d M Y H:i') }}</td>
                                    <td class="px-4 py-3 text-xs font-mono text-gray-600 dark:text-gray-400">{{ $scan->device_id ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12">
                                        <x-filament::empty-state
                                            icon="heroicon-o-inbox"
                                            :heading="__('card.report.unknown_scans.empty_heading')"
                                            :description="__('card.report.unknown_scans.empty_desc')"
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
                :heading="__('card.report.blocked_attempts.heading')"
                :description="__('card.report.blocked_attempts.description')"
            >
                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.blocked_attempts.col_time') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.blocked_attempts.col_owner') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.blocked_attempts.col_reason') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.blocked_attempts.col_device') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.report.blocked_attempts.col_hash') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse ($this->blocked_attempts as $attempt)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 text-xs font-medium text-gray-950 dark:text-white">{{ $attempt->scanned_at?->translatedFormat('d M Y H:i:s') ?? '-' }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-950 dark:text-white">{{ $attempt->person?->name ?? __('card.report.blocked_attempts.unlinked') }}</td>
                                    <td class="px-4 py-3">
                                        <x-filament::badge color="danger" size="sm">
                                            {{ \Illuminate\Support\Facades\Lang::has('attendance.reject_reasons.'.$attempt->reject_reason) ? __('attendance.reject_reasons.'.$attempt->reject_reason) : $attempt->reject_reason }}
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
                                            :heading="__('card.report.blocked_attempts.empty_heading')"
                                            :description="__('card.report.blocked_attempts.empty_desc')"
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

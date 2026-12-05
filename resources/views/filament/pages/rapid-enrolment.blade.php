<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Target & Class Picker Header --}}
        <x-filament::section>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('card.rapid.target_label') }}</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="targetType">
                            <option value="student">{{ __('card.rapid.target_student') }}</option>
                            <option value="staff">{{ __('card.rapid.target_staff') }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                @if($targetType === 'student')
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">{{ __('card.rapid.class_label') }}</label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="selectedClassGroupId">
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
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">{{ __('card.rapid.progress_label') }}</label>
                        <x-filament::badge color="primary" size="sm">
                            {{ $this->activeCardCount }}/{{ $this->totalTargetCount }} ({{ $this->progressPercent }}%)
                        </x-filament::badge>
                    </div>
                    <div class="w-full bg-gray-200 dark:bg-white/10 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-primary-600 h-2.5 rounded-full transition-all duration-300" style="width: {{ $this->progressPercent }}%"></div>
                    </div>
                </div>
            </div>
        </x-filament::section>

        {{-- Active Scan Station & Queue --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Scan Station (Focus on Next Person) --}}
            <div class="lg:col-span-7 space-y-4">
                @php
                    $currentPerson = $this->pendingPersons->first();
                @endphp

                @if($currentPerson)
                    <x-filament::section
                        :heading="__('card.rapid.active_queue_heading')"
                        icon="heroicon-o-bolt"
                    >
                        <x-slot name="headerEnd">
                            <x-filament::badge color="primary">
                                {{ $currentPerson->identifier_number ?? __('card.rapid.no_id_badge') }}
                            </x-filament::badge>
                        </x-slot>

                        <div class="flex items-center space-x-4 mb-6 p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5">
                            <div class="w-12 h-12 rounded-full bg-primary-100 dark:bg-primary-950 flex items-center justify-center text-primary-700 dark:text-primary-300 font-bold text-lg shrink-0">
                                {{ strtoupper(substr($currentPerson->name, 0, 1)) }}
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-gray-950 dark:text-white">
                                    {{ $currentPerson->name }}
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                    {{ $currentPerson->classGroup?->name ?? ($currentPerson->type === 'teacher' ? __('roster.type.teacher') : __('roster.type.staff')) }} &bull; {{ $currentPerson->gender === 'male' ? __('roster.gender.male') : __('roster.gender.female') }}
                                </p>
                            </div>
                        </div>

                        {{-- Scan Input Form --}}
                        <form wire:submit.prevent="assignCurrent" class="space-y-3">
                            <label for="rapid-scan-input" class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                {{ __('card.rapid.scan_label') }}
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input
                                    id="rapid-scan-input"
                                    type="password"
                                    wire:model="scanInput"
                                    autofocus
                                    :placeholder="__('card.rapid.scan_placeholder')"
                                    autocomplete="off"
                                    class="font-mono text-lg"
                                />
                            </x-filament::input.wrapper>
                            <p class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                                <x-filament::icon icon="heroicon-o-information-circle" class="w-4 h-4 text-primary-500 shrink-0" />
                                <span>{{ __('card.rapid.scan_help') }}</span>
                            </p>
                        </form>

                        {{-- Inline Alerts --}}
                        @if($errorMessage)
                            <div class="mt-4 p-3 rounded-lg bg-danger-50 dark:bg-danger-950/40 border border-danger-200 dark:border-danger-800 text-danger-700 dark:text-danger-300 text-xs flex items-center gap-2">
                                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="w-4 h-4 shrink-0" />
                                <span>{{ $errorMessage }}</span>
                            </div>
                        @endif

                        @if($successMessage)
                            <div class="mt-4 p-3 rounded-lg bg-success-50 dark:bg-success-950/40 border border-success-200 dark:border-success-800 text-success-700 dark:text-success-300 text-xs flex items-center gap-2">
                                <x-filament::icon icon="heroicon-o-check-circle" class="w-4 h-4 shrink-0" />
                                <span>{{ $successMessage }}</span>
                            </div>
                        @endif
                    </x-filament::section>
                @else
                    <x-filament::section>
                        <x-filament::empty-state
                            icon="heroicon-o-check-badge"
                            :heading="__('card.rapid.all_done_heading')"
                            :description="__('card.rapid.all_done_desc')"
                        />
                    </x-filament::section>
                @endif
            </div>

            {{-- Queue List Preview --}}
            <div class="lg:col-span-5">
                <x-filament::section
                    :heading="__('card.rapid.waiting_queue_heading')"
                    icon="heroicon-o-queue-list"
                >
                    <x-slot name="headerEnd">
                        <x-filament::badge color="gray">
                            {{ __('card.rapid.people_count', ['count' => $this->pendingPersons->count()]) }}
                        </x-filament::badge>
                    </x-slot>

                    @if($this->pendingPersons->isEmpty())
                        <div class="py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                            {{ __('card.rapid.no_pending') }}
                        </div>
                    @else
                        <div class="divide-y divide-gray-100 dark:divide-white/5 -mx-6 -mb-6 max-h-[460px] overflow-y-auto">
                            @foreach($this->pendingPersons as $idx => $p)
                                <div class="p-3.5 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-white/5 transition {{ $idx === 0 ? 'bg-primary-50/40 dark:bg-primary-950/20' : '' }}">
                                    <div class="flex items-center space-x-3">
                                        <span class="text-xs font-mono {{ $idx === 0 ? 'text-primary-600 font-bold' : 'text-gray-400' }}">
                                            #{{ $idx + 1 }}
                                        </span>
                                        <div>
                                            <div class="text-sm font-medium text-gray-950 dark:text-white">
                                                {{ $p->name }}
                                            </div>
                                            <div class="text-xs font-mono text-gray-500 dark:text-gray-400">
                                                {{ $p->identifier_number ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                    @if($idx === 0)
                                        <x-filament::badge color="primary" size="sm">
                                            {{ __('card.rapid.processing_badge') }}
                                        </x-filament::badge>
                                    @else
                                        <x-filament::badge color="gray" size="sm">
                                            {{ __('card.rapid.waiting_badge') }}
                                        </x-filament::badge>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            </div>
        </div>
    </div>
</x-filament-panels::page>

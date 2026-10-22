<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Target & Class Picker Header --}}
        <x-filament::section>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Target Pendaftaran</label>
                    <x-filament::input.wrapper>
                        <select wire:model.live="targetType" class="fi-input block w-full border-none bg-transparent py-1.5 text-base text-gray-950 focus:ring-0 dark:text-white sm:text-sm sm:leading-6">
                            <option value="student">Siswa per Kelas</option>
                            <option value="staff">Guru & Staf Sekolah</option>
                        </select>
                    </x-filament::input.wrapper>
                </div>

                @if($targetType === 'student')
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Pilih Rombongan Belajar (Kelas)</label>
                        <x-filament::input.wrapper>
                            <select wire:model.live="selectedClassGroupId" class="fi-input block w-full border-none bg-transparent py-1.5 text-base text-gray-950 focus:ring-0 dark:text-white sm:text-sm sm:leading-6">
                                @foreach($this->classGroups as $cg)
                                    <option value="{{ $cg->id }}">{{ $cg->name }}</option>
                                @endforeach
                            </select>
                        </x-filament::input.wrapper>
                    </div>
                @endif

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Kemajuan Pendaftaran</label>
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
                        heading="Antrean Aktif Saat Ini"
                        icon="heroicon-o-bolt"
                    >
                        <x-slot name="headerEnd">
                            <x-filament::badge color="primary">
                                {{ $currentPerson->identifier_number }}
                            </x-filament::badge>
                        </x-slot>

                        <div class="flex items-center space-x-4 mb-6 p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5">
                            <x-filament::avatar
                                :src="$currentPerson->photo_path ? asset('storage/'.$currentPerson->photo_path) : null"
                                size="lg"
                            />
                            <div>
                                <h3 class="text-xl font-bold text-gray-950 dark:text-white">
                                    {{ $currentPerson->name }}
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                    {{ $currentPerson->classGroup?->name ?? ($currentPerson->type === 'teacher' ? 'Guru' : 'Staf') }} &bull; {{ $currentPerson->gender === 'male' ? 'Laki-laki' : 'Perempuan' }}
                                </p>
                            </div>
                        </div>

                        {{-- Scan Input Form --}}
                        <form wire:submit.prevent="assignCurrent" class="space-y-3">
                            <label for="rapid-scan-input" class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                Tempelkan Kartu RFID ke Reader USB:
                            </label>
                            <x-filament::input.wrapper>
                                <x-filament::input
                                    id="rapid-scan-input"
                                    type="password"
                                    wire:model="scanInput"
                                    autofocus
                                    placeholder="Siap menerima scan kartu (otomatis fokus)..."
                                    autocomplete="off"
                                    class="font-mono text-lg"
                                />
                            </x-filament::input.wrapper>
                            <p class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                                <x-filament::icon icon="heroicon-o-information-circle" class="w-4 h-4 text-primary-500 shrink-0" />
                                <span>Input mengunci fokus otomatis. Begitu scanner membaca kartu (mengirim sinyal Enter), kartu langsung terdaftar dan sistem otomatis beralih ke orang berikutnya.</span>
                            </p>
                        </form>

                        {{-- Inline Alerts --}}
                        @if($errorMessage)
                            <div class="mt-4 p-3 bg-danger-50 dark:bg-danger-950/40 border border-danger-200 dark:border-danger-800 rounded-lg text-xs text-danger-700 dark:text-danger-300 flex items-center space-x-2">
                                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="w-4 h-4 text-danger-600 shrink-0" />
                                <span>{{ $errorMessage }}</span>
                            </div>
                        @endif

                        @if($successMessage)
                            <div class="mt-4 p-3 bg-success-50 dark:bg-success-950/40 border border-success-200 dark:border-success-800 rounded-lg text-xs text-success-700 dark:text-success-300 flex items-center space-x-2">
                                <x-filament::icon icon="heroicon-o-check-circle" class="w-4 h-4 text-success-600 shrink-0" />
                                <span>{{ $successMessage }}</span>
                            </div>
                        @endif
                    </x-filament::section>
                @else
                    <x-filament::section>
                        <x-filament::empty-state
                            icon="heroicon-o-check-badge"
                            heading="Semua Telah Terdaftar!"
                            description="Seluruh {{ $targetType === 'student' ? 'siswa pada kelas ini' : 'guru & staf' }} sudah memiliki kartu akses aktif."
                        />
                    </x-filament::section>
                @endif
            </div>

            {{-- Remaining Unassigned Queue List --}}
            <div class="lg:col-span-5">
                <x-filament::section
                    heading="Menunggu Penugasan"
                    icon="heroicon-o-queue-list"
                >
                    <x-slot name="headerEnd">
                        <x-filament::badge color="gray">
                            {{ $this->pendingPersons->count() }} Orang
                        </x-filament::badge>
                    </x-slot>

                    <div class="space-y-2 max-h-[500px] overflow-y-auto pr-1">
                        @forelse($this->pendingPersons as $idx => $person)
                            <div class="p-3 rounded-lg flex items-center justify-between {{ $idx === 0 ? 'bg-primary-50 dark:bg-primary-950/40 border border-primary-200 dark:border-primary-800' : 'bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5' }}">
                                <div class="flex items-center space-x-3 min-w-0">
                                    <div class="w-6 h-6 rounded-full {{ $idx === 0 ? 'bg-primary-600 text-white font-bold' : 'bg-gray-200 dark:bg-white/10 text-gray-700 dark:text-gray-300' }} flex items-center justify-center text-xs shrink-0">
                                        {{ $idx + 1 }}
                                    </div>
                                    <div class="truncate">
                                        <p class="text-xs font-semibold text-gray-950 dark:text-white truncate">
                                            {{ $person->name }}
                                        </p>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 font-mono">
                                            {{ $person->identifier_number }}
                                        </p>
                                    </div>
                                </div>
                                @if($idx === 0)
                                    <x-filament::badge color="primary" size="sm">
                                        Sedang Ditap
                                    </x-filament::badge>
                                @endif
                            </div>
                        @empty
                            <div class="py-6 text-center text-gray-400 text-xs">
                                Tidak ada antrean tersisa.
                            </div>
                        @endforelse
                    </div>
                </x-filament::section>
            </div>
        </div>
    </div>
</x-filament-panels::page>

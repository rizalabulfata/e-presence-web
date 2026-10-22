<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit.prevent="lookup" class="space-y-4">
            {{ $this->form }}

            <div class="flex items-center gap-3">
                <x-filament::button
                    type="submit"
                    icon="heroicon-o-magnifying-glass"
                    size="md"
                >
                    Cari Pemilik Kartu
                </x-filament::button>

                @if($lookupResult)
                    <x-filament::button
                        type="button"
                        color="gray"
                        wire:click="$set('lookupResult', null)"
                    >
                        Reset Hasil
                    </x-filament::button>
                @endif
            </div>
        </form>

        @if($lookupResult)
            @if($lookupResult['found'])
                <x-filament::section
                    heading="Data Kepemilikan Kartu Ditemukan"
                    icon="heroicon-o-identification"
                >
                    <x-slot name="headerEnd">
                        <x-filament::badge :color="$lookupResult['status_color']" size="lg">
                            Status: {{ $lookupResult['status_label'] }}
                        </x-filament::badge>
                    </x-slot>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        {{-- Data Kartu Fisik --}}
                        <div class="rounded-xl border border-gray-200 dark:border-gray-800 p-5 space-y-4 bg-gray-50/50 dark:bg-gray-900/40">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-o-credit-card" class="w-4 h-4 text-primary-500" />
                                Informasi Kartu RFID
                            </h4>

                            <dl class="grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">Nomor Kartu (Label)</dt>
                                    <dd class="font-bold text-gray-950 dark:text-white mt-0.5">{{ $lookupResult['card_number'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">Pratinjau Hash UID</dt>
                                    <dd class="font-mono text-xs text-gray-700 dark:text-gray-300 mt-0.5">{{ $lookupResult['preview'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">Tanggal Terbit</dt>
                                    <dd class="text-gray-700 dark:text-gray-300 mt-0.5">{{ $lookupResult['assigned_at'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">Kanal Pendaftaran</dt>
                                    <dd class="text-gray-700 dark:text-gray-300 mt-0.5">{{ $lookupResult['registration_channel'] }}</dd>
                                </div>
                            </dl>
                        </div>

                        {{-- Data Pemilik Kartu --}}
                        <div class="rounded-xl border border-gray-200 dark:border-gray-800 p-5 space-y-4 bg-gray-50/50 dark:bg-gray-900/40">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 flex items-center gap-2">
                                <x-filament::icon icon="heroicon-o-user" class="w-4 h-4 text-primary-500" />
                                Profil Pemilik Kartu
                            </h4>

                            <dl class="grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">Nama Pemilik</dt>
                                    <dd class="font-bold text-gray-950 dark:text-white mt-0.5">{{ $lookupResult['owner_name'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">NIS / NIP</dt>
                                    <dd class="font-mono text-gray-700 dark:text-gray-300 mt-0.5">{{ $lookupResult['identifier_number'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">Peran / Kategori</dt>
                                    <dd class="text-gray-700 dark:text-gray-300 mt-0.5">{{ $lookupResult['type'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">Kelas / Unit Kerja</dt>
                                    <dd class="text-gray-700 dark:text-gray-300 mt-0.5">{{ $lookupResult['group'] }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    @if(!empty($lookupResult['person_id']))
                        <x-slot name="footer">
                            <div class="flex items-center justify-end gap-3">
                                <x-filament::button
                                    tag="a"
                                    :href="$lookupResult['type_key'] === 'student' ? route('filament.admin.resources.students.edit', ['record' => $lookupResult['person_id']]) : route('filament.admin.resources.teachers.edit', ['record' => $lookupResult['person_id']])"
                                    icon="heroicon-o-pencil-square"
                                    color="gray"
                                    size="sm"
                                >
                                    Buka Detail Personil
                                </x-filament::button>
                            </div>
                        </x-slot>
                    @endif
                </x-filament::section>
            @else
                <x-filament::section>
                    <x-filament::empty-state
                        icon="heroicon-o-question-mark-circle"
                        heading="Kartu Belum Terdaftar"
                        :description="'Kartu dengan hash preview ' . $lookupResult['preview'] . ' belum terdaftar pada sistem sekolah ini.'"
                    >
                        <x-slot name="actions">
                            <x-filament::button
                                tag="a"
                                :href="route('filament.admin.pages.rapid-enrolment')"
                                icon="heroicon-o-bolt"
                                color="primary"
                            >
                                Daftarkan Melalui Pendaftaran Cepat
                            </x-filament::button>
                        </x-slot>
                    </x-filament::empty-state>
                </x-filament::section>
            @endif
        @endif
    </div>
</x-filament-panels::page>

<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit.prevent="processImport" class="space-y-4">
            {{ $this->form }}

            <div class="flex items-center justify-between">
                <div class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                    <x-filament::icon icon="heroicon-o-shield-check" class="w-4 h-4 text-emerald-500" />
                    <span>{{ __('card.import.security_note') }}</span>
                </div>

                <x-filament::button
                    type="submit"
                    icon="heroicon-o-play"
                    color="primary"
                    size="md"
                >
                    {{ __('card.import.start_button') }}
                </x-filament::button>
            </div>
        </form>

        @if($isProcessed)
            <x-filament::section
                :heading="__('card.import.results_title')"
                icon="heroicon-o-document-chart-bar"
            >
                <x-slot name="headerEnd">
                    <div class="flex items-center gap-2">
                        <x-filament::badge color="success" size="md" icon="heroicon-o-check">
                            {{ __('card.import.success_badge', ['count' => $successCount]) }}
                        </x-filament::badge>
                        @if($errorCount > 0)
                            <x-filament::badge color="danger" size="md" icon="heroicon-o-x-mark">
                                {{ __('card.import.error_badge', ['count' => $errorCount]) }}
                            </x-filament::badge>
                        @endif
                    </div>
                </x-slot>

                <div class="overflow-x-auto -mx-6 -mb-6">
                    <table class="w-full text-start divide-y divide-gray-200 dark:divide-white/5 text-sm">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.import.col_row') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.import.col_identifier') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.import.col_card_number') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.import.col_status') }}</th>
                                <th class="px-4 py-3 text-start text-xs font-semibold text-gray-950 dark:text-white uppercase tracking-wider">{{ __('card.import.col_result') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @foreach($previewRows as $row)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition duration-75">
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $row['row'] }}</td>
                                    <td class="px-4 py-3 font-mono font-medium text-gray-950 dark:text-white">{{ $row['identifier_number'] }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-400">{{ $row['card_number'] ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        @if($row['status'] === 'success')
                                            <x-filament::badge color="success" size="sm">
                                                {{ __('card.import.status_success') }}
                                            </x-filament::badge>
                                        @else
                                            <x-filament::badge color="danger" size="sm">
                                                {{ __('card.import.status_failed') }}
                                            </x-filament::badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-xs">{{ $row['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>

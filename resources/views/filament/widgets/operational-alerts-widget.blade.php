<x-filament-widgets::widget>
    <x-filament::section :heading="$heading">
        <div class="space-y-5">
            <div>
                <h4 class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    {{ __('dashboard.operations.queues_title') }}
                </h4>
                <div class="divide-y divide-gray-100 rounded-lg border border-gray-200 dark:divide-white/5 dark:border-white/10">
                    @foreach ($queues as $item)
                        <div class="flex items-start justify-between gap-3 px-3.5 py-2.5 sm:items-center">
                            <div class="flex min-w-0 flex-1 items-start gap-2.5 sm:items-center">
                                <x-filament::icon
                                    :icon="$item['icon']"
                                    class="mt-0.5 h-4 w-4 shrink-0 text-gray-400 sm:mt-0 dark:text-gray-500"
                                />
                                <span class="text-sm leading-snug text-gray-700 dark:text-gray-200">
                                    {{ $item['label'] }}
                                </span>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <x-filament::badge :color="$item['color']" size="sm">
                                    {{ $item['count'] }}
                                </x-filament::badge>

                                @if ($item['url'])
                                    <a
                                        href="{{ $item['url'] }}"
                                        class="text-xs font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400"
                                    >
                                        {{ __('dashboard.operations.view_all') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <h4 class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    {{ __('dashboard.operations.devices_title') }}
                </h4>

                @if ($devices->isEmpty())
                    <p class="rounded-lg border border-dashed border-gray-200 px-3.5 py-4 text-center text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
                        {{ __('dashboard.operations.no_devices') }}
                    </p>
                @else
                    <div class="space-y-2">
                        @foreach ($devices as $device)
                            @php
                                $deviceColor = match ($device->status) {
                                    'online' => 'success',
                                    'maintenance' => 'warning',
                                    default => 'danger',
                                };
                                $deviceLabel = match ($device->status) {
                                    'online' => __('dashboard.operations.device_online'),
                                    'maintenance' => __('dashboard.operations.device_maintenance'),
                                    default => __('dashboard.operations.device_offline'),
                                };
                            @endphp
                            <div class="flex flex-wrap items-center justify-between gap-2.5 rounded-lg border border-gray-200 px-3.5 py-2 sm:flex-nowrap dark:border-white/10">
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $device->name }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $device->location ?: strtoupper((string) $device->type) }}
                                        ·
                                        {{ $device->last_heartbeat_at ? $device->last_heartbeat_at->diffForHumans() : __('dashboard.operations.never_seen') }}
                                    </div>
                                </div>
                                <x-filament::badge :color="$deviceColor" size="sm" class="shrink-0">
                                    {{ $deviceLabel }}
                                </x-filament::badge>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

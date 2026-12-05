@php
    $currentSchool = app(\App\Domain\Shared\Contracts\CurrentSchool::class)->school();
@endphp

@if ($currentSchool)
    <div class="flex items-center me-3">
        <x-filament::badge
            icon="heroicon-m-building-office-2"
            color="primary"
            size="sm"
            class="h-8 gap-1.5"
        >
            <span class="font-medium hidden sm:inline">{{ $currentSchool->name }}</span>
            <span class="font-mono text-[10px] opacity-80 sm:ms-1">({{ $currentSchool->code }})</span>
        </x-filament::badge>
    </div>
    <style>
        .fi-topbar .fi-badge svg {
            width: 1rem !important;
            height: 1rem !important;
            max-width: 1rem !important;
            max-height: 1rem !important;
            flex-shrink: 0 !important;
        }
    </style>
@endif

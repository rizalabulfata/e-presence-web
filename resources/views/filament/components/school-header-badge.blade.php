@php
    $currentSchool = app(\App\Domain\Shared\Contracts\CurrentSchool::class)->school();
@endphp

@if ($currentSchool)
    <div class="fi-topbar-item flex items-center me-2">
        <x-filament::badge
            icon="heroicon-m-building-office-2"
            color="primary"
            size="md"
        >
            <span class="font-medium hidden sm:inline">{{ $currentSchool->name }}</span>
            <span class="font-mono text-xs opacity-80 sm:ms-1">({{ $currentSchool->code }})</span>
        </x-filament::badge>
    </div>
    <style>
        .fi-topbar .fi-badge .fi-icon {
            width: 1rem !important;
            height: 1rem !important;
            min-width: 1rem !important;
            min-height: 1rem !important;
            flex-shrink: 0 !important;
        }
    </style>
@endif

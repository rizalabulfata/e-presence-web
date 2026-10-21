@php
    $currentSchool = app(\App\Domain\Shared\Contracts\CurrentSchool::class)->school();
@endphp

@if ($currentSchool)
    <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-primary-50 dark:bg-primary-950/40 border border-primary-200 dark:border-primary-800 text-xs font-medium text-primary-700 dark:text-primary-300">
        <svg class="w-4 h-4 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
        </svg>
        <span>{{ $currentSchool->name }}</span>
        <span class="text-xs px-1.5 py-0.5 rounded bg-primary-200/50 dark:bg-primary-800/50 text-primary-800 dark:text-primary-200 uppercase font-mono">{{ $currentSchool->code }}</span>
    </div>
@endif

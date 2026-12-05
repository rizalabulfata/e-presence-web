@props([
    'variant' => 'light',
])

@php
    $currentLocale = app()->getLocale();
    $isDark = $variant === 'dark';
    $wrapperClasses = $isDark
        ? 'inline-flex items-center rounded-lg border border-white/15 bg-slate-900/80 p-0.5 text-xs backdrop-blur-sm'
        : 'inline-flex items-center rounded-lg border border-slate-200 bg-white/90 p-0.5 text-xs shadow-xs backdrop-blur-sm';
@endphp

<form action="{{ route('locale.switch') }}" method="POST" {{ $attributes->merge(['class' => $wrapperClasses]) }} aria-label="{{ __('admin.actions.switch_language') }}">
    @csrf
    @foreach (['id' => 'ID', 'en' => 'EN'] as $code => $label)
        @php
            $active = $currentLocale === $code;
            $buttonClasses = match (true) {
                $active && $isDark => 'bg-indigo-500 text-white font-semibold shadow-xs',
                $active => 'bg-slate-900 text-white font-semibold shadow-xs',
                $isDark => 'text-slate-300 hover:text-white font-medium',
                default => 'text-slate-600 hover:text-slate-900 font-medium',
            };
        @endphp
        <button
            type="submit"
            name="locale"
            value="{{ $code }}"
            class="px-2.5 py-1 rounded-md transition cursor-pointer {{ $buttonClasses }}"
            title="{{ $code === 'id' ? 'Bahasa Indonesia' : 'English' }}"
            @if ($active) aria-current="true" @endif
        >
            {{ $label }}
        </button>
    @endforeach
</form>

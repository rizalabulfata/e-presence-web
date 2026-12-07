@php
    use App\Domain\LoginAppearance\Services\LoginAppearanceResolver;
    use Illuminate\Support\Facades\Storage;

    $brandName = (string) config('app.name', 'SchoolAbsen');
    $isAuthPage = request()->routeIs('filament.admin.auth.*');
    $defaultLogo = asset('logo.webp');

    $logo = $defaultLogo;
    $logoDark = null;

    if ($isAuthPage) {
        $options = app(LoginAppearanceResolver::class)->options();
        $logo = filled($options->logo_path)
            ? Storage::disk('public')->url($options->logo_path)
            : $defaultLogo;
        $logoDark = filled($options->logo_dark_path)
            ? Storage::disk('public')->url($options->logo_dark_path)
            : null;
    }
@endphp

@if ($isAuthPage)
    <div class="flex h-full items-center justify-center">
        <img
            src="{{ $logo }}"
            alt="{{ $brandName }}"
            class="h-full w-auto max-w-48 object-contain drop-shadow-sm {{ $logoDark ? 'dark:hidden' : '' }}"
        />
        @if ($logoDark)
            <img
                src="{{ $logoDark }}"
                alt="{{ $brandName }}"
                class="hidden h-full w-auto max-w-48 object-contain drop-shadow-sm dark:block"
            />
        @endif
    </div>
@else
    <div class="flex h-full min-w-0 items-center gap-2.5">
        <img
            src="{{ $logo }}"
            alt="{{ $brandName }}"
            class="h-full w-auto shrink-0 object-contain drop-shadow-xs"
        />
        <span class="truncate text-sm font-bold tracking-tight text-gray-950 dark:text-white">
            {{ $brandName }}
        </span>
    </div>
@endif

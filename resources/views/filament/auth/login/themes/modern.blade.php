{{-- Modern · "Pagi di sekolah". Hero panel; the form side is Filament's own markup. --}}
@php
    use Illuminate\Support\Facades\Storage;

    $greetings = [
        'morning'   => __('login_appearance.modern.greeting.morning'),
        'noon'      => __('login_appearance.modern.greeting.noon'),
        'afternoon' => __('login_appearance.modern.greeting.afternoon'),
        'night'     => __('login_appearance.modern.greeting.night'),
    ];
    $tagline = filled($o['tagline']) ? $o['tagline'] : __('login_appearance.modern.tagline');
@endphp

<div class="lp-scene lp-scene--modern">
    <aside class="lp-modern-hero">
        <div class="lp-modern-brand">
            @if (filled($o['logo_path']))
                <img src="{{ Storage::disk('public')->url($o['logo_path']) }}" alt="">
            @else
                <span class="lp-modern-mark" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($o['title'], 0, 1)) }}</span>
            @endif
            <span>{{ $o['title'] }}</span>
        </div>

        <div class="lp-modern-greet">
            <p class="lp-modern-date" data-lp-date></p>
            <p class="lp-modern-greeting" data-lp-greeting data-words="{{ json_encode($greetings, JSON_UNESCAPED_UNICODE) }}">{{ __('login_appearance.modern.greeting.default') }}</p>
            <p class="lp-modern-tagline">{{ $tagline }}</p>
        </div>

        @if ($o['show_feature_highlights'])
            <ul class="lp-modern-points">
                <li>{{ __('login_appearance.modern.point_1') }}</li>
                <li>{{ __('login_appearance.modern.point_2') }}</li>
                <li>{{ __('login_appearance.modern.point_3') }}</li>
            </ul>
        @endif
    </aside>
    @include('filament.auth.login.partials.footer', ['o' => $o])
</div>

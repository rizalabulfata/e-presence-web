{{-- Retro · "Kartu Presensi". Card, stamp and paper are styled in retro.css on Filament's own markup. --}}
<div class="lp-scene lp-scene--retro">
    <div class="lp-retro-desk" aria-hidden="true"></div>
    <p class="lp-retro-caption" aria-hidden="true">{{ __('login_appearance.retro.caption') }}</p>
    @include('filament.auth.login.partials.footer', ['o' => $o])
</div>

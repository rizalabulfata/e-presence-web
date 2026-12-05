{{-- Animated · "Tap". Background layers only; card is Filament's own markup. --}}
<div class="lp-scene lp-scene--animated">
    <div class="lp-anim" aria-hidden="true">
        <span class="lp-blob lp-blob--a"></span>
        <span class="lp-blob lp-blob--b"></span>
        <span class="lp-blob lp-blob--c"></span>
        <div class="lp-rings"><i class="lp-ring"></i><i class="lp-ring"></i><i class="lp-ring"></i></div>
        <canvas class="lp-canvas"></canvas>
    </div>
    @include('filament.auth.login.partials.footer', ['o' => $o])
</div>

{{--
    Render hook: PanelsRenderHook::STYLES_AFTER   (inside <head>)
    Expects: $theme (string), $options (array, may be partial)
    Output for "classic" is intentionally EMPTY so the stock Filament page is untouched.
--}}
@php
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Facades\Vite;

    $theme = in_array($theme ?? 'classic', config('login-appearance.themes'), true) ? $theme : 'classic';
@endphp

@if ($theme !== 'classic')
    @php
        $o = array_replace(config('login-appearance.defaults'), array_filter($options ?? [], fn ($v) => $v !== null));
        $hex = fn ($v, $fallback) => is_string($v) && preg_match('/^#[0-9a-f]{6}$/i', $v) ? $v : $fallback;
        $pick = fn ($v, array $allowed, $fallback) => in_array($v, $allowed, true) ? $v : $fallback;
        $pct = fn ($v, $fallback) => max(0, min(100, is_numeric($v) ? (int) $v : $fallback));

        $attrs = ['caps' => $o['caps_hint'] ? 'on' : 'off', 'caps-text' => __('login_appearance.caps_lock')];
        $vars = [];
        $strings = [];

        if ($theme === 'retro') {
            $attrs['paper'] = $pick($o['paper_tone'], ['manila', 'sepia', 'gray'], 'manila');
            $attrs['stamp'] = $o['show_stamp'] ? 'on' : 'off';
            $vars['grain'] = $pct($o['grain_intensity'], 35) / 100;
            $strings['stamp-text'] = mb_strtoupper(mb_substr((string) $o['stamp_text'], 0, 12));
        }

        if ($theme === 'animated') {
            $attrs['style'] = $pick($o['animation_style'], ['aurora', 'signal', 'particles'], 'aurora');
            $attrs['speed'] = $pick($o['animation_speed'], ['slow', 'normal', 'fast'], 'normal');
            $attrs['motion'] = $o['animation_enabled'] ? 'on' : 'off';
            $vars['a'] = $hex($o['color_a'], '#14b8a6');
            $vars['b'] = $hex($o['color_b'], '#7c6cf6');
        }

        if ($theme === 'modern') {
            $attrs['layout'] = $pick($o['layout'], ['split', 'centered'], 'split');
            $attrs['glass'] = $o['glass_effect'] ? 'on' : 'off';
            $vars['accent'] = $hex($o['accent_color'], '#b8924a');
            $vars['overlay'] = $pct($o['overlay_opacity'], 72) / 100;
            if (filled($o['background_image_path'])) {
                $vars['hero-image'] = 'url(' . json_encode(Storage::disk('public')->url($o['background_image_path']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ')';
            }
        }

        $payload = [
            'theme' => $theme,
            'attrs' => $attrs,
            'vars' => (object) $vars,
            'strings' => (object) $strings,
            'dark' => request()->has('lp_dark') ? request()->boolean('lp_dark') : null,
        ];
        $nonce = Vite::cspNonce();
        $entries = ['resources/css/login/base.css', "resources/css/login/{$theme}.css", 'resources/js/login/common.js'];
        if (in_array($theme, ['animated', 'modern'], true)) {
            $entries[] = "resources/js/login/{$theme}.js";
        }
    @endphp

    {{-- Sets theme attributes before first paint (prevents a flash of the classic page). --}}
    <script @if ($nonce) nonce="{{ $nonce }}" @endif>
        (function (p) {
            var r = document.documentElement, k;
            r.setAttribute('data-login-theme', p.theme);
            for (k in p.attrs) r.setAttribute('data-lp-' + k, p.attrs[k]);
            for (k in p.vars) r.style.setProperty('--lp-' + k, p.vars[k]);
            for (k in p.strings) r.style.setProperty('--lp-' + k, '"' + String(p.strings[k]).replace(/["\\\r\n]/g, '') + '"');
            if (p.dark !== null && typeof p.dark !== 'undefined') {
                if (p.dark) {
                    r.classList.add('dark');
                    try { localStorage.setItem('filament:theme:mode', 'dark'); } catch (e) {}
                } else {
                    r.classList.remove('dark');
                    try { localStorage.setItem('filament:theme:mode', 'light'); } catch (e) {}
                }
            }
            if (p.theme === 'retro') {
                try {
                    var d = new Intl.DateTimeFormat(r.lang || 'id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date()).toUpperCase();
                    r.style.setProperty('--lp-stamp-date', '"' + d + '"');
                } catch (e) {}
            }
        })(@js($payload));
    </script>

    @php
        $bunnyQuery = match ($theme) {
            'retro' => 'special-elite:400|courier-prime:400,700',
            'animated' => 'outfit:400,500,600,700',
            'modern' => 'fraunces:400,600|figtree:400,500,600,700',
            default => null,
        };
    @endphp
    @if ($bunnyQuery)
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family={{ $bunnyQuery }}" rel="stylesheet" />
    @endif

    @vite($entries)
@elseif (request()->has('lp_dark'))
    @php
        $nonce = Vite::cspNonce();
    @endphp
    <script @if ($nonce) nonce="{{ $nonce }}" @endif>
        (function () {
            var r = document.documentElement;
            @if (request()->boolean('lp_dark'))
                r.classList.add('dark');
                try { localStorage.setItem('filament:theme:mode', 'dark'); } catch (e) {}
            @else
                r.classList.remove('dark');
                try { localStorage.setItem('filament:theme:mode', 'light'); } catch (e) {}
            @endif
        })();
    </script>
@endif

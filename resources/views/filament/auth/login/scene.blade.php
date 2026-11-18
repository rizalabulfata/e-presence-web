{{--
    Render hook: PanelsRenderHook::BODY_START
    Expects: $theme (string), $options (array), $preview (bool, optional)
--}}
@php
    $theme = in_array($theme ?? 'classic', config('login-appearance.themes'), true) ? $theme : 'classic';
    $o = array_replace(config('login-appearance.defaults'), array_filter($options ?? [], fn ($v) => $v !== null));
@endphp

@if ($theme !== 'classic')
    @include("filament.auth.login.themes.{$theme}", ['o' => $o])

    @if ($preview ?? false)
        <div class="lp-preview-banner" role="note">{{ __('login_appearance.preview_banner') }}</div>
    @endif
@endif

@if (($o['show_footer'] ?? false) && filled($o['footer_text'] ?? null))
    <p class="lp-footer">{{ $o['footer_text'] }}</p>
@endif

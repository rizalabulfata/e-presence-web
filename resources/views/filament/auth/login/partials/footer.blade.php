@if ($o['show_footer'] ?? false)
    @php
        $footerCopy = filled($o['footer_text'] ?? null)
            ? $o['footer_text']
            : ('© ' . date('Y') . ' ' . ($o['title'] ?? config('app.name', 'School E-Presence')) . '. ' . __('login_appearance.index.footer_rights'));
    @endphp
    <p class="lp-footer">{{ $footerCopy }}</p>
@endif

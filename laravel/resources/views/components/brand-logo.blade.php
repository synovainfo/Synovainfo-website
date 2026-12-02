@props(['size' => 40, 'sub' => true])
{{-- Synova Infotech brand lock-up: S circuit mark + wordmark.
     Text uses currentColor, so it follows the parent's day/dark text colour. --}}
<span {{ $attributes->merge(['style' => 'display:inline-flex;align-items:center;gap:'.round($size * 0.28).'px;line-height:1;']) }}>
    <img src="{{ asset('images/global/synova-mark.svg') }}" alt="" width="{{ $size }}" height="{{ $size }}" style="width:{{ $size }}px;height:{{ $size }}px;flex:none;">
    <span style="display:inline-flex;flex-direction:column;justify-content:center;">
        <span class="font-display" style="font-weight:800;font-size:{{ round($size * 0.56) }}px;letter-spacing:0.02em;">SYNOVA</span>
        @if($sub)
            <span style="font-weight:600;font-size:{{ max(8, round($size * 0.2)) }}px;letter-spacing:0.24em;margin-top:{{ round($size * 0.09) }}px;opacity:.75;white-space:nowrap;">INFOTECH PVT LTD</span>
        @endif
    </span>
</span>

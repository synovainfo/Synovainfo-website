<div id="preloader" class="preloader" aria-hidden="true">
    <div class="preloader-panel flex flex-col items-center" style="opacity: 0;">
        {{-- Logo mark — drawn via stroke-dashoffset --}}
        <div class="preloader-mark mb-8">
            <svg width="80" height="80" viewBox="20 20 472 472" fill="none" aria-hidden="true">
                <defs>
                    <linearGradient id="plg" gradientUnits="userSpaceOnUse" x1="420" y1="70" x2="110" y2="450">
                        <stop offset="0" stop-color="#2EE6C3"/><stop offset=".38" stop-color="#1FA2E6"/><stop offset=".72" stop-color="#1F5FD6"/><stop offset="1" stop-color="#1B3A9E"/>
                    </linearGradient>
                </defs>
                {{-- Synova S spine: the preloader animates its stroke --}}
                <path d="M376 108C332 66 178 58 140 130C106 196 168 238 256 258C344 278 406 318 372 384C334 452 180 446 136 404"
                      stroke="url(#plg)" stroke-width="104" />
            </svg>
        </div>

        <p class="font-display font-extrabold text-2xl tracking-tight" style="color: var(--color-ink);">
            SYNOVA <span style="font-weight:600;font-size:.55em;letter-spacing:.24em;opacity:.75;">INFOTECH</span>
        </p>

        <div class="preloader-bar" role="presentation">
            <div class="preloader-bar-fill"></div>
        </div>
        <p class="preloader-count">000</p>
    </div>
</div>

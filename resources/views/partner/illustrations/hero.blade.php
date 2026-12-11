{{-- Karşılama illüstrasyonu: telefonda sipariş kartı, kurye ve yemek (özgün, marka renkleri) --}}
<svg viewBox="0 0 520 440" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Telefonda gelen sipariş ve yola çıkan kurye">
    <defs>
        <linearGradient id="hg-bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#E3F3FC"/><stop offset="1" stop-color="#FFE9E6"/></linearGradient>
        <linearGradient id="hg-phone" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1D3557"/><stop offset="1" stop-color="#0F172A"/></linearGradient>
    </defs>
    <path d="M60 210C40 110 140 30 260 40s230 60 230 170-90 200-230 200S80 320 60 210Z" fill="url(#hg-bg)"/>
    <circle cx="92" cy="96" r="10" fill="#FFC94D"/><circle cx="458" cy="120" r="7" fill="#2EC4B6"/><circle cx="470" cy="330" r="12" fill="#F25C54" opacity=".25"/>
    <path d="M410 70l6 12 13 2-9 9 2 13-12-6-12 6 2-13-9-9 13-2z" fill="#FFC94D"/>
    {{-- telefon --}}
    <g transform="rotate(-6 250 220)">
        <rect x="178" y="60" width="160" height="300" rx="28" fill="url(#hg-phone)"/>
        <rect x="190" y="74" width="136" height="272" rx="20" fill="#fff"/>
        <rect x="236" y="82" width="44" height="7" rx="3.5" fill="#E2E8F0"/>
        <rect x="202" y="100" width="62" height="10" rx="5" fill="#0077B6"/>
        <rect x="202" y="116" width="94" height="7" rx="3.5" fill="#CBD5E1"/>
        {{-- sipariş kartı --}}
        <rect x="200" y="136" width="116" height="92" rx="14" fill="#F1F8FD" stroke="#BFE3F6"/>
        <circle cx="222" cy="158" r="12" fill="#FFE1DE"/><text x="222" y="163" font-size="13" text-anchor="middle">🍕</text>
        <rect x="240" y="150" width="58" height="7" rx="3.5" fill="#1E293B"/>
        <rect x="240" y="162" width="40" height="6" rx="3" fill="#94A3B8"/>
        <rect x="210" y="182" width="96" height="6" rx="3" fill="#CBD5E1"/>
        <rect x="210" y="194" width="70" height="6" rx="3" fill="#CBD5E1"/>
        <rect x="210" y="208" width="44" height="12" rx="6" fill="#2EC4B6"/>
        <rect x="262" y="208" width="44" height="12" rx="6" fill="#0077B6"/>
        <rect x="200" y="240" width="116" height="40" rx="12" fill="#fff" stroke="#E2E8F0"/>
        <rect x="212" y="252" width="50" height="6" rx="3" fill="#94A3B8"/><rect x="212" y="264" width="74" height="6" rx="3" fill="#CBD5E1"/>
        <rect x="200" y="290" width="116" height="40" rx="12" fill="#fff" stroke="#E2E8F0"/>
        <rect x="212" y="302" width="60" height="6" rx="3" fill="#94A3B8"/><rect x="212" y="314" width="40" height="6" rx="3" fill="#CBD5E1"/>
    </g>
    {{-- bildirim baloncuğu --}}
    <g>
        <rect x="300" y="92" width="150" height="56" rx="16" fill="#fff" filter="drop-shadow(0 10px 18px rgba(15,23,42,.15))"/>
        <circle cx="326" cy="120" r="14" fill="#0077B6"/>
        <path d="M320 121l4 4 9-9" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
        <rect x="348" y="110" width="84" height="8" rx="4" fill="#1E293B"/><rect x="348" y="124" width="60" height="7" rx="3.5" fill="#94A3B8"/>
    </g>
    {{-- komisyon rozeti --}}
    <g>
        <circle cx="128" cy="190" r="44" fill="#F25C54"/>
        <text x="128" y="190" fill="#fff" font-size="24" font-weight="800" text-anchor="middle" font-family="system-ui, sans-serif">%0</text>
        <text x="128" y="210" fill="#fff" font-size="10" font-weight="700" text-anchor="middle" font-family="system-ui, sans-serif">KOMİSYON</text>
    </g>
    {{-- kurye --}}
    <g transform="translate(300 250)">
        <ellipse cx="90" cy="150" rx="100" ry="10" fill="#0F172A" opacity=".08"/>
        <path d="M10 92h18" stroke="#94A3B8" stroke-width="4" stroke-linecap="round"/><path d="M0 108h24" stroke="#94A3B8" stroke-width="4" stroke-linecap="round"/>
        <circle cx="48" cy="128" r="20" fill="#1E293B"/><circle cx="48" cy="128" r="8" fill="#E2E8F0"/>
        <circle cx="150" cy="128" r="20" fill="#1E293B"/><circle cx="150" cy="128" r="8" fill="#E2E8F0"/>
        <path d="M40 120c0-22 14-34 40-34h44l18 34z" fill="#0077B6"/>
        <path d="M124 86l14-24" stroke="#1E293B" stroke-width="6" stroke-linecap="round"/>
        <rect x="26" y="50" width="52" height="40" rx="8" fill="#F25C54"/>
        <path d="M38 64h28M38 74h18" stroke="#fff" stroke-width="4" stroke-linecap="round"/>
        <path d="M92 86c-4-20 0-40 18-46l10 30z" fill="#2EC4B6"/>
        <circle cx="114" cy="26" r="16" fill="#F6C9A8"/>
        <path d="M96 24a18 18 0 0 1 36-4l2 8H96z" fill="#0077B6"/>
        <path d="M112 54l26 10" stroke="#F6C9A8" stroke-width="7" stroke-linecap="round"/>
    </g>
</svg>

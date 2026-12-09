{{--
    ═══════════════════════════════════════════════
    Theme Toggle Button — Reusable Blade Component
    ═══════════════════════════════════════════════

    Usage:
        @include('components.theme-toggle')

    Requirements:
        - theme.css  → public/css/theme.css
        - theme.js   → public/js/theme.js
        - Bootstrap Icons CDN (bi-*)
--}}
<button
    data-theme-toggle
    title="Toggle Dark Mode"
    style="
        background: none;
        border: none;
        cursor: pointer;
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        font-size: 18px;
        transition: background 0.2s, color 0.2s, transform 0.2s;
    "
    onmouseover="this.style.background='rgba(249,115,22,0.08)'; this.style.color='#f97316'; this.style.transform='scale(1.08)';"
    onmouseout="this.style.background='none'; this.style.color='#64748b'; this.style.transform='scale(1)';"
>
    <i class="bi bi-moon-stars-fill" data-theme-icon></i>
</button>

/* ═══════════════════════════════════════════════
   THEME MODULE — Dark / Light Toggle
   Zero dependencies. Works standalone.
   Usage: <script src="/js/theme.js"></script>
   ═══════════════════════════════════════════════ */

(function () {
    var STORAGE_KEY = 'darkMode';
    var DARK_CLASS  = 'dark-mode';

    // Apply saved theme immediately (before DOM ready — prevents flash)
    if (localStorage.getItem(STORAGE_KEY) === '1') {
        document.documentElement.classList.add(DARK_CLASS);
    }

    function applyTheme(isDark) {
        document.body.classList.toggle(DARK_CLASS, isDark);
        document.documentElement.classList.toggle(DARK_CLASS, isDark);
        localStorage.setItem(STORAGE_KEY, isDark ? '1' : '0');

        // Update all toggle buttons on the page
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            var icon = btn.querySelector('[data-theme-icon]');
            if (icon) {
                icon.className = isDark ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
            }
            btn.setAttribute('title', isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode');
        });
    }

    function initTheme() {
        var isDark = localStorage.getItem(STORAGE_KEY) === '1';
        applyTheme(isDark);

        // Attach click listeners to all toggle buttons
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var nowDark = !document.body.classList.contains(DARK_CLASS);
                applyTheme(nowDark);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTheme);
    } else {
        initTheme();
    }
})();

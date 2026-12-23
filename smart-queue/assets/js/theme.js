/**
 * Bascule du mode sombre / clair.
 * - Applique le choix enregistré (ou le mode clair par défaut).
 * - Met à jour le bouton (icône, libellé, aria-pressed).
 * - Persiste le choix dans localStorage.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'sq-theme';

    function getStoredTheme() {
        try {
            var value = localStorage.getItem(STORAGE_KEY);
            return value === 'dark' || value === 'light' ? value : null;
        } catch (error) {
            return null;
        }
    }

    function storeTheme(theme) {
        try {
            localStorage.setItem(STORAGE_KEY, theme);
        } catch (error) {
            // localStorage indisponible : le thème reste actif pour la page courante.
        }
    }

    function currentTheme() {
        return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    }

    function applyTheme(theme) {
        if (theme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.documentElement.removeAttribute('data-theme');
        }
        syncButtons(theme);
    }

    function syncButtons(theme) {
        var isDark = theme === 'dark';
        var buttons = document.querySelectorAll('[data-theme-toggle]');

        Array.prototype.forEach.call(buttons, function (button) {
            var label = isDark ? button.getAttribute('data-label-light') : button.getAttribute('data-label-dark');
            if (label) {
                button.setAttribute('aria-label', label);
                button.setAttribute('title', label);
            }
            button.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        });
    }

    function toggleTheme() {
        var next = currentTheme() === 'dark' ? 'light' : 'dark';
        applyTheme(next);
        storeTheme(next);
    }

    function init() {
        var stored = getStoredTheme();
        if (stored) {
            applyTheme(stored);
        } else {
            syncButtons(currentTheme());
        }

        var buttons = document.querySelectorAll('[data-theme-toggle]');
        Array.prototype.forEach.call(buttons, function (button) {
            button.addEventListener('click', toggleTheme);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

// Theme toggle. The site now loads LIGHT by default (matching the design
// reference); the toggle switches to the optional dark theme. The colour
// values live in theme.css under [data-theme="dark"] - this file only
// remembers the choice and flips the attribute. Also inlined (very small,
// head-of-page) so the right theme applies before the page paints.
(function () {
  function applyStoredTheme() {
    try {
      var saved = localStorage.getItem('mb-theme');
      if (saved === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
      }
    } catch (e) {
      /* localStorage can throw in private mode - just keep the default light theme */
    }
  }

  window.mbToggleTheme = function () {
    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    if (isDark) {
      document.documentElement.removeAttribute('data-theme');
      try { localStorage.setItem('mb-theme', 'light'); } catch (e) {}
    } else {
      document.documentElement.setAttribute('data-theme', 'dark');
      try { localStorage.setItem('mb-theme', 'dark'); } catch (e) {}
    }
  };

  applyStoredTheme();

  // Small dropdown used by the language button in the top-right corner
  // (works the same in the front office and the back office).
  window.mbToggleLangMenu = function (event) {
    if (event) { event.stopPropagation(); }
    var menu = document.getElementById('langMenu');
    if (!menu) { return; }
    menu.classList.toggle('open');
  };

  document.addEventListener('click', function (event) {
    var menu = document.getElementById('langMenu');
    var btn = document.getElementById('langBtn');
    if (!menu || !menu.classList.contains('open')) { return; }
    if (event.target === btn || (btn && btn.contains(event.target))) { return; }
    if (!menu.contains(event.target)) { menu.classList.remove('open'); }
  });
})();

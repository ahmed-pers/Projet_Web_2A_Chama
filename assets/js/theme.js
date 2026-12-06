// Dark / light theme toggle. The actual color values live in theme.css
// under [data-theme="light"] - this file only remembers the choice and
// flips the attribute. Also inlined (very small, head-of-page) so the
// right theme applies before the page paints (no flash of the wrong theme).
(function () {
  function applyStoredTheme() {
    try {
      var saved = localStorage.getItem('mb-theme');
      if (saved === 'light') {
        document.documentElement.setAttribute('data-theme', 'light');
      }
    } catch (e) {
      /* localStorage can throw in private mode - just keep the default (dark) theme */
    }
  }

  window.mbToggleTheme = function () {
    var isLight = document.documentElement.getAttribute('data-theme') === 'light';
    if (isLight) {
      document.documentElement.removeAttribute('data-theme');
      try { localStorage.setItem('mb-theme', 'dark'); } catch (e) {}
    } else {
      document.documentElement.setAttribute('data-theme', 'light');
      try { localStorage.setItem('mb-theme', 'light'); } catch (e) {}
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

(function () {
  function applyStoredTheme() {
    try {
      if (localStorage.getItem('mb-theme') === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
      }
    } catch (e) {}
  }

  window.mbToggleTheme = function () {
    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    if (isDark) {
      document.documentElement.removeAttribute('data-theme');
    } else {
      document.documentElement.setAttribute('data-theme', 'dark');
    }
    try { localStorage.setItem('mb-theme', isDark ? 'light' : 'dark'); } catch (e) {}
  };

  window.mbToggleLangMenu = function (event) {
    if (event) { event.stopPropagation(); }
    var menu = document.getElementById('langMenu');
    if (menu) { menu.classList.toggle('open'); }
  };

  window.mbShowContact = function (method) {
    var email = document.getElementById('method-email');
    var phone = document.getElementById('method-phone');
    if (email) { email.hidden = method !== 'email'; }
    if (phone) { phone.hidden = method !== 'phone'; }
  };

  document.addEventListener('click', function (event) {
    var menu = document.getElementById('langMenu');
    var btn = document.getElementById('langBtn');
    if (!menu || !menu.classList.contains('open')) { return; }
    if (btn && btn.contains(event.target)) { return; }
    if (!menu.contains(event.target)) { menu.classList.remove('open'); }
  });

  applyStoredTheme();
})();

// Theme toggle (dark/light) + small UI behaviors.
(function () {
  var root = document.documentElement;
  var toggle = document.getElementById('themeToggle');
  var menuToggle = document.getElementById('menuToggle');
  var navWrap = document.getElementById('navWrap');

  function applyTheme(theme) {
    root.dataset.theme = theme;
    localStorage.setItem('theme', theme);
    document.cookie = 'theme=' + encodeURIComponent(theme) + '; path=/; max-age=' + (60 * 60 * 24 * 30);
    if (toggle) {
      toggle.textContent = theme === 'dark' ? toggle.dataset.light : toggle.dataset.dark;
    }
  }

  var saved = localStorage.getItem('theme');
  if (saved === 'dark' || saved === 'light') {
    applyTheme(saved);
  } else if (toggle) {
    toggle.textContent = root.dataset.theme === 'dark' ? toggle.dataset.light : toggle.dataset.dark;
  }

  if (toggle) {
    toggle.addEventListener('click', function () {
      applyTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
    });
  }

  if (menuToggle && navWrap) {
    menuToggle.addEventListener('click', function () {
      navWrap.classList.toggle('open');
      menuToggle.setAttribute('aria-expanded', navWrap.classList.contains('open') ? 'true' : 'false');
    });
  }

  var adminMenuToggle = document.getElementById('adminMenuToggle');
  var adminSidebar = document.getElementById('adminSidebar');
  if (adminMenuToggle && adminSidebar) {
    adminMenuToggle.addEventListener('click', function () {
      adminSidebar.classList.toggle('open');
    });
  }

  document.addEventListener('click', function (event) {
    var link = event.target.closest('[data-confirm]');
    if (link && !window.confirm(link.dataset.confirm)) {
      event.preventDefault();
    }
  });

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.matches('[data-validate]')) return;
    var fields = form.querySelectorAll('[required]');
    for (var i = 0; i < fields.length; i++) {
      if (!fields[i].value.trim()) {
        event.preventDefault();
        fields[i].focus();
        return;
      }
    }
  });
})();
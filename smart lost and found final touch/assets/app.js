/* Smart Lost & Found (mybledi) — client-side polish.
   Theme, responsive menus, accessible validation, confirmation dialogs. */
(function () {
  'use strict';

  var root = document.documentElement;
  var themeToggle = document.getElementById('themeToggle');
  var menuToggle = document.getElementById('menuToggle');
  var navWrap = document.getElementById('navWrap');
  var adminMenuToggle = document.getElementById('adminMenuToggle');
  var adminSidebar = document.getElementById('adminSidebar');

  function readCookie(name) {
    var parts = document.cookie ? document.cookie.split(';') : [];
    for (var i = 0; i < parts.length; i++) {
      var part = parts[i].trim();
      if (part.indexOf(name + '=') === 0) {
        return decodeURIComponent(part.slice(name.length + 1));
      }
    }
    return '';
  }

  function writeThemeCookie(theme) {
    var secure = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = 'theme=' + encodeURIComponent(theme) +
      '; path=/; max-age=' + (60 * 60 * 24 * 30) + '; SameSite=Lax' + secure;
  }

  function updateToggle(theme) {
    if (!themeToggle) return;
    var isDark = theme === 'dark';
    themeToggle.textContent = isDark ? themeToggle.dataset.light : themeToggle.dataset.dark;
    themeToggle.setAttribute('aria-pressed', isDark ? 'true' : 'false');
  }

  function applyTheme(theme, persist) {
    if (theme !== 'dark' && theme !== 'light') return;
    root.dataset.theme = theme;
    updateToggle(theme);
    if (persist !== false) {
      try { localStorage.setItem('theme', theme); } catch (e) { /* storage disabled */ }
      writeThemeCookie(theme);
    }
  }

  var savedTheme = '';
  try { savedTheme = localStorage.getItem('theme') || ''; } catch (e) { /* storage disabled */ }
  if (savedTheme !== 'dark' && savedTheme !== 'light') savedTheme = readCookie('theme');
  applyTheme(savedTheme || root.dataset.theme || 'light', false);

  if (themeToggle) {
    themeToggle.addEventListener('click', function () {
      applyTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
    });
  }

  function bindMenu(toggle, panel) {
    if (!toggle || !panel) return;
    toggle.setAttribute('aria-expanded', 'false');
    toggle.addEventListener('click', function (event) {
      event.stopPropagation();
      var open = !panel.classList.contains('open');
      panel.classList.toggle('open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (panel === adminSidebar && adminBackdrop) {
        adminBackdrop.style.display = open ? 'block' : 'none';
      }
    });
    document.addEventListener('click', function (event) {
      if (!panel.classList.contains('open')) return;
      if (panel.contains(event.target) || toggle.contains(event.target)) return;
      panel.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
      if (panel === adminSidebar && adminBackdrop) adminBackdrop.style.display = 'none';
    });
  }

  bindMenu(menuToggle, navWrap);

  var adminBackdrop = null;
  if (adminMenuToggle && adminSidebar) {
    adminBackdrop = document.createElement('div');
    adminBackdrop.className = 'admin-backdrop';
    adminBackdrop.style.display = 'none';
    (adminSidebar.parentNode || document.body).appendChild(adminBackdrop);
    adminBackdrop.addEventListener('click', function () {
      adminSidebar.classList.remove('open');
      adminMenuToggle.setAttribute('aria-expanded', 'false');
      adminBackdrop.style.display = 'none';
    });
    bindMenu(adminMenuToggle, adminSidebar);
  }

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    if (navWrap && navWrap.classList.contains('open')) {
      navWrap.classList.remove('open');
      if (menuToggle) menuToggle.setAttribute('aria-expanded', 'false');
    }
    if (adminSidebar && adminSidebar.classList.contains('open')) {
      adminSidebar.classList.remove('open');
      if (adminMenuToggle) adminMenuToggle.setAttribute('aria-expanded', 'false');
      if (adminBackdrop) adminBackdrop.style.display = 'none';
    }
  });

  document.addEventListener('click', function (event) {
    var target = event.target.closest ? event.target.closest('[data-confirm]') : null;
    if (target && !window.confirm(target.getAttribute('data-confirm'))) {
      event.preventDefault();
    }
  });

  function setInvalid(field, invalid, message) {
    if (invalid) {
      field.setAttribute('aria-invalid', 'true');
      var existing = field.parentNode && field.parentNode.querySelector('.field-error[data-for="' + field.name + '"]');
      if (message) {
        if (!existing) {
          existing = document.createElement('span');
          existing.className = 'field-error';
          existing.setAttribute('data-for', field.name);
          if (field.parentNode) field.parentNode.appendChild(existing);
        }
        existing.textContent = message;
      }
    } else {
      field.removeAttribute('aria-invalid');
      var error = field.parentNode && field.parentNode.querySelector('.field-error[data-for="' + field.name + '"]');
      if (error && error.parentNode) error.parentNode.removeChild(error);
    }
  }

  function labelFor(field) {
    var label = field.closest ? field.closest('label') : null;
    var text = label ? label.textContent.replace(field.value || '', '').trim() : field.name;
    return text || field.name;
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.matches || !form.matches('[data-validate]')) return;

    var invalidField = null;
    var requiredTemplate = form.getAttribute('data-error-required') || '';
    var fields = form.querySelectorAll('[required]');
    for (var i = 0; i < fields.length; i++) {
      var empty = String(fields[i].value || '').trim() === '';
      var msg = empty && requiredTemplate ? requiredTemplate.replace('%s', labelFor(fields[i])) : '';
      setInvalid(fields[i], empty, msg);
      if (empty && !invalidField) invalidField = fields[i];
    }

    var password = form.querySelector('[name="password"]');
    var confirm = form.querySelector('[name="confirm_password"]');
    if (password && confirm && password.value !== confirm.value) {
      var mismatch = form.getAttribute('data-mismatch') || '';
      setInvalid(password, true, mismatch);
      setInvalid(confirm, true, mismatch);
      if (!invalidField) invalidField = confirm;
    }

    if (invalidField) {
      event.preventDefault();
      invalidField.focus();
      return;
    }

    // Show a brief loading state on POST submits without disabling the button
    // (disabled buttons are omitted from the submitted form data).
    if (String(form.method || 'get').toLowerCase() === 'post') {
      var submitter = event.submitter ||
        (document.activeElement && form.contains(document.activeElement) &&
         (document.activeElement.tagName === 'BUTTON' || document.activeElement.tagName === 'INPUT') &&
         document.activeElement.type === 'submit' ? document.activeElement : null);
      if (submitter && submitter.classList) submitter.classList.add('is-submitting');
    }
  });

  document.addEventListener('invalid', function (event) {
    if (event.target && event.target.setAttribute) setInvalid(event.target, true, event.target.validationMessage || '');
  }, true);

  document.addEventListener('input', function (event) {
    if (event.target && event.target.removeAttribute) setInvalid(event.target, false);
  }, true);

  document.addEventListener('change', function (event) {
    if (event.target && event.target.tagName === 'SELECT') setInvalid(event.target, false);
  }, true);

  var chatLog = document.getElementById('chatLog');
  if (chatLog) chatLog.scrollTop = chatLog.scrollHeight;

  var lightbox = document.getElementById('lightbox');
  var lightboxImage = lightbox && lightbox.querySelector('.lightbox-image');
  var lightboxClose = lightbox && lightbox.querySelector('.lightbox-close');
  var lastTrigger = null;

  function closeLightbox() {
    if (!lightbox || lightbox.hidden) return;
    lightbox.hidden = true;
    lightboxImage.removeAttribute('src');
    lightboxImage.alt = '';
    if (lastTrigger && lastTrigger.focus) lastTrigger.focus();
    lastTrigger = null;
  }

  if (lightbox && lightboxImage && lightboxClose) {
    document.addEventListener('click', function (event) {
      var trigger = event.target.closest ? event.target.closest('[data-lightbox-src]') : null;
      if (!trigger) return;
      event.preventDefault();
      lastTrigger = trigger;
      lightboxImage.src = trigger.getAttribute('data-lightbox-src');
      lightboxImage.alt = (trigger.querySelector('img') || {}).alt || '';
      lightbox.hidden = false;
      lightboxClose.focus();
    });

    lightboxClose.addEventListener('click', closeLightbox);
    lightbox.addEventListener('click', function (event) {
      if (event.target === lightbox) closeLightbox();
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') closeLightbox();
    });
  }
})();

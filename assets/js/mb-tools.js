/**
 * Shared MyBledi topbar tools: dark mode + language switcher.
 * Works on every module page; persists choices in localStorage under mb-theme / mb-lang.
 */
(function () {
  'use strict';

  var THEME_KEY = 'mb-theme';
  var LANG_KEY = 'mb-lang';

  var DICT = {
    en: {
      'nav.home': 'Home',
      'nav.services': 'All services',
      'nav.other': 'Other services',
      'nav.login': 'Log in',
      'nav.logout': 'Log out',
      'nav.signin': 'Sign in',
      'nav.register': 'Create account',
      'nav.myreports': 'My reports',
      'nav.reports': 'All reports',
      'nav.report': 'Report a problem',
      'nav.info': 'How to use',
      'nav.dashboard': 'Dashboard',
      'nav.items': 'Items',
      'nav.messages': 'Messages',
      'nav.shops': 'Shops',
      'nav.vehicles': 'Vehicles',
      'nav.book': 'Book a slot',
      'nav.participations': 'My participations'
    },
    fr: {
      'nav.home': 'Accueil',
      'nav.services': 'Tous les services',
      'nav.other': 'Autres services',
      'nav.login': 'Connexion',
      'nav.logout': 'Déconnexion',
      'nav.signin': 'Se connecter',
      'nav.register': 'Créer un compte',
      'nav.myreports': 'Mes signalements',
      'nav.reports': 'Tous les signalements',
      'nav.report': 'Signaler un problème',
      'nav.info': 'Comment utiliser',
      'nav.dashboard': 'Tableau de bord',
      'nav.items': 'Objets',
      'nav.messages': 'Messages',
      'nav.shops': 'Magasins',
      'nav.vehicles': 'Véhicules',
      'nav.book': 'Réserver un créneau',
      'nav.participations': 'Mes participations'
    },
    ar: {
      'nav.home': 'الرئيسية',
      'nav.services': 'كل الخدمات',
      'nav.other': 'خدمات أخرى',
      'nav.login': 'تسجيل الدخول',
      'nav.logout': 'تسجيل الخروج',
      'nav.signin': 'دخول',
      'nav.register': 'إنشاء حساب',
      'nav.myreports': 'بلاغاتي',
      'nav.reports': 'كل البلاغات',
      'nav.report': 'الإبلاغ عن مشكلة',
      'nav.info': 'طريقة الاستخدام',
      'nav.dashboard': 'لوحة التحكم',
      'nav.items': 'الأغراض',
      'nav.messages': 'الرسائل',
      'nav.shops': 'المتاجر',
      'nav.vehicles': 'المركبات',
      'nav.book': 'حجز موعد',
      'nav.participations': 'مشاركاتي'
    }
  };

  function getStorage(key) {
    try { return localStorage.getItem(key); } catch (e) { return null; }
  }

  function setStorage(key, value) {
    try { localStorage.setItem(key, value); } catch (e) { /* ignore */ }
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
    var isDark = theme === 'dark';
    Array.prototype.forEach.call(document.querySelectorAll('[data-theme-toggle]'), function (btn) {
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      var label = isDark ? btn.getAttribute('data-label-light') : btn.getAttribute('data-label-dark');
      if (label) {
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);
      }
    });
  }

  function toggleTheme() {
    var next = currentTheme() === 'dark' ? 'light' : 'dark';
    applyTheme(next);
    setStorage(THEME_KEY, next);
  }

  function applyLang(lang) {
    if (!DICT[lang]) lang = 'en';
    document.documentElement.setAttribute('lang', lang);
    document.documentElement.setAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
    Array.prototype.forEach.call(document.querySelectorAll('[data-lang-link]'), function (link) {
      link.classList.toggle('active', link.getAttribute('data-lang-link') === lang);
    });
    Array.prototype.forEach.call(document.querySelectorAll('[data-i18n]'), function (el) {
      var key = el.getAttribute('data-i18n');
      if (DICT[lang][key]) el.textContent = DICT[lang][key];
    });
    document.dispatchEvent(new CustomEvent('mb:langchange', { detail: { lang: lang } }));
  }

  // Apply the stored theme as early as possible to avoid a bright flash.
  var earlyTheme = getStorage(THEME_KEY) || getStorage('sq-theme');
  if (earlyTheme === 'dark') document.documentElement.setAttribute('data-theme', 'dark');

  function init() {
    if (earlyTheme === 'dark' || earlyTheme === 'light') applyTheme(earlyTheme);

    var storedLang = getStorage(LANG_KEY) || 'en';
    applyLang(storedLang);

    Array.prototype.forEach.call(document.querySelectorAll('[data-theme-toggle]'), function (btn) {
      btn.addEventListener('click', toggleTheme);
    });

    Array.prototype.forEach.call(document.querySelectorAll('[data-lang-link]'), function (link) {
      link.addEventListener('click', function (event) {
        event.preventDefault();
        var lang = link.getAttribute('data-lang-link');
        setStorage(LANG_KEY, lang);
        applyLang(lang);
      });
    });

    // Keep sibling tabs and the map iframe in sync with the shared controls.
    window.addEventListener('storage', function (event) {
      if (event.key === THEME_KEY && (event.newValue === 'dark' || event.newValue === 'light')) {
        applyTheme(event.newValue);
      } else if (event.key === LANG_KEY && event.newValue) {
        applyLang(event.newValue);
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

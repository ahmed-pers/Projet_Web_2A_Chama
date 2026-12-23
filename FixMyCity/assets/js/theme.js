/* Day / night mode. Loaded in <head> (no defer) so the theme is applied before the first paint.
   No inline script: the Content-Security-Policy only allows scripts from 'self'. */
(function () {
  var KEY = "fixmycity-theme";
  var root = document.documentElement;

  function stored() {
    try { return localStorage.getItem(KEY); } catch (e) { return null; }
  }

  function save(theme) {
    try { localStorage.setItem(KEY, theme); } catch (e) { /* private mode: theme just won't persist */ }
  }

  function systemPrefersDark() {
    return !!(window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches);
  }

  function apply(theme) {
    root.setAttribute("data-theme", theme);
    var button = document.getElementById("theme-toggle");
    if (button) {
      var dark = theme === "dark";
      button.setAttribute("aria-pressed", String(dark));
      button.setAttribute("aria-label", dark ? "Switch to day mode" : "Switch to night mode");
      button.title = dark ? "Day mode" : "Night mode";
    }
  }

  function current() {
    return root.getAttribute("data-theme") === "dark" ? "dark" : "light";
  }

  apply(stored() || (systemPrefersDark() ? "dark" : "light"));

  document.addEventListener("DOMContentLoaded", function () {
    apply(current()); // the button now exists: sync its label
    var button = document.getElementById("theme-toggle");
    if (!button) return;
    button.addEventListener("click", function () {
      var next = current() === "dark" ? "light" : "dark";
      apply(next);
      save(next);
    });
  });

  // Same-origin iframe (the map) and other tabs follow the change automatically
  window.addEventListener("storage", function (event) {
    if (event.key === KEY && (event.newValue === "dark" || event.newValue === "light")) {
      apply(event.newValue);
    }
  });
})();

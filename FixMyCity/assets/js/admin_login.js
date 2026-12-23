/* Back office login: client-side checks (convenience only: the server validates again).
   No inline script: the Content-Security-Policy only allows scripts from 'self'. */
const form = document.getElementById("admin-login-form");

if (form) {
  const email = document.getElementById("email");
  const password = document.getElementById("password");
  const errors = {
    email: document.getElementById("email-error"),
    password: document.getElementById("password-error"),
  };
  const formError = document.getElementById("form-error");

  const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const PASSWORD_RE = /^\d{6,12}$/;

  function show(key, message) {
    errors[key].textContent = message;
    errors[key].hidden = false;
  }

  function clear(key) {
    errors[key].textContent = "";
    errors[key].hidden = true;
  }

  function checkEmail() {
    if (!EMAIL_RE.test(email.value.trim()) || email.value.length > 150) {
      show("email", "Enter a valid email address.");
      return false;
    }
    clear("email");
    return true;
  }

  function checkPassword() {
    if (!PASSWORD_RE.test(password.value)) {
      show("password", "The password is numeric: 6 to 12 digits.");
      return false;
    }
    clear("password");
    return true;
  }

  // the password only accepts digits
  password.addEventListener("input", () => {
    password.value = password.value.replace(/\D/g, "").slice(0, 12);
    if (!errors.password.hidden) checkPassword();
  });
  email.addEventListener("blur", () => { if (email.value !== "") checkEmail(); });

  form.addEventListener("submit", (event) => {
    formError.hidden = true;
    const okEmail = checkEmail();
    const okPassword = checkPassword();
    if (!okEmail || !okPassword) {
      event.preventDefault();
      (okEmail ? password : email).focus();
    }
  });
}

<?php
// View: display only. Expects: $errors, $old, $csrfToken
$errors = $errors ?? [];
$old    = $old ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FixMyCity – Back office login</title>
  <link rel="stylesheet" href="assets/css/admin.css">
  <script src="assets/js/admin_login.js" defer></script>
</head>
<body class="login-page">

  <main class="login-card">
    <a class="brand" href="index.php?action=report_form" aria-label="FixMyCity">
      <img src="assets/imgs/logo.png" alt="" width="44" height="44">
      <span><span class="brand-b">Fix</span><span class="brand-l">MyCity</span></span>
    </a>

    <p class="eyebrow">Back office</p>
    <h1>Admin <span class="accent">login</span></h1>
    <p class="hint">Sign in with your admin email and your numeric password.</p>

    <form id="admin-login-form" action="index.php?action=admin_login" method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

      <p class="notice notice-error" id="form-error" role="alert"<?= isset($errors['form']) ? '' : ' hidden' ?>><?= e($errors['form'] ?? '') ?></p>

      <label for="email">Email</label>
      <input type="email" id="email" name="email" maxlength="150" autocomplete="username"
             placeholder="admin@example.com" value="<?= e($old['email'] ?? '') ?>" required>
      <p class="error" id="email-error"<?= isset($errors['email']) ? '' : ' hidden' ?>><?= e($errors['email'] ?? '') ?></p>

      <label for="password">Password (digits only)</label>
      <input type="password" id="password" name="password" inputmode="numeric" maxlength="12"
             autocomplete="current-password" placeholder="••••••" required>
      <p class="error" id="password-error"<?= isset($errors['password']) ? '' : ' hidden' ?>><?= e($errors['password'] ?? '') ?></p>

      <button type="submit" class="btn-gold">Sign in</button>
    </form>

    <p class="back"><a href="index.php?action=report_form">&larr; Back to front office</a></p>
  </main>

</body>
</html>

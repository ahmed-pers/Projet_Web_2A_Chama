<?php
$messages = [
    'registered' => 'Account created. You can now sign in.',
    'invalid' => 'Please check your details and try again.',
    'credentials' => 'Email or password was not recognized.',
    'exists' => 'That username or email is already registered.',
    'sent' => 'If that email is registered, a reset link has been sent.',
    'reset' => 'Your password was updated. Sign in with your new password.',
    'expired' => 'That reset link is invalid or has expired.',
];
$next = AuthController::safeReturn((string) ($_GET['next'] ?? $_POST['next'] ?? ''));
$tabQuery = $next !== '' ? '&amp;next=' . rawurlencode($next) : '';
$hiddenNext = $next !== '' ? '<input type="hidden" name="next" value="' . e($next) . '">' : '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>MyBledi - Sign in</title>
  <link rel="stylesheet" href="../smart-queue/assets/css/style.css?v=15">
  <style>
    body.auth-body { min-height: 100vh; display: flex; flex-direction: column; }
    body.auth-body .auth-main {
      flex: 1; display: flex; align-items: center; justify-content: center;
      padding: clamp(28px, 5vw, 56px) 20px;
    }
    .auth-card {
      width: 100%; max-width: 440px; padding: clamp(26px, 4vw, 40px);
      background: var(--surface); border: 1px solid var(--line);
      border-top: 3px solid var(--gold); border-radius: 16px;
      box-shadow: 0 20px 48px -28px rgba(16, 57, 79, .35);
    }
    .auth-eyebrow { color: var(--gold-ink); font-size: .7rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; }
    .auth-card h1 { margin: 8px 0 6px; font-size: 1.8rem; }
    .auth-sub { color: var(--muted); font-size: .9rem; margin: 0 0 22px; }
    .auth-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; padding: 4px; margin-bottom: 24px; border: 1px solid var(--line); border-radius: 12px; background: var(--paper); }
    .auth-tabs a { padding: 9px 10px; border-radius: 9px; text-align: center; color: var(--muted); font-size: .86rem; font-weight: 700; }
    .auth-tabs a:hover { color: var(--ink); }
    .auth-tabs a.active { background: var(--surface); color: var(--ink); box-shadow: 0 2px 8px rgba(16, 57, 79, .09); }
    .auth-card form { display: grid; gap: 15px; }
    .auth-card label { display: grid; gap: 7px; color: var(--ink-soft); font-size: .83rem; font-weight: 700; }
    .auth-input {
      width: 100%; padding: 12px 14px; border: 1px solid var(--line-strong); border-radius: 11px;
      background: var(--subtle); color: var(--ink); font: inherit; font-size: .94rem; font-weight: 500;
      transition: border-color .16s ease, box-shadow .16s ease, background .16s ease;
    }
    .auth-input::placeholder { color: var(--muted); font-weight: 400; }
    .auth-input:focus { outline: none; background: var(--surface); border-color: var(--accent); box-shadow: 0 0 0 4px var(--accent-soft); }
    .auth-submit {
      width: 100%; margin-top: 6px; padding: 13px 18px; border: 1px solid var(--deep); border-radius: 11px;
      background: var(--deep); color: #fff; font: inherit; font-size: .95rem; font-weight: 800;
      cursor: pointer; transition: background .16s ease, border-color .16s ease, transform .16s ease;
    }
    .auth-submit:hover { background: var(--accent-dark); border-color: var(--accent-dark); color: #fff; transform: translateY(-1px); }
    .auth-submit:active { transform: translateY(0); }
    .auth-meta { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-top: 18px; font-size: .85rem; }
    .auth-meta a { color: var(--accent-dark); font-weight: 700; }
    .auth-meta a:hover { text-decoration: underline; }
    .auth-notice { margin: 0 0 18px; padding: 12px 14px; border: 1px solid var(--gold-line); border-left: 3px solid var(--gold); border-radius: 10px; background: var(--gold-soft); color: var(--gold-ink); font-size: .86rem; font-weight: 600; }
    html[data-theme="dark"] .auth-submit { background: var(--deep); border-color: var(--accent-dark); color: #fff; }
    html[data-theme="dark"] .auth-submit:hover { background: #15628d; border-color: #15628d; color: #fff; }
  </style>
</head>
<body class="auth-body">
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../services.php">
        <img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi">
        MyBledi
      </a>
      <nav class="main-nav">
        <details class="services-menu">
          <summary>Other services</summary>
          <div class="services-menu-list">
            <a href="../services.php">All services</a>
            <a href="../lost-and-found/index.php?action=dashboard">Lost &amp; Found</a>
            <a href="../smart-queue/index.php">Smart Queue</a>
            <a href="../frontoffice/smart-sport.php">Smart Sport</a>
            <a href="../smart-vet/frontoffice/smart-vet.php">Smart Vet</a>
            <a href="../frontoffice/transport.php">Transport</a>
          </div>
        </details>
      </nav>
      <?php $toolsBase = '../'; include dirname(__DIR__) . '/../assets/partials/header-tools.php'; ?>
    </div>
  </header>

  <main class="auth-main">
    <section class="auth-card">
      <span class="auth-eyebrow">MYBLEDI ACCOUNT</span>
      <?php if ($mode === 'forgot' || $mode === 'reset'): ?>
        <h1><?= $mode === 'forgot' ? 'Reset password' : 'New password' ?></h1>
        <p class="auth-sub"><?= $mode === 'forgot' ? 'Enter your account email and we will send you a reset link.' : 'Choose a new password for your account.' ?></p>
      <?php else: ?>
        <h1><?= $mode === 'register' ? 'Create account' : 'Welcome back' ?></h1>
        <p class="auth-sub"><?= $mode === 'register' ? 'One account unlocks every MyBledi action.' : 'Sign in to submit reports, join matches and manage your activity.' ?></p>
      <?php endif; ?>

      <?php if (in_array($mode, ['login', 'register'], true)): ?>
        <div class="auth-tabs" role="navigation" aria-label="Account mode">
          <a href="index.php?action=auth<?= $tabQuery ?>"<?= $mode === 'login' ? ' class="active" aria-current="page"' : '' ?>>Sign in</a>
          <a href="index.php?action=auth&amp;mode=register<?= $tabQuery ?>"<?= $mode === 'register' ? ' class="active" aria-current="page"' : '' ?>>Create account</a>
        </div>
      <?php endif; ?>

      <?php if (isset($messages[$message])): ?><p class="auth-notice" role="status"><?= e($messages[$message]) ?></p><?php endif; ?>

      <?php if ($mode === 'register'): ?>
        <form action="index.php?action=register" method="post">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <?= $hiddenNext ?>
          <label>Username <input class="auth-input" name="username" minlength="3" maxlength="50" placeholder="Your username" autocomplete="username" required></label>
          <label>Email <input class="auth-input" type="email" name="email" maxlength="150" placeholder="you@example.com" autocomplete="email" required></label>
          <label>Password <input class="auth-input" type="password" name="password" minlength="8" placeholder="At least 8 characters" autocomplete="new-password" required></label>
          <label>Confirm password <input class="auth-input" type="password" name="password_confirm" minlength="8" placeholder="Repeat your password" autocomplete="new-password" required></label>
          <button class="auth-submit" type="submit">Create account</button>
        </form>
        <div class="auth-meta"><span>Already have an account?</span> <a href="index.php?action=auth<?= $tabQuery ?>">Sign in</a></div>
      <?php elseif ($mode === 'forgot'): ?>
        <form action="index.php?action=forgot_password" method="post">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <label>Account email <input class="auth-input" type="email" name="email" placeholder="you@example.com" autocomplete="email" required></label>
          <button class="auth-submit" type="submit">Send reset link</button>
        </form>
        <div class="auth-meta"><a href="index.php?action=auth<?= $tabQuery ?>">← Back to sign in</a></div>
      <?php elseif ($mode === 'reset'): ?>
        <form action="index.php?action=reset_password" method="post">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <input type="hidden" name="token" value="<?= e($resetToken) ?>">
          <label>New password <input class="auth-input" type="password" name="password" minlength="8" placeholder="At least 8 characters" autocomplete="new-password" required></label>
          <button class="auth-submit" type="submit">Update password</button>
        </form>
      <?php else: ?>
        <form action="index.php?action=login" method="post">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <?= $hiddenNext ?>
          <label>Email or username <input class="auth-input" name="identity" placeholder="you@example.com" autocomplete="username" required></label>
          <label>Password <input class="auth-input" type="password" name="password" placeholder="Your password" autocomplete="current-password" required></label>
          <button class="auth-submit" type="submit">Sign in</button>
        </form>
        <div class="auth-meta">
          <a href="index.php?action=auth&amp;mode=forgot<?= $tabQuery ?>">Forgot password?</a>
          <a href="../services.php">Browse services →</a>
        </div>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>

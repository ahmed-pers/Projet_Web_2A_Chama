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
  <link rel="stylesheet" href="../../smart-queue/assets/css/style.css?v=15">
  <style>
    body.auth-body { min-height: 100vh; display: flex; flex-direction: column; }
    body.auth-body .auth-main { flex: 1; display: flex; align-items: center; padding: 32px 0 56px; }
    .auth-shell {
      width: 100%; max-width: 1060px; margin: 0 auto;
      display: grid; grid-template-columns: 1.02fr 0.98fr;
      border: 1px solid var(--line); border-radius: 22px; overflow: hidden;
      background: var(--surface); box-shadow: 0 28px 70px -34px rgba(16, 57, 79, .42);
    }

    /* Left: branded showcase */
    .auth-showcase {
      position: relative; overflow: hidden;
      padding: clamp(32px, 5vw, 56px);
      background: radial-gradient(circle at 12% 14%, rgba(196, 165, 85, .28), transparent 42%),
                  radial-gradient(circle at 88% 88%, rgba(28, 126, 181, .42), transparent 46%),
                  linear-gradient(155deg, #10394f 0%, #0b283a 60%, #0c2231 100%);
      color: #e8f1f7; display: flex; flex-direction: column; justify-content: space-between;
      min-height: 540px;
    }
    .auth-showcase::before, .auth-showcase::after {
      content: ""; position: absolute; border-radius: 50%; pointer-events: none;
      border: 1px solid rgba(255, 255, 255, .09);
    }
    .auth-showcase::before { width: 380px; height: 380px; top: -160px; right: -140px; box-shadow: 0 0 0 48px rgba(255,255,255,.025); }
    .auth-showcase::after { width: 280px; height: 280px; bottom: -140px; left: -90px; box-shadow: 0 0 0 40px rgba(196,165,85,.04); }
    .auth-showcase > * { position: relative; z-index: 1; }
    .auth-show-brand { display: inline-flex; align-items: center; gap: 12px; font-weight: 800; font-size: 1.2rem; letter-spacing: -.03em; color: #fff; }
    .auth-show-brand img { width: 42px; height: 42px; object-fit: contain; border-radius: 11px; background: #fff; padding: 4px; }
    .auth-show-brand span { color: var(--gold-bright); }
    .auth-show-kicker { display: inline-block; margin: 42px 0 14px; padding: 6px 12px; border: 1px solid rgba(220, 194, 124, .35); border-radius: 999px; background: rgba(196, 165, 85, .12); color: var(--gold-bright); font-size: .68rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
    .auth-showcase h2 { color: #fff; font-size: clamp(1.9rem, 3vw, 2.65rem); line-height: 1.12; letter-spacing: -.035em; margin: 0 0 14px; }
    .auth-showcase h2 em { color: var(--gold-bright); font-style: normal; }
    .auth-show-lead { color: #b5ccd9; font-size: .96rem; max-width: 38ch; margin: 0 0 28px; }
    .auth-features { list-style: none; margin: 0; padding: 0; display: grid; gap: 13px; }
    .auth-features li { display: flex; align-items: center; gap: 12px; color: #dbe9f1; font-size: .9rem; font-weight: 550; }
    .auth-features i {
      flex: 0 0 26px; width: 26px; height: 26px; border-radius: 8px; display: grid; place-items: center;
      background: rgba(196, 165, 85, .18); border: 1px solid rgba(220, 194, 124, .35);
      color: var(--gold-bright); font-style: normal; font-size: .78rem; font-weight: 800;
    }
    .auth-show-foot { margin-top: 36px; padding-top: 18px; border-top: 1px solid rgba(255,255,255,.12); color: #8faec0; font-size: .78rem; }

    /* Right: form panel */
    .auth-panel { padding: clamp(28px, 4.5vw, 52px); display: flex; align-items: center; justify-content: center; background: var(--surface); }
    .auth-card { width: 100%; max-width: 390px; }
    .auth-eyebrow { color: var(--gold-ink); font-size: .7rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; }
    .auth-card h1 { margin: 8px 0 6px; font-size: 1.85rem; }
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
    .auth-input::placeholder { color: #8ca3b1; font-weight: 400; }
    .auth-input:focus { outline: none; background: var(--surface); border-color: var(--accent); box-shadow: 0 0 0 4px var(--accent-soft); }
    .auth-submit {
      width: 100%; margin-top: 6px; padding: 13px 18px; border: 1px solid var(--gold-dark); border-radius: 11px;
      background: var(--gold); color: var(--on-gold); font: inherit; font-size: .95rem; font-weight: 800;
      cursor: pointer; box-shadow: 0 10px 20px -12px rgba(171, 140, 63, .9);
      transition: transform .16s ease, background .16s ease, box-shadow .16s ease;
    }
    .auth-submit { background: var(--gold); color: #10394f; }
    .auth-submit:hover { background: var(--gold-bright); border-color: var(--gold-strong); color: #10394f; transform: translateY(-1px); box-shadow: 0 14px 24px -12px rgba(171, 140, 63, .95); }
    html[data-theme="dark"] .auth-submit,
    html[data-theme="dark"] .auth-submit:hover { background: var(--gold); color: #10394f; }
    html[data-theme="dark"] .auth-submit:hover { background: var(--gold-bright); }
    .auth-submit:active { transform: translateY(0); }
    .auth-meta { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-top: 18px; font-size: .85rem; }
    .auth-meta a { color: var(--accent-dark); font-weight: 700; }
    .auth-meta a:hover { text-decoration: underline; }
    .auth-notice { margin: 0 0 18px; padding: 12px 14px; border: 1px solid var(--gold-line); border-left: 3px solid var(--gold); border-radius: 10px; background: var(--gold-soft); color: var(--gold-ink); font-size: .86rem; font-weight: 600; }
    .auth-hint { margin: 20px 0 0; padding-top: 16px; border-top: 1px solid var(--line); color: var(--muted); font-size: .8rem; }
    @media (max-width: 820px) {
      .auth-shell { grid-template-columns: 1fr; max-width: 480px; }
      .auth-showcase { min-height: auto; padding: 28px 30px; }
      .auth-show-kicker { margin-top: 8px; }
      .auth-show-lead, .auth-features, .auth-show-foot { display: none; }
      .auth-showcase h2 { font-size: 1.45rem; margin: 14px 0 0; }
    }
  </style>
</head>
<body class="auth-body">
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../services.php">
        <img class="brand-logo" src="../../assets/img/mybledi.png" alt="MyBledi">
        MyBledi
      </a>
      <nav class="main-nav">
        <a href="index.php?action=auth<?= $tabQuery ?>"<?= $mode === 'login' ? ' aria-current="page"' : '' ?>>Sign in</a>
        <a href="index.php?action=auth&amp;mode=register<?= $tabQuery ?>"<?= $mode === 'register' ? ' aria-current="page"' : '' ?>>Create account</a>
        <details class="services-menu">
          <summary>Other services</summary>
          <div class="services-menu-list">
            <a href="../services.php">All services</a>
            <a href="../../lost-and-found/index.php?action=dashboard">Lost &amp; Found</a>
            <a href="../../smart-queue/index.php">Smart Queue</a>
            <a href="../../frontoffice/smart-sport.php">Smart Sport</a>
            <a href="../../smart-vet/frontoffice/smart-vet.php">Smart Vet</a>
            <a href="../../frontoffice/transport.php">Transport</a>
          </div>
        </details>
      </nav>
      <?php $toolsBase = '../'; include dirname(__DIR__) . '/../assets/partials/header-tools.php'; ?>
    </div>
  </header>

  <main class="auth-main">
    <div class="auth-shell">
      <aside class="auth-showcase">
        <div>
          <div class="auth-show-brand"><img src="../../assets/img/mybledi.png" alt="MyBledi"> MyBledi<span>.</span></div>
          <span class="auth-show-kicker">One account for your city</span>
          <h2>Everything your city offers, <em>all in one place.</em></h2>
          <p class="auth-show-lead">Browse every service freely. Sign in only when you are ready to take action.</p>
          <ul class="auth-features">
            <li><i>✓</i> Report and follow local issues</li>
            <li><i>✓</i> Join matches and book a slot</li>
            <li><i>✓</i> Reserve tickets, pets care and rentals</li>
          </ul>
        </div>
        <p class="auth-show-foot">MyBledi — Smart services for a better city.</p>
      </aside>

      <section class="auth-panel">
        <div class="auth-card">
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

          <p class="auth-hint">No account needed to browse. Sign up only when you choose an action inside a service.</p>
        </div>
      </section>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <a class="brand brand-small" href="../services.php">
        <img class="brand-logo" src="../../assets/img/mybledi.png" alt="MyBledi" style="width:28px;height:28px">
        MyBledi
      </a>
      <p><?= date('Y') ?></p>
    </div>
  </footer>
</body>
</html>

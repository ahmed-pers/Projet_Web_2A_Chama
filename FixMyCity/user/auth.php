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
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Chama | Account</title><link rel="stylesheet" href="../../transport/assets/css/transport.css"><link rel="stylesheet" href="../assets/css/style.css"><style>
body.account-page{min-height:100vh;display:grid;place-items:center;margin:0;padding:28px;background:radial-gradient(circle at 15% 10%,#e8ecff 0,transparent 30%),#f4f6fa;color:#1b2940;font:15px/1.55 'DM Sans',system-ui,sans-serif} .account-page #content{width:min(100%,480px);padding:clamp(26px,6vw,44px);border:1px solid #e2e7ef;border-radius:22px;background:#fff;box-shadow:0 22px 60px rgba(23,37,62,.12);overflow:visible} .account-brand{display:flex;align-items:center;gap:12px;margin-bottom:30px;color:#14243d;font:800 19px Manrope,sans-serif}.account-brand-mark{display:grid;place-items:center;width:40px;height:40px;border-radius:13px;background:linear-gradient(135deg,#4f5fe0,#d4a24c);color:white}.account-brand small{display:block;color:#718099;font:500 12px 'DM Sans',sans-serif}.account-page h1{font:800 30px/1.15 Manrope,sans-serif;letter-spacing:-.04em;margin:0 0 8px}.account-page h2{font:800 26px/1.2 Manrope,sans-serif;margin:0 0 20px}.account-page form{display:grid;gap:14px;margin-top:22px}.account-page label{display:grid;gap:6px;color:#516079;font-weight:600;font-size:13px}.account-page input{width:100%;padding:12px 14px;border:1px solid #dce3ed;border-radius:10px;background:#fff;color:#1b2940;font:inherit}.account-page input:focus{outline:3px solid rgba(79,95,224,.16);border-color:#596be2}.account-page button{min-height:46px;padding:11px 16px;border:0;border-radius:10px;background:linear-gradient(135deg,#4254d6,#6f82ef);color:white;font:700 14px Manrope,sans-serif;cursor:pointer;box-shadow:0 8px 18px rgba(66,84,214,.2)}.account-page a{color:#4c5fd8;font-weight:600}.account-page p{margin-top:18px;color:#67758b}.account-page .notice{margin:16px 0;padding:12px 14px;border-radius:10px;background:#eef3ff;color:#3449aa}.account-kicker{display:block;margin-bottom:7px;color:#a47b2b;font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}@media(max-width:520px){body.account-page{padding:14px}.account-page #content{border-radius:17px}}
</style></head>
<body class="account-page"><main id="content" class="simple-form">
  <a class="account-brand" href="../index.php"><span class="account-brand-mark">C</span><span>Chama<small>Community services</small></span></a>
  <?php if (isset($messages[$message])): ?><p class="notice" role="status"><?= e($messages[$message]) ?></p><?php endif; ?>
  <?php if ($mode === 'register'): ?>
    <h2>Create account</h2><form action="index.php?action=register" method="post"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <label>Username <input name="username" minlength="3" maxlength="50" required></label><label>Email <input type="email" name="email" maxlength="150" required></label><label>Password <input type="password" name="password" minlength="8" required></label><label>Confirm password <input type="password" name="password_confirm" minlength="8" required></label><button type="submit">Create account</button>
    </form><p><a href="index.php?action=auth">Sign in</a></p>
  <?php elseif ($mode === 'forgot'): ?>
    <h2>Reset password</h2><form action="index.php?action=forgot_password" method="post"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><label>Account email <input type="email" name="email" required></label><button type="submit">Send reset link</button></form><p><a href="index.php?action=auth">Sign in</a></p>
  <?php elseif ($mode === 'reset'): ?>
    <h2>Choose a new password</h2><form action="index.php?action=reset_password" method="post"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="token" value="<?= e($resetToken) ?>"><label>New password <input type="password" name="password" minlength="8" required></label><button type="submit">Update password</button></form>
  <?php else: ?>
    <h2>Sign in</h2><form action="index.php?action=login" method="post"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><label>Email or username <input name="identity" autocomplete="username" required></label><label>Password <input type="password" name="password" autocomplete="current-password" required></label><button type="submit">Sign in</button></form><p><a href="index.php?action=auth&amp;mode=register">Create account</a> · <a href="index.php?action=auth&amp;mode=forgot">Forgot password?</a></p>
  <?php endif; ?>
</main></body></html>

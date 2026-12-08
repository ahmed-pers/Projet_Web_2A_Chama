<?php
// VUE : page de connexion (la logique est dans les contrôleurs)
require_once __DIR__ . '/../Controllers/Auth.php';
require_once __DIR__ . '/../Controllers/UserC.php';

Auth::start();
if (Auth::check()) {
    header('Location: ' . Auth::homeFor(Auth::user()['role']));
    exit;
}

$error = '';
$email = '';
$flash = Auth::takeFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!Auth::verifyCsrf($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        $uc   = new UserC();
        $user = $uc->login($email, $password);
        if ($user) {
            Auth::login($user);
            header('Location: ' . Auth::homeFor($user['role']));
            exit;
        }
        $error = 'Incorrect email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>mybledi – Sign in</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth">
<?php include __DIR__ . '/partials/theme.php'; ?>

<main class="card">
  <?php include __DIR__ . '/partials/brand.php'; ?>

  <h1>Welcome back</h1>
  <p class="sub">Sign in to continue to your account.</p>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="login.php" novalidate>
    <input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>">

    <div class="field">
      <label for="email">Email</label>
      <div class="ring">
        <input id="email" name="email" type="email" inputmode="email" autocomplete="email"
               placeholder="you@example.com" value="<?= e($email) ?>" required>
      </div>
    </div>

    <div class="field">
      <label for="password">Password</label>
      <div class="ring">
        <input id="password" name="password" type="password" autocomplete="current-password"
               placeholder="Enter your password" required>
        <button class="toggle" type="button" data-toggle-pass aria-label="Show password">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>
    </div>

    <button class="btn" type="submit">Sign in</button>
  </form>

  <p class="foot">New to mybledi? <a href="register.php">Create an account</a></p>
</main>

<script src="../assets/js/app.js"></script>
</body>
</html>

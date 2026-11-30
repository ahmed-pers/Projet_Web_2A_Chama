<?php
// VUE : inscription (crée toujours un utilisateur normal)
require_once __DIR__ . '/../Controllers/Auth.php';
require_once __DIR__ . '/../Controllers/UserC.php';

function strlen_u($s) { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s); }

Auth::start();
if (Auth::check()) {
    header('Location: ' . Auth::homeFor(Auth::user()['role']));
    exit;
}

$errors = [];
$nom = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom      = trim($_POST['nom'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!Auth::verifyCsrf($_POST['csrf'] ?? '')) {
        $errors['form'] = 'Your session expired. Please try again.';
    } else {
        if (strlen_u($nom) < 2 || strlen_u($nom) > 80) {
            $errors['nom'] = 'Enter your name (2 to 80 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen_u($email) > 150) {
            $errors['email'] = 'Enter a valid email, like name@example.com.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Your password must have at least 8 characters.';
        }
        if ($password !== $confirm) {
            $errors['confirm'] = 'The two passwords do not match.';
        }

        if (!$errors) {
            $uc = new UserC();
            if ($uc->findByEmail($email)) {
                $errors['email'] = 'An account with this email already exists.';
            } elseif ($uc->addUser(new User($nom, $email, $password))) {
                Auth::setFlash('success', 'Account created. You can sign in now.');
                header('Location: login.php');
                exit;
            } else {
                $errors['form'] = 'We could not create your account. Please try again.';
            }
        }
    }
}

function field_class($errors, $key) { return isset($errors[$key]) ? 'field invalid' : 'field'; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>mybledi – Create account</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth">
<?php include __DIR__ . '/partials/theme.php'; ?>

<main class="card">
  <?php include __DIR__ . '/partials/brand.php'; ?>

  <h1>Create your account</h1>
  <p class="sub">It takes less than a minute.</p>

  <?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
  <?php endif; ?>

  <form method="post" action="register.php" novalidate>
    <input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>">

    <div class="<?= field_class($errors, 'nom') ?>">
      <label for="nom">Full name</label>
      <div class="ring"><input id="nom" name="nom" type="text" autocomplete="name" placeholder="Your name" value="<?= e($nom) ?>" required></div>
      <?php if (isset($errors['nom'])): ?><p class="err"><?= e($errors['nom']) ?></p><?php endif; ?>
    </div>

    <div class="<?= field_class($errors, 'email') ?>">
      <label for="email">Email</label>
      <div class="ring"><input id="email" name="email" type="email" inputmode="email" autocomplete="email" placeholder="you@example.com" value="<?= e($email) ?>" required></div>
      <?php if (isset($errors['email'])): ?><p class="err"><?= e($errors['email']) ?></p><?php endif; ?>
    </div>

    <div class="<?= field_class($errors, 'password') ?>">
      <label for="password">Password</label>
      <div class="ring">
        <input id="password" name="password" type="password" autocomplete="new-password" placeholder="At least 8 characters" required>
        <button class="toggle" type="button" data-toggle-pass aria-label="Show password">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>
      <?php if (isset($errors['password'])): ?><p class="err"><?= e($errors['password']) ?></p><?php endif; ?>
    </div>

    <div class="<?= field_class($errors, 'confirm') ?>">
      <label for="confirm">Confirm password</label>
      <div class="ring"><input id="confirm" name="confirm" type="password" autocomplete="new-password" placeholder="Repeat your password" required></div>
      <?php if (isset($errors['confirm'])): ?><p class="err"><?= e($errors['confirm']) ?></p><?php endif; ?>
    </div>

    <button class="btn" type="submit">Create account</button>
  </form>

  <p class="foot">Already have an account? <a href="login.php">Sign in</a></p>
</main>

<script src="../assets/js/app.js"></script>
</body>
</html>

<?php
// VUE : espace utilisateur normal
require_once __DIR__ . '/../Controllers/Auth.php';
require_once __DIR__ . '/../Controllers/UserC.php';

$session = Auth::requireRole('user');
$uc   = new UserC();
$me   = $uc->getUser($session['id']);
if (!$me) { Auth::logout(); header('Location: login.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>mybledi – My account</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="app">
<header class="topbar">
  <div class="topbar-in">
    <span class="wordmark small"><span class="my">my</span><span class="bledi">bledi</span></span>
    <div class="topbar-right">
      <a class="btn btn-ghost" href="../../services.php">All services</a>
      <span class="who"><?= e($me['nom']) ?> <span class="badge badge-user">User</span></span>
      <?php include __DIR__ . '/partials/theme_inline.php'; ?>
      <a class="btn btn-ghost" href="logout.php">Sign out</a>
    </div>
  </div>
</header>

<main class="container">
  <section class="panel">
    <h1>Hello, <?= e($me['nom']) ?></h1>
    <p class="sub left">You are signed in as a regular user.</p>
    <dl class="details">
      <div><dt>Name</dt><dd><?= e($me['nom']) ?></dd></div>
      <div><dt>Email</dt><dd><?= e($me['email']) ?></dd></div>
      <div><dt>Account type</dt><dd><span class="badge badge-user">User</span></dd></div>
      <div><dt>Member since</dt><dd><?= e(date('d M Y', strtotime($me['created_at']))) ?></dd></div>
    </dl>
  </section>
</main>

<script src="../assets/js/app.js"></script>
</body>
</html>

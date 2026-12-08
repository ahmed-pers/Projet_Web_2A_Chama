<?php
// VUE : espace administrateur (liste des utilisateurs, changement de rôle, suppression)
require_once __DIR__ . '/../Controllers/Auth.php';
require_once __DIR__ . '/../Controllers/UserC.php';

$admin = Auth::requireRole('admin');
$uc = new UserC();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    if (!Auth::verifyCsrf($_POST['csrf'] ?? '')) {
        Auth::setFlash('error', 'Your session expired. Please try again.');
    } elseif ($id === $admin['id']) {
        Auth::setFlash('error', 'You cannot change or delete your own account.');
    } elseif ($action === 'delete') {
        $done = $uc->deleteUser($id);
        Auth::setFlash($done ? 'success' : 'error', $done ? 'User deleted.' : 'User not found.');
    } elseif ($action === 'role') {
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';
        $done = $uc->updateRole($id, $role);
        Auth::setFlash($done ? 'success' : 'error', $done ? 'Role updated.' : 'Nothing changed.');
    }
    header('Location: admin.php');
    exit;
}

$flash = Auth::takeFlash();
$users = $uc->listUsers();
$nbAdmins = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>mybledi – Admin</title>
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
      <span class="who"><?= e($admin['nom']) ?> <span class="badge badge-admin">Admin</span></span>
      <?php include __DIR__ . '/partials/theme_inline.php'; ?>
      <a class="btn btn-ghost" href="logout.php">Sign out</a>
    </div>
  </div>
</header>

<main class="container">
  <h1 class="page-title">Users</h1>

  <div class="stats">
    <div class="stat"><span class="stat-n"><?= count($users) ?></span><span class="stat-l">Total accounts</span></div>
    <div class="stat"><span class="stat-n"><?= $nbAdmins ?></span><span class="stat-l">Admins</span></div>
    <div class="stat"><span class="stat-n"><?= count($users) - $nbAdmins ?></span><span class="stat-l">Regular users</span></div>
  </div>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <section class="panel">
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th class="right">Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): $self = ((int) $u['id'] === $admin['id']); ?>
          <tr>
            <td><?= (int) $u['id'] ?></td>
            <td><?= e($u['nom']) ?><?= $self ? ' <span class="muted">(you)</span>' : '' ?></td>
            <td><?= e($u['email']) ?></td>
            <td><span class="badge badge-<?= e($u['role']) ?>"><?= $u['role'] === 'admin' ? 'Admin' : 'User' ?></span></td>
            <td><?= e(date('d M Y', strtotime($u['created_at']))) ?></td>
            <td class="right">
              <?php if ($self): ?>
                <span class="muted">—</span>
              <?php else: ?>
                <form method="post" action="admin.php" class="inline">
                  <input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <input type="hidden" name="action" value="role">
                  <input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'user' : 'admin' ?>">
                  <button class="btn btn-ghost btn-sm" type="submit"><?= $u['role'] === 'admin' ? 'Make user' : 'Make admin' ?></button>
                </form>
                <form method="post" action="admin.php" class="inline" data-confirm="Delete this user? This cannot be undone.">
                  <input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<script src="../assets/js/app.js"></script>
</body>
</html>

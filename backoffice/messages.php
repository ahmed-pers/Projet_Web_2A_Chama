<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AuthController.php';
AuthController::requireLogin();
require_once __DIR__ . '/../controllers/SupportController.php';

$pdo = Database::getConnection();
$controller = new SupportController($pdo);

// a reply was submitted
$replyResult = $controller->handleReply();

$tickets = $controller->list();
$statusFilter = $_GET['status'] ?? '';

$pageTitle = 'Support messages';
$activePage = 'messages';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header-back.php';
?>
<p class="admin-lede">Messages sent from the "Support" page on the front office. Each one came in either by email or by phone &mdash; reply the same way the visitor asked for.</p>

<?php if ($replyResult): ?>
  <div class="alert <?= $replyResult['ok'] ? 'alert-ok' : 'alert-error' ?>"><?= htmlspecialchars($replyResult['note']) ?></div>
<?php endif; ?>

<div class="filter-tabs">
  <a href="messages.php" class="<?= $statusFilter === '' ? 'active' : '' ?>">All</a>
  <a href="messages.php?status=open" class="<?= $statusFilter === 'open' ? 'active' : '' ?>">Open</a>
  <a href="messages.php?status=closed" class="<?= $statusFilter === 'closed' ? 'active' : '' ?>">Closed / replied</a>
</div>

<?php if (empty($tickets)): ?>
  <p class="data-empty">Nothing here yet.</p>
<?php else: ?>
  <div class="data-grid data-grid-wide">
    <?php foreach ($tickets as $t): ?>
      <div class="data-card message-card">
        <div class="data-card-head">
          <div style="flex:1">
            <div class="data-card-title">
              <?= $t['contact_method'] === 'email' ? '📧' : '📱' ?>
              <?= htmlspecialchars($t['nom']) ?>
            </div>
            <div class="data-card-sub">
              <?= htmlspecialchars($t['contact_method'] === 'email' ? $t['email'] : $t['telephone']) ?>
              &middot; <?= htmlspecialchars($t['date_ticket']) ?>
            </div>
          </div>
          <span class="badge badge-<?= $t['statut'] === 'open' ? 'pending' : 'done' ?>"><?= htmlspecialchars($t['statut']) ?></span>
        </div>
        <div class="data-card-body">
          <?php if ($t['sujet']): ?><div class="row"><span class="k">Subject</span><span><?= htmlspecialchars($t['sujet']) ?></span></div><?php endif; ?>
          <div class="row"><span class="k">Message</span><span><?= nl2br(htmlspecialchars($t['message'])) ?></span></div>
          <?php if ($t['reponse']): ?>
            <div class="row"><span class="k">Your reply</span><span><?= nl2br(htmlspecialchars($t['reponse'])) ?> <em>(<?= htmlspecialchars($t['date_reponse']) ?>)</em></span></div>
          <?php endif; ?>
        </div>
        <form method="post" class="reply-form">
          <input type="hidden" name="reply_to" value="<?= (int) $t['id_ticket'] ?>">
          <textarea name="reponse" rows="2" placeholder="<?= $t['contact_method'] === 'email' ? 'Write your email reply...' : 'Write your SMS reply...' ?>"><?= htmlspecialchars($t['reponse'] ?? '') ?></textarea>
          <button type="submit" class="btn btn-light btn-sm"><?= $t['contact_method'] === 'email' ? 'Send email reply' : 'Send SMS reply' ?></button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>

<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Translator.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/SupportController.php';

AuthController::requireLogin();
Translator::init();

$pdo = Database::getConnection();
$controller = new SupportController($pdo);
$replyResult = $controller->handleReply();
$statusFilter = in_array($_GET['status'] ?? '', ['open', 'closed'], true) ? $_GET['status'] : '';
$tickets = $controller->all();
if ($statusFilter !== '') {
    $tickets = array_filter($tickets, fn ($ticket) => $ticket['statut'] === $statusFilter);
}

$pageTitle = traw('messages_title');
$activePage = 'messages';

include __DIR__ . '/../views/partials/header-back.php';
?>
<p class="admin-lede"><?= t('messages_intro') ?></p>

<?php if ($replyResult): ?>
  <div class="alert <?= $replyResult['ok'] ? 'alert-ok' : 'alert-error' ?>"><?= htmlspecialchars($replyResult['note']) ?></div>
<?php endif; ?>

<div class="filter-tabs">
  <a href="messages.php" class="<?= $statusFilter === '' ? 'active' : '' ?>"><?= t('filter_all') ?></a>
  <a href="messages.php?status=open" class="<?= $statusFilter === 'open' ? 'active' : '' ?>"><?= t('filter_open') ?></a>
  <a href="messages.php?status=closed" class="<?= $statusFilter === 'closed' ? 'active' : '' ?>"><?= t('filter_closed') ?></a>
</div>

<?php if (empty($tickets)): ?>
  <p class="data-empty"><?= t('nothing_yet') ?></p>
<?php else: ?>
  <div class="data-grid data-grid-wide">
    <?php foreach ($tickets as $ticket): ?>
      <?php
      $isEmail = $ticket['contact_method'] === 'email';
      $replyFailed = $replyResult && !$replyResult['ok'] && $replyResult['id'] === (int) $ticket['id_ticket'];
      ?>
      <div class="data-card message-card">
        <div class="data-card-head">
          <div class="data-card-main">
            <div class="data-card-title"><?= $isEmail ? '📧' : '📱' ?> <?= htmlspecialchars($ticket['nom']) ?></div>
            <div class="data-card-sub">
              <?= htmlspecialchars($isEmail ? $ticket['email'] : $ticket['telephone']) ?>
              &middot; <?= htmlspecialchars($ticket['date_ticket']) ?>
            </div>
          </div>
          <span class="badge badge-<?= $ticket['statut'] === 'open' ? 'pending' : 'done' ?>"><?= $ticket['statut'] === 'open' ? t('filter_open') : t('status_done') ?></span>
        </div>
        <div class="data-card-body">
          <?php if ($ticket['sujet']): ?>
            <div class="row"><span class="k"><?= t('subject_label') ?></span><span><?= htmlspecialchars($ticket['sujet']) ?></span></div>
          <?php endif; ?>
          <div class="row"><span class="k"><?= t('message_label') ?></span><span><?= nl2br(htmlspecialchars($ticket['message'])) ?></span></div>
          <?php if ($ticket['reponse']): ?>
            <div class="row"><span class="k"><?= t('your_reply') ?></span><span><?= nl2br(htmlspecialchars($ticket['reponse'])) ?> <em>(<?= htmlspecialchars($ticket['date_reponse']) ?>)</em></span></div>
          <?php endif; ?>
        </div>
        <form method="post" class="reply-form<?= $replyFailed ? ' has-error' : '' ?>" novalidate>
          <input type="hidden" name="reply_to" value="<?= (int) $ticket['id_ticket'] ?>">
          <textarea name="reponse" rows="2" placeholder="<?= $isEmail ? t('reply_email') : t('reply_phone') ?>"><?= htmlspecialchars($replyFailed ? ($_POST['reponse'] ?? '') : ($ticket['reponse'] ?? '')) ?></textarea>
          <?php if ($replyFailed): ?><span class="field-error"><?= htmlspecialchars($replyResult['note']) ?></span><?php endif; ?>
          <button type="submit" class="btn btn-light btn-sm"><?= $isEmail ? t('send_email_reply') : t('send_sms_reply') ?></button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../views/partials/footer-back.php'; ?>

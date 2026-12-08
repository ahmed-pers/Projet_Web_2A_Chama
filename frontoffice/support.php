<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/SupportController.php';
require_once __DIR__ . '/../models/SettingsModel.php';
require_once __DIR__ . '/../helpers/Translator.php';

Translator::init();

$pdo = Database::getConnection();
$controller = new SupportController($pdo);
$controller->submit();

$message = $controller->message;
$error = $controller->error;
$settings = (new SettingsModel($pdo))->get();

$pageTitle = traw('nav_support');
$activePage = 'support';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header.php';
?>
<p><?= t('support_page_intro') ?></p>

<div class="support-contact">
  <span>📧 <?= htmlspecialchars($settings['support_email']) ?></span>
  <span>📞 <?= htmlspecialchars($settings['support_phone']) ?></span>
</div>

<?php if ($message): ?><div class="alert alert-ok"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php if (!$message): ?>
<form method="post" class="support-form" data-validate>
  <div class="form-row">
    <label><?= t('your_name') ?>
      <input type="text" name="nom" required value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
    </label>
    <label style="flex:1 1 300px"><?= t('subject_label') ?>
      <input type="text" name="sujet" value="<?= htmlspecialchars($_POST['sujet'] ?? '') ?>">
    </label>
  </div>

  <div class="form-row contact-method-row">
    <label class="radio-label">
      <input type="radio" name="contact_method" value="email" checked onchange="document.getElementById('method-email').style.display='block';document.getElementById('method-phone').style.display='none';">
      <?= t('reply_email') ?>
    </label>
    <label class="radio-label">
      <input type="radio" name="contact_method" value="phone" onchange="document.getElementById('method-email').style.display='none';document.getElementById('method-phone').style.display='block';">
      <?= t('reply_phone') ?>
    </label>
  </div>

  <div class="form-row" id="method-email">
    <label style="flex:1 1 100%"><?= t('your_email') ?>
      <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
    </label>
  </div>
  <div class="form-row" id="method-phone" style="display:none">
    <label style="flex:1 1 100%"><?= t('your_phone') ?>
      <input type="text" name="telephone" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
    </label>
  </div>

  <div class="form-row">
    <label style="flex:1 1 100%"><?= t('message_label') ?>
      <textarea name="message" rows="4" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
    </label>
  </div>

  <div class="actions-inline">
    <button type="submit"><?= t('send_message') ?></button>
  </div>
</form>
<?php endif; ?>

<h3><?= t('faq_title') ?></h3>
<details>
  <summary><?= t('faq_q1') ?></summary>
  <p><?= t('faq_a1') ?></p>
</details>
<details>
  <summary><?= t('faq_q2') ?></summary>
  <p><?= t('faq_a2') ?></p>
</details>
<details>
  <summary><?= t('faq_q3') ?></summary>
  <p><?= t('faq_a3') ?></p>
</details>
<details>
  <summary><?= t('faq_q4') ?></summary>
  <p><?= t('faq_a4') ?></p>
</details>

<a class="backlink" href="Smart_Vet.html">&larr; <?= t('back_to_smartvet_home') ?></a>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

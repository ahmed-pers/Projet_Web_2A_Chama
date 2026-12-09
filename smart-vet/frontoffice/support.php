<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Translator.php';
require_once __DIR__ . '/../models/SettingsModel.php';
require_once __DIR__ . '/../controllers/SupportController.php';

Translator::init();

$pdo = Database::getConnection();
$controller = new SupportController($pdo);
$controller->submit();

$message = $controller->message;
$error = $controller->error;
$errors = $controller->errors;
$old = $controller->old;
$settings = (new SettingsModel($pdo))->get();
$method = ($old['contact_method'] ?? 'email') === 'phone' ? 'phone' : 'email';

$pageTitle = traw('nav_support');
$activePage = 'support';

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
<form method="post" class="support-form" novalidate>
  <div class="form-row">
    <label<?= fieldClass($errors, 'nom') ?>><?= t('your_name') ?>
      <input type="text" name="nom" value="<?= htmlspecialchars($old['nom'] ?? '') ?>">
      <?= fieldError($errors, 'nom') ?>
    </label>
    <label class="field-wide<?= isset($errors['sujet']) ? ' has-error' : '' ?>"><?= t('subject_label') ?>
      <input type="text" name="sujet" value="<?= htmlspecialchars($old['sujet'] ?? '') ?>">
      <?= fieldError($errors, 'sujet') ?>
    </label>
  </div>

  <div class="form-row contact-method-row">
    <label class="radio-label">
      <input type="radio" name="contact_method" value="email"<?= $method === 'email' ? ' checked' : '' ?> onchange="mbShowContact('email')">
      <?= t('reply_email') ?>
    </label>
    <label class="radio-label">
      <input type="radio" name="contact_method" value="phone"<?= $method === 'phone' ? ' checked' : '' ?> onchange="mbShowContact('phone')">
      <?= t('reply_phone') ?>
    </label>
    <?= fieldError($errors, 'contact_method') ?>
  </div>

  <div class="form-row" id="method-email"<?= $method === 'phone' ? ' hidden' : '' ?>>
    <label class="field-full<?= isset($errors['email']) ? ' has-error' : '' ?>"><?= t('your_email') ?>
      <input type="text" name="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>">
      <?= fieldError($errors, 'email') ?>
    </label>
  </div>
  <div class="form-row" id="method-phone"<?= $method === 'email' ? ' hidden' : '' ?>>
    <label class="field-full<?= isset($errors['telephone']) ? ' has-error' : '' ?>"><?= t('your_phone') ?>
      <input type="text" name="telephone" value="<?= htmlspecialchars($old['telephone'] ?? '') ?>">
      <?= fieldError($errors, 'telephone') ?>
    </label>
  </div>

  <div class="form-row">
    <label class="field-full<?= isset($errors['message']) ? ' has-error' : '' ?>"><?= t('message_label') ?>
      <textarea name="message" rows="4"><?= htmlspecialchars($old['message'] ?? '') ?></textarea>
      <?= fieldError($errors, 'message') ?>
    </label>
  </div>

  <div class="actions-inline">
    <button type="submit"><?= t('send_message') ?></button>
  </div>
</form>
<?php endif; ?>

<h3><?= t('faq_title') ?></h3>
<?php foreach ([1, 2, 3, 4] as $n): ?>
<details>
  <summary><?= t('faq_q' . $n) ?></summary>
  <p><?= t('faq_a' . $n) ?></p>
</details>
<?php endforeach; ?>

<a class="backlink" href="smart-vet.php">&larr; <?= t('back_to_smartvet_home') ?></a>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

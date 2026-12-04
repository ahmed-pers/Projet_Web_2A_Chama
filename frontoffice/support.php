<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/SupportController.php';
require_once __DIR__ . '/../models/SettingsModel.php';

$pdo = Database::getConnection();
$controller = new SupportController($pdo);
$controller->submit();

$message = $controller->message;
$error = $controller->error;
$settings = (new SettingsModel($pdo))->get();

$pageTitle = 'Support';
$activePage = 'support';

// ----- VIEW PART -----
include __DIR__ . '/../views/partials/header.php';
?>
<p>Have a question or a problem with an appointment? Send us a message below and tell us whether you'd rather be answered by email or by phone.</p>

<div class="support-contact">
  <span>📧 <?= htmlspecialchars($settings['support_email']) ?></span>
  <span>📞 <?= htmlspecialchars($settings['support_phone']) ?></span>
</div>

<?php if ($message): ?><div class="alert alert-ok"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php if (!$message): ?>
<form method="post" class="support-form" data-validate>
  <div class="form-row">
    <label>Your name
      <input type="text" name="nom" required value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
    </label>
    <label style="flex:1 1 300px">Subject
      <input type="text" name="sujet" value="<?= htmlspecialchars($_POST['sujet'] ?? '') ?>">
    </label>
  </div>

  <div class="form-row contact-method-row">
    <label class="radio-label">
      <input type="radio" name="contact_method" value="email" checked onchange="document.getElementById('method-email').style.display='block';document.getElementById('method-phone').style.display='none';">
      Reply by email
    </label>
    <label class="radio-label">
      <input type="radio" name="contact_method" value="phone" onchange="document.getElementById('method-email').style.display='none';document.getElementById('method-phone').style.display='block';">
      Reply by phone / SMS
    </label>
  </div>

  <div class="form-row" id="method-email">
    <label style="flex:1 1 100%">Your email
      <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
    </label>
  </div>
  <div class="form-row" id="method-phone" style="display:none">
    <label style="flex:1 1 100%">Your phone number
      <input type="text" name="telephone" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
    </label>
  </div>

  <div class="form-row">
    <label style="flex:1 1 100%">Message
      <textarea name="message" rows="4" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
    </label>
  </div>

  <div class="actions-inline">
    <button type="submit">Send message</button>
  </div>
</form>
<?php endif; ?>

<h3>Frequently asked questions</h3>
<details>
  <summary>How do I book a veterinarian?</summary>
  <p>Open "Find a veterinarian" from your pet owner space, choose a city and a specialty, then book an appointment.</p>
</details>
<details>
  <summary>How do I add my pet?</summary>
  <p>Go to "My pets" and open "Add a new pet".</p>
</details>
<details>
  <summary>How does adoption work?</summary>
  <p>Open "Adopt a pet", choose an animal and send a request.</p>
</details>
<details>
  <summary>I am a veterinarian, where are my patients?</summary>
  <p>Open the veterinarian space, section "My patients".</p>
</details>

<a class="backlink" href="Smart_Vet.html">&larr; Back to Smart Vet home</a>

<?php include __DIR__ . '/../views/partials/footer.php'; ?>

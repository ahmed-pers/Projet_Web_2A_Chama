<?php
// View: display only. Static page; the translations live in assets/js/info.js.
$currentPage = 'info';
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FIXMYCITY – How to use</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/theme.js"></script>
</head>
<body>

  <?php require __DIR__ . '/partials/navbar.php'; ?>

  <div class="page single">
    <main id="content">
      <header class="page-head info-top">
        <div>
          <p class="eyebrow">Guide</p>
          <h1 data-i18n="title">How to use FIXMYCITY</h1>
          <p data-i18n="subtitle">Five simple steps to report a problem in your city.</p>
        </div>
        <div class="lang">
          <label for="lang-select" data-i18n="lang_label">Language:</label>
          <select id="lang-select">
            <option value="en">English</option>
            <option value="fr">Français</option>
            <option value="ar">العربية</option>
          </select>
        </div>
      </header>

      <ol class="steps">
      <li>
        <h2 data-i18n="s1_title">Add a photo</h2>
        <p data-i18n="s1_text">Take a picture of the problem or choose one from your phone.</p>
      </li>
      <li>
        <h2 data-i18n="s2_title">Tell us where</h2>
        <p data-i18n="s2_text">Type the address or street, or enter the coordinates.</p>
      </li>
      <li>
        <h2 data-i18n="s3_title">Choose the category</h2>
        <p data-i18n="s3_text">Pick the type of problem: road hole, trash, water leak…</p>
      </li>
      <li>
        <h2 data-i18n="s4_title">Add details (optional)</h2>
        <p data-i18n="s4_text">Tick the option and write a few words if you want to.</p>
      </li>
      <li>
        <h2 data-i18n="s5_title">Send your report</h2>
        <p data-i18n="s5_text">Your report goes to the department in charge of that category.</p>
      </li>
    </ol>

      <a class="cta" href="index.php?action=report_form" data-i18n="cta">Start a report</a>
    </main>
  </div>

  <script src="assets/js/info.js" defer></script>
</body>
</html>

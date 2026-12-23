<?php
// View: display only. Escape every value with htmlspecialchars().
// Expects: $categories (CategoryModel[]), $errors, $old, $csrfToken, $user, $latestReports
$currentPage = 'report_form';

$coordsMode = (($old['latitude'] ?? '') !== '' || ($old['longitude'] ?? '') !== '');
$wantsDesc  = !empty($old['add_description']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CityFix – Report a problem</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/theme.js"></script>
  <script src="assets/js/script.js" defer></script>
</head>
<body>

  <?php require __DIR__ . '/partials/navbar.php'; ?>

  <div class="page">

  <!-- ========== MIDDLE: MAIN (the form) ========== -->
  <main id="content">
    <header class="page-head">
      <p class="eyebrow">Citizen report</p>
      <h1>Report a <span class="accent">problem</span></h1>
      <p>Add a photo, tell us where it is, and we send it to the right department.</p>
    </header>

    <form id="report-form" action="index.php?action=report_create" method="post" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

      <?php if (isset($errors['form'])): ?>
        <p class="notice notice-error" role="alert"><?= e($errors['form']) ?></p>
      <?php endif; ?>

      <!-- 1. Photo -->
      <fieldset>
        <legend>1. Photo</legend>
        <label for="photo">Take or choose a picture</label>
        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment" required>
        <img id="photo-preview" src="" alt="Preview of the selected photo" hidden>
        <p class="error" id="photo-error"<?= isset($errors['photo']) ? '' : ' hidden' ?>><?= e($errors['photo'] ?? '') ?></p>
      </fieldset>

      <!-- 2. Location -->
      <fieldset>
        <legend>2. Location</legend>

        <div class="mode-switch" role="group" aria-label="How do you want to give the location?">
          <button type="button" id="mode-address" aria-pressed="<?= $coordsMode ? 'false' : 'true' ?>">Address</button>
          <button type="button" id="mode-coords" aria-pressed="<?= $coordsMode ? 'true' : 'false' ?>">Coordinates</button>
        </div>

        <div id="address-fields"<?= $coordsMode ? ' hidden' : '' ?>>
          <label for="address">Road, street or address</label>
          <input type="text" id="address" name="address" maxlength="255"
                 placeholder="Street, neighbourhood, landmark…"
                 value="<?= e($old['address'] ?? '') ?>" required<?= $coordsMode ? ' disabled' : '' ?>>
        </div>

        <div id="coords-fields"<?= $coordsMode ? '' : ' hidden' ?>>
          <div class="coords">
            <div>
              <label for="latitude">Latitude</label>
              <input type="number" id="latitude" name="latitude" step="any" min="-90" max="90"
                     placeholder="36.8065" value="<?= e($old['latitude'] ?? '') ?>" required<?= $coordsMode ? '' : ' disabled' ?>>
            </div>
            <div>
              <label for="longitude">Longitude</label>
              <input type="number" id="longitude" name="longitude" step="any" min="-180" max="180"
                     placeholder="10.1815" value="<?= e($old['longitude'] ?? '') ?>" required<?= $coordsMode ? '' : ' disabled' ?>>
            </div>
          </div>
        </div>

        <!-- Click on the map: the clicked point is written in the fields above (see script.js / map_picker.js) -->
        <div class="map-picker">
          <iframe id="location-map" src="index.php?action=location_picker" title="Map: click to choose the location" loading="lazy"></iframe>
          <p class="hint">Click on the map to fill the location automatically.</p>
        </div>

        <p class="error" id="location-error"<?= isset($errors['location']) ? '' : ' hidden' ?>><?= e($errors['location'] ?? '') ?></p>
      </fieldset>

      <!-- 3. Category (from the database) + the department it is routed to -->
      <fieldset>
        <legend>3. Type of problem</legend>

        <label for="category">Category</label>
        <select id="category" name="category_id" required>
          <option value="" disabled<?= ($old['category_id'] ?? '') === '' ? ' selected' : '' ?>>Choose a category…</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= $c->getId() ?>"<?= (string) ($old['category_id'] ?? '') === (string) $c->getId() ? ' selected' : '' ?>>
              <?= e($c->getName()) ?> → <?= e($c->getDepartmentName()) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <p class="hint">The arrow shows the department that will handle your report.</p>
        <p class="error" id="category-error"<?= isset($errors['category']) ? '' : ' hidden' ?>><?= e($errors['category'] ?? '') ?></p>
      </fieldset>

      <!-- 4. Optional description -->
      <fieldset>
        <legend>4. Details (optional)</legend>

        <div class="check">
          <input type="checkbox" id="add-description" name="add_description" value="1"<?= $wantsDesc ? ' checked' : '' ?>>
          <label for="add-description">I want to add a description</label>
        </div>

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4" maxlength="500"
                  placeholder="Describe the problem…"<?= $wantsDesc ? '' : ' disabled' ?>><?= $wantsDesc ? e($old['description'] ?? '') : '' ?></textarea>
        <p class="hint">Up to 500 characters.</p>
        <p class="error" id="description-error"<?= isset($errors['description']) ? '' : ' hidden' ?>><?= e($errors['description'] ?? '') ?></p>
      </fieldset>

      <!-- user, status and created_at are set by the server, never by the citizen -->
      <div class="actions">
        <button type="submit">Send report</button>
        <button type="reset">Clear</button>
      </div>
    </form>
  </main>

  <?php require __DIR__ . '/partials/right_panel.php'; ?>

  </div>
</body>
</html>

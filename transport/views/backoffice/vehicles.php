<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Transport Admin | City Services</title>
  <link rel="stylesheet" href="../transport/assets/css/transport.css">
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar">
      <a class="brand" href="../services.php"><span class="brand-mark">&#9670;</span> City Services</a>
      <div>
        <div class="nav-label">Transport</div>
        <nav class="side-nav">
          <a href="../frontoffice/transport.php">Browse vehicles</a>
          <a href="transport.php" aria-current="page">Manage vehicles</a>
          <a href="../services.php">All services</a>
        </nav>
      </div>
      <div class="sidebar-note"><strong>Fleet management</strong>Add listings, update availability, and keep rental details accurate.</div>
    </aside>

    <main class="workspace">
      <div class="topbar">
        <span class="breadcrumb">Transport / Admin</span>
        <a class="topbar-label" href="../frontoffice/transport.php">View public catalog &rarr;</a>
      </div>

      <header class="page-heading">
        <span class="eyebrow">Fleet control</span>
        <h1>Manage vehicles</h1>
        <p>Add listings, edit details, change availability, or remove vehicles.</p>
      </header>

      <?php if ($notice): ?>
        <p class="alert" role="status"><?= VehicleController::escape($notice) ?></p>
      <?php endif; ?>
      <?php foreach ($errors as $error): ?>
        <p class="alert error" role="alert"><?= VehicleController::escape($error) ?></p>
      <?php endforeach; ?>

      <div class="admin-layout">
        <section class="section panel" style="padding:20px">
          <div class="section-heading">
            <h2>Vehicle listings</h2>
            <span class="results-count"><?= count($vehicles) ?> total</span>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Vehicle</th>
                  <th>Type / location</th>
                  <th>Price / day</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($vehicles as $vehicle): ?>
                  <tr>
                    <td>
                      <strong><?= VehicleController::escape($vehicle['name']) ?></strong><br>
                      <span class="results-count">#<?= (int) $vehicle['id'] ?></span>
                    </td>
                    <td>
                      <?= VehicleController::escape($vehicle['type']) ?><br>
                      <span class="results-count"><?= VehicleController::escape($vehicle['location']) ?></span>
                    </td>
                    <td><?= VehicleController::escape(number_format((float) $vehicle['price_per_day'], 2)) ?> TND</td>
                    <td>
                      <span class="status-pill" style="<?= $vehicle['status'] === 'rented' ? 'background:#fff5df;color:#94630c' : ($vehicle['status'] === 'maintenance' ? 'background:#f1edff;color:#6246a1' : '') ?>">
                        <?= VehicleController::escape(ucfirst((string) $vehicle['status'])) ?>
                      </span>
                    </td>
                    <td>
                      <div class="table-actions">
                        <a class="button secondary" href="?edit=<?= (int) $vehicle['id'] ?>#vehicle-form">Edit</a>
                        <form class="inline-form" action="transport.php" method="post" onsubmit="return confirm('Delete this vehicle?');">
                          <input type="hidden" name="csrf_token" value="<?= VehicleController::escape(VehicleController::csrfToken()) ?>">
                          <input type="hidden" name="id" value="<?= (int) $vehicle['id'] ?>">
                          <input type="hidden" name="action" value="delete">
                          <button class="button danger" type="submit">Delete</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$vehicles): ?>
                  <tr><td colspan="5">No vehicles have been added yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="panel form-panel" id="vehicle-form">
          <div class="section-heading">
            <h2><?= $form['id'] ? 'Edit vehicle' : 'Add a vehicle' ?></h2>
            <?php if ($form['id']): ?><a class="button secondary" href="transport.php#vehicle-form">Cancel</a><?php endif; ?>
          </div>

          <form action="transport.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= VehicleController::escape(VehicleController::csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <div class="form-grid">
              <div class="field wide">
                <label for="name">Make and model</label>
                <input id="name" type="text" name="name" maxlength="100" value="<?= VehicleController::escape($form['name']) ?>" required placeholder="e.g. Toyota Corolla">
              </div>
              <div class="field">
                <label for="type">Vehicle type</label>
                <select id="type" name="type" required>
                  <option value="">Choose a type</option>
                  <?php foreach ($types as $type): ?>
                    <option value="<?= VehicleController::escape($type) ?>"<?= $form['type'] === $type ? ' selected' : '' ?>><?= VehicleController::escape($type) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="location">Pickup location</label>
                <input id="location" type="text" name="location" maxlength="100" value="<?= VehicleController::escape($form['location']) ?>" required placeholder="e.g. Tunis Centre">
              </div>
              <div class="field">
                <label for="price">Price per day (TND)</label>
                <input id="price" type="number" name="price" min="1" step="0.01" value="<?= VehicleController::escape((string) ($form['price_per_day'] ?? $form['price'] ?? '')) ?>" required>
              </div>
              <div class="field">
                <label for="status">Availability</label>
                <select id="status" name="status">
                  <option value="available"<?= $form['status'] === 'available' ? ' selected' : '' ?>>Available</option>
                  <option value="rented"<?= $form['status'] === 'rented' ? ' selected' : '' ?>>Rented</option>
                  <option value="maintenance"<?= $form['status'] === 'maintenance' ? ' selected' : '' ?>>Maintenance</option>
                </select>
              </div>
              <div class="field wide">
                <label for="details">Details</label>
                <textarea id="details" name="details" maxlength="255" rows="3" placeholder="A short description for renters"><?= VehicleController::escape($form['details']) ?></textarea>
              </div>
            </div>
            <div class="form-actions">
              <button class="button" type="submit"><?= $form['id'] ? 'Save changes' : 'Add vehicle' ?></button>
              <?php if ($form['id']): ?><a class="button secondary" href="transport.php">Cancel</a><?php endif; ?>
            </div>
          </form>
        </section>
      </div>
    </main>
  </div>
</body>
</html>

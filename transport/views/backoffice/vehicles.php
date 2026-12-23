<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Transport Admin | Chama</title>
  <link rel="stylesheet" href="../smart-queue/assets/css/style.css?v=15">
  <link rel="stylesheet" href="../transport/assets/css/transport.css">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../services.php">
        <img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi" style="width:38px;height:38px;object-fit:contain;border-radius:10px">
        MyBledi
      </a>
      <nav class="main-nav">
        <a href="transport.php" aria-current="page">Manage vehicles</a>
        <a href="#active-rentals">Active rentals</a>
        <a href="../frontoffice/transport.php">Public catalog</a>
        <details class="services-menu">
          <summary>Other services</summary>
          <div class="services-menu-list">
            <a href="../FixMyCity/index.php?action=report_form">FixMyCity</a>
            <a href="../lost-and-found/index.php?action=dashboard">Lost &amp; Found</a>
            <a href="../smart-queue/index.php">Smart Queue</a>
            <a href="../frontoffice/smart-sport.php">Smart Sport</a>
            <a href="../smart-vet/frontoffice/smart-vet.php">Smart Vet</a>
            <a href="../services.php">All services</a>
          </div>
        </details>
      </nav>
      <?php $toolsBase = '../'; include dirname(__DIR__, 3) . '/assets/partials/header-tools.php'; ?>
    </div>
  </header>

  <main class="container page">

      <header class="page-heading">
        <span class="eyebrow">Fleet control</span>
        <h1>Manage vehicles</h1>
        <p>Add listings, edit details, change availability, or remove vehicles.</p>
      </header>

      <?php if ($notice): ?>
        <p class="alert <?= $notice[0] === 'error' ? 'error' : '' ?>" role="status"><?= VehicleController::escape($notice[1]) ?></p>
      <?php endif; ?>
      <?php foreach ($errors as $error): ?>
        <p class="alert error" role="alert"><?= VehicleController::escape($error) ?></p>
      <?php endforeach; ?>

      <section class="section panel rental-admin-panel" id="active-rentals">
        <div class="section-heading"><h2>Active rentals</h2><span class="results-count"><?= count($rentals) ?> active</span></div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Vehicle</th><th>Renter</th><th>Rented at</th><th>Return due</th><th>Payment</th><th>Time left</th><th>Receipt / action</th></tr></thead>
            <tbody>
              <?php foreach ($rentals as $rental): ?>
                <tr>
                  <td><strong><?= VehicleController::escape($rental['name']) ?></strong><br><span class="results-count"><?= VehicleController::escape($rental['type']) ?> Â· <?= VehicleController::escape($rental['location']) ?></span></td>
                  <td><?= VehicleController::escape($rental['username']) ?><br><span class="results-count"><?= VehicleController::escape($rental['email']) ?></span></td>
                  <td><?= VehicleController::escape(date('M j, Y g:i A', strtotime((string) $rental['rented_at']))) ?></td>
                  <td><?= VehicleController::escape(date('M j, Y g:i A', strtotime((string) $rental['due_at']))) ?></td>
                  <td><?= VehicleController::escape($rental['payment_reference']) ?><br><strong><?= VehicleController::escape(number_format((float) $rental['amount_paid'], 2)) ?> TND</strong><br><small>Demo payment</small></td>
                  <td><span class="rental-timer" data-due="<?= (int) (strtotime((string) $rental['due_at']) * 1000) ?>">Calculatingâ€¦</span></td>
                  <td><div class="table-actions"><a class="button secondary" href="../frontoffice/transport.php?action=receipt&amp;rental_id=<?= (int) $rental['rental_id'] ?>">Receipt</a><form action="transport.php#active-rentals" method="post"><input type="hidden" name="csrf_token" value="<?= VehicleController::escape(VehicleController::csrfToken()) ?>"><input type="hidden" name="action" value="return_rental"><input type="hidden" name="rental_id" value="<?= (int) $rental['rental_id'] ?>"><button class="button secondary" type="submit">Mark returned</button></form></div></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$rentals): ?><tr><td colspan="7">There are no active rentals.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="section panel rental-admin-panel">
        <div class="section-heading"><h2>Awaiting demo payment</h2><span class="results-count"><?= count($pendingRentals) ?> pending</span></div>
        <div class="table-wrap"><table class="data-table">
          <thead><tr><th>Vehicle</th><th>Renter</th><th>Requested</th><th>Period</th><th>Demo total</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($pendingRentals as $pending): ?>
              <tr>
                <td><strong><?= VehicleController::escape($pending['name']) ?></strong><br><span class="results-count"><?= VehicleController::escape($pending['type']) ?></span></td>
                <td><?= VehicleController::escape($pending['username']) ?><br><span class="results-count"><?= VehicleController::escape($pending['email']) ?></span></td>
                <td><?= VehicleController::escape(date('M j, Y g:i A', strtotime((string) $pending['created_at']))) ?></td>
                <td><?= (int) $pending['rental_days'] ?> days</td>
                <td><?= VehicleController::escape(number_format((float) $pending['price_per_day'] * (int) $pending['rental_days'], 2)) ?> TND</td>
                <td><form action="transport.php#active-rentals" method="post"><input type="hidden" name="csrf_token" value="<?= VehicleController::escape(VehicleController::csrfToken()) ?>"><input type="hidden" name="action" value="cancel_pending"><input type="hidden" name="rental_id" value="<?= (int) $pending['rental_id'] ?>"><button class="button danger" type="submit">Cancel request</button></form></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$pendingRentals): ?><tr><td colspan="6">There are no pending demo payments.</td></tr><?php endif; ?>
          </tbody>
        </table></div>
      </section>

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
                  <th>Type / store</th>
                  <th>Price / day</th>
                  <th>Status</th>
                  <th>Return timer</th>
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
                      <?php if ($vehicle['status'] === 'rented' && isset($activeRentalByVehicle[(int) $vehicle['id']])): ?>
                        <?php $vehicleRental = $activeRentalByVehicle[(int) $vehicle['id']]; ?>
                        <span class="rental-timer" data-due="<?= (int) (strtotime((string) $vehicleRental['due_at']) * 1000) ?>">Calculatingâ€¦</span>
                      <?php elseif ($vehicle['status'] === 'rented'): ?>
                        <span class="results-count">No active rental deadline</span>
                      <?php else: ?>
                        <span class="results-count">â€”</span>
                      <?php endif; ?>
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
                  <tr><td colspan="6">No vehicles have been added yet.</td></tr>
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
                <label for="location">Store name / location</label>
                <input id="location" type="text" name="location" maxlength="100" value="<?= VehicleController::escape($form['location']) ?>" required placeholder="e.g. CityRide Tunis Centre">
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
              <div class="field">
                <label for="latitude">Store latitude (optional)</label>
                <input id="latitude" name="latitude" type="number" min="-90" max="90" step="0.0000001" value="<?= VehicleController::escape((string) ($form['latitude'] ?? '')) ?>" placeholder="36.8065">
              </div>
              <div class="field">
                <label for="longitude">Store longitude (optional)</label>
                <input id="longitude" name="longitude" type="number" min="-180" max="180" step="0.0000001" value="<?= VehicleController::escape((string) ($form['longitude'] ?? '')) ?>" placeholder="10.1815">
              </div>
              <p class="results-count wide">Enter the store coordinates for a precise pin. If left blank, recognized Tunisian city names use an approximate city-center pin.</p>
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

  <footer class="site-footer">
    <div class="container footer-inner">
      <a class="brand brand-small" href="../services.php"><img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi" style="width:28px;height:28px">MyBledi</a>
      <p><?= date('Y') ?></p>
    </div>
  </footer>
  <script>
    (() => {
      function updateTimers() {
        document.querySelectorAll('.rental-timer').forEach(timer => {
          const remaining = Number(timer.dataset.due) - Date.now();
          if (remaining <= 0) { timer.textContent = 'Overdue'; timer.classList.add('overdue'); return; }
          const days = Math.floor(remaining / 86400000);
          const hours = Math.floor((remaining % 86400000) / 3600000);
          const minutes = Math.floor((remaining % 3600000) / 60000);
          const seconds = Math.floor((remaining % 60000) / 1000);
          timer.textContent = `${days}d ${hours}h ${minutes}m ${seconds}s`;
        });
      }
      updateTimers(); window.setInterval(updateTimers, 1000);
    })();
  </script>
</body>
</html>


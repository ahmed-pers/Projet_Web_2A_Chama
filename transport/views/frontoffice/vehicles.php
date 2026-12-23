<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Transport | Chama</title>
  <link rel="stylesheet" href="../smart-queue/assets/css/style.css?v=15">
  <link rel="stylesheet" href="../transport/assets/css/transport.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
  <style>
    .transport-hero-meta{display:flex;gap:16px;flex-wrap:wrap;margin-top:18px}
    .transport-hero-meta .hero-stat{padding-left:14px;border-left:1px solid rgba(220,194,124,.55);color:#e8f0f5;font-size:.82rem}
    .transport-hero-meta .hero-stat strong{display:block;color:#dcc27c;font-size:1.1rem}
    html[data-theme="dark"] .transport-hero-meta .hero-stat{color:#e8f0f5}
  </style>
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../services.php">
        <img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi" style="width:38px;height:38px;object-fit:contain;border-radius:10px">
        MyBledi
      </a>
      <nav class="main-nav">
        <a href="transport.php" aria-current="page">Transport</a>
        <a href="#store-locator">Choose a store</a>
        <a href="#my-rentals">My rentals</a>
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
        <a class="nav-admin" href="../backoffice/transport.php">Manage vehicles</a>
      </nav>
      <?php $toolsBase = '../'; include dirname(__DIR__, 3) . '/assets/partials/header-tools.php'; ?>
    </div>
  </header>

  <main class="container page">

      <section class="hero">
        <span class="eyebrow">Let&rsquo;s get you moving</span>
        <h1>Where would you like to go?</h1>
        <p>Find a comfy car, a nimble scooter, or a bicycle for a sunny day out. Browse local rides and choose what feels right.</p>
        <div class="hero-stats">
          <div class="hero-stat"><strong id="total"><?= count($vehicles) ?></strong>friendly rides</div>
          <div class="hero-stat"><strong><?= count($mapStores) ?></strong>local shops</div>
          <div class="hero-stat"><strong>6</strong>vehicle types</div>
          <div class="hero-stat"><strong>TND</strong>local pricing</div>
        </div>
      </section>

      <section class="section panel fleet-map-panel store-locator" id="store-locator">
        <div class="section-heading"><div><span class="eyebrow">FIND A STORE</span><h2>Choose a store on the map</h2><span class="results-count">Pins show stores with vehicles available to rent.</span></div><span class="status-pill"><?= array_sum(array_column($mapStores, 'available')) ?> available vehicles</span></div>
        <div id="store-map" role="region" aria-label="Map of stores with available vehicles"></div>
        <p id="store-map-note" class="results-count" aria-live="polite"></p>
        <div id="store-choices" class="store-choices" aria-label="Available stores"></div>
      </section>
      <script type="application/json" id="store-map-data"><?= json_encode($mapStores, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

      <?php if ($notice): ?><p class="alert <?= $notice[0] === 'error' ? 'error' : '' ?>" role="status"><?= VehicleController::escape($notice[1]) ?></p><?php endif; ?>

      <section class="section" id="my-rentals">
        <div class="results-heading"><h2>My rented vehicles</h2><span class="results-count"><?= count($rentals) ?> active</span></div>
        <?php if ($userId < 1): ?>
          <div class="panel empty-state"><strong>Sign in to rent and track vehicles</strong><a class="button" href="../FixMyCity/index.php?action=auth">Sign in</a></div>
        <?php elseif (!$rentals): ?>
          <div class="panel empty-state"><strong>No active rentals</strong>Vehicles you rent will appear here with their return countdown.</div>
        <?php else: ?>
          <div class="rental-grid">
            <?php foreach ($rentals as $rental): ?>
              <?php $dueMs = strtotime((string) $rental['due_at']) * 1000; ?>
              <article class="rental-card panel">
                <div class="card-top"><div><h3><?= VehicleController::escape($rental['name']) ?></h3><span class="vehicle-type"><?= VehicleController::escape($rental['type']) ?> · <?= VehicleController::escape($rental['location']) ?></span></div><span class="status-pill">Active rental</span></div>
                <p class="rental-due">Return by <strong><?= VehicleController::escape(date('M j, Y g:i A', strtotime((string) $rental['due_at']))) ?></strong></p>
                <div class="rental-timer" data-due="<?= (int) $dueMs ?>" aria-live="off">Calculating…</div>
                <div class="button-row"><a class="button secondary" href="transport.php?action=receipt&amp;rental_id=<?= (int) $rental['rental_id'] ?>">View receipt</a><form action="transport.php#my-rentals" method="post"><input type="hidden" name="csrf_token" value="<?= VehicleController::escape(VehicleController::csrfToken()) ?>"><input type="hidden" name="action" value="return"><input type="hidden" name="rental_id" value="<?= (int) $rental['rental_id'] ?>"><button class="button secondary" type="submit">Mark as returned</button></form></div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <section id="vehicle-selection">
      <div class="section-heading selected-store-heading"><div><span class="eyebrow">FLEET CATALOG</span><h2 id="selected-store-name">All shops</h2></div><button id="change-store" class="button secondary" type="button" style="display:none">Choose another store</button></div>
      <section class="panel filter-panel">
        <div class="filter-grid">
          <div class="field search-field">
            <label for="search">What are you looking for?</label>
            <input id="search" type="search" placeholder="Name, location or details">
          </div>
          <div class="field">
            <label for="shop-filter">Shop</label>
            <select id="shop-filter">
              <option value="">All shops</option>
              <?php foreach ($mapStores as $store): ?>
                <option value="<?= VehicleController::escape(mb_strtolower($store['name'])) ?>"><?= VehicleController::escape($store['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="type">Vehicle type</label>
            <select id="type">
              <option value="">All types</option>
              <option>Car</option><option>SUV</option><option>Van</option>
              <option>Motorcycle</option><option>Scooter</option><option>Bicycle</option>
            </select>
          </div>
          <div class="field">
            <label for="price">Maximum daily price</label>
            <input id="price" type="number" min="0" step="1" placeholder="Any price">
          </div>
          <button id="reset" class="button secondary" type="button">Clear filters</button>
        </div>
      </section>

      <div class="results-heading">
        <h2>Rides ready for you</h2>
        <div>
          <span id="count" class="results-count"></span>
          &nbsp;
          <label class="results-count" for="sort">Sort:</label>
          <select id="sort" style="border:0;background:transparent;color:var(--gold-ink,#7d6428);font-weight:700">
            <option value="newest">Newest</option>
            <option value="low">Price: low to high</option>
            <option value="high">Price: high to low</option>
            <option value="name">Name</option>
          </select>
        </div>
      </div>

      <div id="cards" class="vehicle-grid">
        <?php if (!$vehicles): ?>
          <div class="panel empty-state"><strong>No rides available right now</strong>Check back soon for new vehicles.</div>
        <?php else: ?>
          <?php
            $icons = ['Car' => '&#128663;', 'SUV' => '&#128665;', 'Van' => '&#128656;', 'Motorcycle' => '&#127949;&#65039;', 'Scooter' => '&#128757;', 'Bicycle' => '&#128690;'];
            foreach ($vehicles as $v):
              $name = (string) $v['name'];
              $type = (string) $v['type'];
              $location = (string) $v['location'];
              $details = (string) ($v['details'] ?? '');
              $price = (float) $v['price_per_day'];
              $icon = $icons[$type] ?? '&#128664;';
          ?>
            <article class="vehicle-card"
              data-name="<?= VehicleController::escape(mb_strtolower($name)) ?>"
              data-type="<?= VehicleController::escape($type) ?>"
              data-location="<?= VehicleController::escape(mb_strtolower($location)) ?>"
              data-details="<?= VehicleController::escape(mb_strtolower($details)) ?>"
              data-price="<?= VehicleController::escape((string) $price) ?>"
              data-id="<?= (int) $v['id'] ?>">
              <div class="vehicle-visual"><?= $icon ?></div>
              <div class="vehicle-content">
                <div class="card-top">
                  <div>
                    <h3><?= VehicleController::escape($name) ?></h3>
                    <span class="vehicle-type"><?= VehicleController::escape($type) ?></span>
                  </div>
                  <span class="status-pill">Available</span>
                </div>
                <p class="vehicle-details"><?= VehicleController::escape($details !== '' ? $details : 'Ready for your next journey.') ?></p>
                <div class="location">&#128205; <?= VehicleController::escape($location) ?></div>
                <div class="card-bottom">
                  <span class="price"><?= VehicleController::escape(number_format($price, 2)) ?> <small>TND / day</small></span>
                  <?php if ($userId > 0): ?>
                    <form class="rent-form" action="transport.php" method="post">
                      <input type="hidden" name="csrf_token" value="<?= VehicleController::escape(VehicleController::csrfToken()) ?>">
                      <input type="hidden" name="action" value="rent"><input type="hidden" name="vehicle_id" value="<?= (int) $v['id'] ?>">
                      <label for="days-<?= (int) $v['id'] ?>">Rent for</label>
                      <select id="days-<?= (int) $v['id'] ?>" name="days"><option value="1">1 day</option><?php for ($day = 2; $day <= 30; $day++): ?><option value="<?= $day ?>"><?= $day ?> days</option><?php endfor; ?></select>
                      <button class="button" type="submit">Rent vehicle</button>
                    </form>
                  <?php else: ?>
                    <a class="button" href="../FixMyCity/index.php?action=auth">Sign in to rent &rarr;</a>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div id="no-match" class="panel empty-state" style="display:none;margin-top:18px"><strong>No matching rides found</strong>Try changing your search or filters.</div>

      <p class="notice">Select a rental period from 1 to 30 days. Your return deadline and live countdown will appear under My rented vehicles. Prices are per day in TND.</p>
      </section>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <a class="brand brand-small" href="../services.php"><img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi" style="width:28px;height:28px">MyBledi</a>
      <p><?= date('Y') ?></p>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
  <script>
    (() => {
      const cards = Array.from(document.querySelectorAll('.vehicle-card'));
      const search = document.getElementById('search');
      const shopFilter = document.getElementById('shop-filter');
      const type = document.getElementById('type');
      const price = document.getElementById('price');
      const sort = document.getElementById('sort');
      const count = document.getElementById('count');
      const noMatch = document.getElementById('no-match');
      const storeData = JSON.parse(document.getElementById('store-map-data').textContent || '[]');
      const vehicleSelection = document.getElementById('vehicle-selection');
      const changeStoreButton = document.getElementById('change-store');
      let selectedStore = '';
      function chooseStore(name, scroll) {
        selectedStore = name.toLowerCase();
        document.getElementById('selected-store-name').textContent = name;
        for (const option of shopFilter.options) {
          if (option.value === selectedStore) { shopFilter.value = selectedStore; break; }
        }
        changeStoreButton.style.display = '';
        show();
        if (scroll !== false) vehicleSelection.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
      function showAllShops() {
        selectedStore = '';
        shopFilter.value = '';
        document.getElementById('selected-store-name').textContent = 'All shops';
        changeStoreButton.style.display = 'none';
        show();
      }
      const storeChoices = document.getElementById('store-choices');
      storeData.forEach(store => {
        const button = document.createElement('button');
        button.type = 'button'; button.className = 'store-choice';
        button.textContent = `${store.name} · ${store.available} available`;
        button.addEventListener('click', () => chooseStore(store.name));
        storeChoices.appendChild(button);
      });
      const storeMapNote = document.getElementById('store-map-note');
      if (!window.L) {
        storeMapNote.textContent = 'Map unavailable. Select a store from the location list below.';
      } else {
        const storeMap = L.map('store-map', { scrollWheelZoom: false }).setView([35.4, 9.8], 6);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' }).addTo(storeMap);
        const hasCoordinates = store => store.lat !== null && store.lng !== null && Number.isFinite(Number(store.lat)) && Number.isFinite(Number(store.lng));
        const markers = [], unmapped = storeData.filter(store => !hasCoordinates(store));
        storeData.filter(hasCoordinates).forEach(store => {
          const marker = L.circleMarker([Number(store.lat), Number(store.lng)], { radius: 9, color: '#10394f', weight: 2, fillColor: '#c4a555', fillOpacity: .96 }).addTo(storeMap);
          const popup = document.createElement('div');
          const title = document.createElement('strong'); title.textContent = store.name; popup.appendChild(title);
          const available = document.createElement('div'); available.textContent = `${store.available} vehicles available`; popup.appendChild(available);
          const select = document.createElement('button'); select.type = 'button'; select.className = 'button'; select.textContent = 'Choose this store'; select.addEventListener('click', () => chooseStore(store.name)); popup.appendChild(select);
          marker.bindPopup(popup); marker.on('click', () => chooseStore(store.name)); markers.push(marker);
        });
        if (markers.length > 1) storeMap.fitBounds(L.featureGroup(markers).getBounds().pad(.18));
        else if (markers.length === 1) storeMap.setView(markers[0].getLatLng(), 11);
        storeMapNote.textContent = !storeData.length ? 'There are no stores with available vehicles right now.' : (unmapped.length ? `${unmapped.length} store(s) need coordinates; choose them from the location list below.` : 'Select a pin to see the vehicles available at that store.');
      }
      function show() {
        const q = search.value.toLowerCase().trim();
        const t = type.value;
        const max = Number(price.value) || Infinity;
        const visible = cards.filter(card => {
          const hay = card.dataset.name + ' ' + card.dataset.type.toLowerCase() + ' ' + card.dataset.location + ' ' + card.dataset.details;
          const ok = (!selectedStore || card.dataset.location === selectedStore) && (!q || hay.includes(q)) && (!t || card.dataset.type === t) && Number(card.dataset.price) <= max;
          card.style.display = ok ? '' : 'none';
          return ok;
        });
        const list = visible.sort((a, b) => {
          if (sort.value === 'low') return Number(a.dataset.price) - Number(b.dataset.price);
          if (sort.value === 'high') return Number(b.dataset.price) - Number(a.dataset.price);
          if (sort.value === 'name') return a.dataset.name.localeCompare(b.dataset.name);
          return Number(b.dataset.id) - Number(a.dataset.id);
        });
        const grid = document.getElementById('cards');
        list.forEach(card => grid.appendChild(card));
        count.textContent = visible.length + ' ' + (visible.length === 1 ? 'ride' : 'rides');
        noMatch.style.display = cards.length > 0 && visible.length === 0 ? '' : 'none';
      }
      [search, type, price, sort].forEach(el => el.addEventListener('input', show));
      shopFilter.addEventListener('change', () => {
        if (shopFilter.value === '') showAllShops();
        else chooseStore(shopFilter.options[shopFilter.selectedIndex].text, false);
      });
      document.getElementById('reset').addEventListener('click', () => { search.value = ''; type.value = ''; price.value = ''; sort.value = 'newest'; showAllShops(); });
      changeStoreButton.addEventListener('click', () => { showAllShops(); document.getElementById('store-locator').scrollIntoView({ behavior: 'smooth' }); });
      function updateRentalTimers() {
        document.querySelectorAll('.rental-timer').forEach(timer => {
          const remaining = Number(timer.dataset.due) - Date.now();
          if (remaining <= 0) { timer.textContent = 'Return overdue'; timer.classList.add('overdue'); return; }
          const days = Math.floor(remaining / 86400000);
          const hours = Math.floor((remaining % 86400000) / 3600000);
          const minutes = Math.floor((remaining % 3600000) / 60000);
          const seconds = Math.floor((remaining % 60000) / 1000);
          timer.textContent = `${days}d ${hours}h ${minutes}m ${seconds}s remaining`;
        });
      }
      updateRentalTimers();
      window.setInterval(updateRentalTimers, 1000);
      show();
    })();
  </script>
</body>
</html>







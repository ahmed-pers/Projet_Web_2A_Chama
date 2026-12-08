<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Transport | City Services</title>
  <link rel="stylesheet" href="../transport/assets/css/transport.css">
</head>
<body class="friendly-transport">
  <div class="app-shell">
    <aside class="sidebar">
      <a class="brand" href="../services.php"><span class="brand-mark">&#9670;</span> City Services</a>
      <div>
        <div class="nav-label">Transport</div>
        <nav class="side-nav">
          <a href="transport.php" aria-current="page">Browse vehicles</a>
          <a href="../backoffice/transport.php">Manage vehicles</a>
          <a href="../services.php">All services</a>
        </nav>
      </div>
      <div class="sidebar-note"><strong>Here to help you get moving</strong>Pick a ride that suits your day and your budget.</div>
    </aside>

    <main class="workspace">
      <div class="topbar">
        <span class="breadcrumb">City Services / Transport</span>
        <a class="topbar-label" href="../backoffice/transport.php">Open vehicle admin &rarr;</a>
      </div>

      <section class="hero">
        <span class="eyebrow">Let&rsquo;s get you moving</span>
        <h1>Where would you like to go?</h1>
        <p>Find a comfy car, a nimble scooter, or a bicycle for a sunny day out. Browse local rides and choose what feels right.</p>
        <div class="hero-stats">
          <div class="hero-stat"><strong id="total"><?= count($vehicles) ?></strong>friendly rides</div>
          <div class="hero-stat"><strong>6</strong>vehicle types</div>
          <div class="hero-stat"><strong>TND</strong>local pricing</div>
        </div>
      </section>

      <section class="panel filter-panel">
        <div class="filter-grid">
          <div class="field search-field">
            <label for="search">What are you looking for?</label>
            <input id="search" type="search" placeholder="Name, location or details">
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
          <select id="sort" style="border:0;background:transparent;color:#b8872f;font-weight:700">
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
              $mailSubject = rawurlencode('Rental enquiry: ' . $name);
              $mailBody = rawurlencode('Hello, I am interested in renting the ' . $name . ' in ' . $location . '. Please let me know about availability.');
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
                  <a class="button" href="mailto:?subject=<?= $mailSubject ?>&amp;body=<?= $mailBody ?>">Ask about this ride &rarr;</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div id="no-match" class="panel empty-state" style="display:none;margin-top:18px"><strong>No matching rides found</strong>Try changing your search or filters.</div>

      <p class="notice">Found a favorite? Send a quick message to ask about dates and pickup. Prices are per day in TND.</p>
    </main>
  </div>

  <script>
    (() => {
      const cards = Array.from(document.querySelectorAll('.vehicle-card'));
      const search = document.getElementById('search');
      const type = document.getElementById('type');
      const price = document.getElementById('price');
      const sort = document.getElementById('sort');
      const count = document.getElementById('count');
      const noMatch = document.getElementById('no-match');
      function show() {
        const q = search.value.toLowerCase().trim();
        const t = type.value;
        const max = Number(price.value) || Infinity;
        const visible = cards.filter(card => {
          const hay = card.dataset.name + ' ' + card.dataset.type.toLowerCase() + ' ' + card.dataset.location + ' ' + card.dataset.details;
          const ok = (!q || hay.includes(q)) && (!t || card.dataset.type === t) && Number(card.dataset.price) <= max;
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
      document.getElementById('reset').addEventListener('click', () => { search.value = ''; type.value = ''; price.value = ''; sort.value = 'newest'; show(); });
      show();
    })();
  </script>
</body>
</html>




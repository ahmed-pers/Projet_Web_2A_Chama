<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/RendezVousModel.php';

$office = 'back';
$pageTitle = 'Home';
$activePage = 'home';

$apptToday = '—';
$pending = '—';
try {
    $pdo = Database::getConnection();
    $rdv = new RendezVousModel($pdo);
    $apptToday = $rdv->countToday();
    $pending = $rdv->countPending();
} catch (Throwable $e) {
    // DB not configured yet: keep the placeholders
}

// ----- VIEW PART -----
include __DIR__ . '/../partials/header.php';
?>

<div class="hero">
  <div>
    <span class="eyebrow">MYBLEDI &middot; SMART VET ADMIN</span>
    <h1>Manage every part <br><span class="accent">of Smart Vet.</span></h1>
    <p class="lead">Veterinarians, animals, appointments, adoptions, stores and support messages, all in one place.</p>
    <div class="actions">
      <a class="btn btn-light" href="appointments.php">Go to appointments</a>
      <a class="btn btn-outline" href="../frontoffice/home.php">Open the front office</a>
    </div>
  </div>
  <div class="hero-visual">
    <div class="hero-card">
      <div>
        <div class="icon">🗂️</div>
        <div class="label">BACK OFFICE</div>
      </div>
    </div>
    <span class="chip a">👥 6 tables</span>
    <span class="chip b">✏️ Edit &amp; delete</span>
    <span class="chip c">🔎 Filters</span>
  </div>
</div>

<div class="stat-row">
  <div class="stat-card"><div class="value"><?= htmlspecialchars((string) $apptToday) ?></div><div class="label">Appointments today</div></div>
  <div class="stat-card"><div class="value"><?= htmlspecialchars((string) $pending) ?></div><div class="label">Pending requests</div></div>
  <div class="stat-card"><div class="value">&mdash;</div><div class="label">Open support messages</div></div>
</div>
<p class="stat-note">"Open support messages" is not wired to the database yet (support tickets are next on the list).</p>

<!-- links to go to each table -->
<p>
  <a href="#vets">Veterinarians</a> |
  <a href="#pets">Pets</a> |
  <a href="#appointments">Appointments</a> |
  <a href="#adoptions">Adoptions</a> |
  <a href="#stores">Stores</a> |
  <a href="#tickets">Support messages</a>
</p>

<!-- veterinarians: this part now really works, it's a PHP page with a database -->
<section id="vets">
  <h3>Veterinarians</h3>
  <p>There is no separate "users" table in Smart Vet: pet owners just type their name when they add a pet, so the only account-like table the admin manages here is the list of veterinarians.</p>
  <p><a class="btn btn-light" href="vets.php">Open "Veterinarians" &rarr;</a></p>
</section>

<hr>

<!-- pets: this part now really works, it's a PHP page with a database -->
<section id="pets">
  <h3>Pets</h3>
  <p>Every pet registered by every owner, with edit and delete.</p>
  <p><a class="btn btn-light" href="pets.php">Open "Pets" &rarr;</a></p>
</section>

<hr>

<!-- appointments: this part now really works, it's a PHP page with a database -->
<section id="appointments">
  <h3>Appointments</h3>
  <p>Every appointment, joined with its pet and its veterinarian, with edit and delete.</p>
  <p><a class="btn btn-light" href="appointments.php">Open "Appointments" &rarr;</a></p>
</section>

<hr>

<!-- adoptions: not built yet, kept as a placeholder -->
<section id="adoptions">
  <h3>Adoptions</h3>
  <form method="get" action="">
    Search: <input type="search" name="q">
    Status:
    <select name="status">
      <option value="">All status</option>
      <option>available</option><option>requested</option><option>adopted</option>
    </select>
    <button type="submit">Filter</button>
  </form>
  <div class="table-wrap">
  <table>
    <tr><th>Name</th><th>Type</th><th>Breed</th><th>Age</th><th>City</th><th>Requested by</th><th>Status</th><th>Actions</th></tr>
    <tr><td colspan="8">Nothing here yet.</td></tr>
  </table>
  </div>
</section>

<hr>

<!-- stores: not built yet, kept as a placeholder -->
<section id="stores">
  <h3>Stores</h3>
  <form method="get" action="">
    Search: <input type="search" name="q">
    Category: <input type="text" name="category">
    <button type="submit">Filter</button>
  </form>
  <div class="table-wrap">
  <table>
    <tr><th>Name</th><th>Category</th><th>City</th><th>Address</th><th>Phone</th><th>Actions</th></tr>
    <tr><td colspan="6">Nothing here yet.</td></tr>
  </table>
  </div>
</section>

<hr>

<!-- support messages: not built yet, kept as a placeholder -->
<section id="tickets">
  <h3>Support messages</h3>
  <form method="get" action="">
    Search: <input type="search" name="q">
    Status:
    <select name="status">
      <option value="">All status</option>
      <option>open</option><option>closed</option>
    </select>
    <button type="submit">Filter</button>
  </form>
  <div class="table-wrap">
  <table>
    <tr><th>Date</th><th>Name</th><th>Email</th><th>Message</th><th>Status</th><th>Actions</th></tr>
    <tr><td colspan="6">Nothing here yet.</td></tr>
  </table>
  </div>
</section>

<?php include __DIR__ . '/../partials/footer.php'; ?>

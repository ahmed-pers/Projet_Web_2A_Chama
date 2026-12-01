<?php
// ----- CONTROLLER PART -----
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/VeterinaireModel.php';
require_once __DIR__ . '/../../models/RendezVousModel.php';

$office = 'front';
$pageTitle = 'Home';
$activePage = 'home';

// real numbers for the stat cards, if the database is reachable
// (try/catch so the page still shows up even before the DB is set up)
$vetCount = '—';
$apptToday = '—';
try {
    $pdo = Database::getConnection();
    $vetCount = (new VeterinaireModel($pdo))->count();
    $apptToday = (new RendezVousModel($pdo))->countToday();
} catch (Throwable $e) {
    // DB not configured yet: keep the placeholders
}

// ----- VIEW PART -----
include __DIR__ . '/../partials/header.php';
?>

<section id="home">
  <div class="hero">
    <div>
      <span class="eyebrow">MYBLEDI &middot; SMART VET</span>
      <h1>Smarter care, <br><span class="accent">for every pet.</span></h1>
      <p class="lead">Pet care in one place: your animals, veterinarians, adoption and stores.</p>
      <div class="actions">
        <a class="btn btn-light" href="#owner">I am a pet owner / adopter</a>
        <a class="btn btn-outline" href="#vet">I am a veterinarian</a>
      </div>
    </div>
    <div class="hero-visual">
      <div class="hero-card">
        <div>
          <div class="icon">🐾</div>
          <div class="label">SMART VET</div>
        </div>
      </div>
      <span class="chip a">🩺 Find a vet</span>
      <span class="chip b">🐶 Adopt a pet</span>
      <span class="chip c">🏪 Local stores</span>
    </div>
  </div>

  <div class="stat-row">
    <div class="stat-card"><div class="value"><?= htmlspecialchars((string) $vetCount) ?></div><div class="label">Veterinarians</div></div>
    <div class="stat-card"><div class="value">&mdash;</div><div class="label">Pets up for adoption</div></div>
    <div class="stat-card"><div class="value"><?= htmlspecialchars((string) $apptToday) ?></div><div class="label">Appointments today</div></div>
  </div>
  <p class="stat-note">"Pets up for adoption" is not wired to the database yet (adoption module is next on the list).</p>
</section>

<hr>

<!-- space for the pet owner / adopter -->
<section id="owner">
  <h2>Pet owner / adopter space</h2>
  <p><a class="backlink" href="#home">&larr; Back: change role</a></p>

  <section id="my-pets">
    <h3>1. My pets</h3>
    <p>Add your animals and keep their information up to date.</p>
    <p><a class="btn btn-light" href="pets.php">Open "My pets" &rarr;</a></p>
  </section>

  <!-- adopt a pet: not built yet, kept as a placeholder -->
  <section id="adopt">
    <h3>2. Adopt a pet</h3>
    <form method="get" action="">
      Search: <input type="search" name="q">
      Type:
      <select name="type">
        <option value="">All types</option>
        <option>Dog</option><option>Cat</option><option>Bird</option>
        <option>Rabbit</option><option>Reptile</option><option>Other</option>
      </select>
      City:
      <select name="city">
        <option value="">All cities</option>
        <option>Tunis</option><option>Ariana</option><option>Sfax</option>
        <option>Sousse</option><option>Nabeul</option><option>Bizerte</option>
        <option>Monastir</option><option>Gabes</option>
      </select>
      <button type="submit">Filter</button>
    </form>
    <div class="table-wrap">
    <table>
      <tr><th>Name</th><th>Type</th><th>Breed</th><th>Age</th><th>City</th><th>Description</th><th>Action</th></tr>
      <tr><td colspan="7">Nothing here yet.</td></tr>
    </table>
    </div>
  </section>

  <!-- find a veterinarian: not built yet, kept as a placeholder -->
  <section id="vets">
    <h3>3. Find a veterinarian</h3>
    <form method="get" action="">
      Search: <input type="search" name="q">
      City:
      <select name="city">
        <option value="">All cities</option>
        <option>Tunis</option><option>Ariana</option><option>Sfax</option>
        <option>Sousse</option><option>Nabeul</option><option>Bizerte</option>
        <option>Monastir</option><option>Gabes</option>
      </select>
      Specialty:
      <select name="specialty">
        <option value="">All specialties</option>
        <option>Small animals</option><option>Surgery</option><option>Exotic pets</option>
        <option>Dermatology</option><option>Cardiology</option><option>Dentistry</option>
        <option>Large animals</option>
      </select>
      <button type="submit">Filter</button>
    </form>
    <div class="table-wrap">
    <table>
      <tr><th>Name</th><th>City</th><th>Specialty</th><th>Phone</th><th>Action</th></tr>
      <tr><td colspan="5">Nothing here yet.</td></tr>
    </table>
    </div>
  </section>

  <!-- stores: not built yet, kept as a placeholder -->
  <section id="stores">
    <h3>4. Stores</h3>
    <form method="get" action="">
      Search: <input type="search" name="q">
      City:
      <select name="city">
        <option value="">All cities</option>
        <option>Tunis</option><option>Ariana</option><option>Sfax</option>
        <option>Sousse</option><option>Nabeul</option><option>Bizerte</option>
        <option>Monastir</option><option>Gabes</option>
      </select>
      Category: <input type="text" name="category">
      <button type="submit">Filter</button>
    </form>
    <div class="table-wrap">
    <table>
      <tr><th>Name</th><th>Category</th><th>City</th><th>Address</th><th>Phone</th></tr>
      <tr><td colspan="5">Nothing here yet.</td></tr>
    </table>
    </div>
  </section>

  <section id="owner-appointments">
    <h3>5. My appointments</h3>
    <p>Book an appointment with a veterinarian for one of your pets, or check your existing ones.</p>
    <p><a class="btn btn-light" href="appointments.php">Open "Appointments" &rarr;</a></p>
  </section>
</section>

<hr>

<!-- space for the veterinarian -->
<section id="vet">
  <h2>Veterinarian space</h2>
  <p><a class="backlink" href="#home">&larr; Back: change role</a></p>

  <!-- patients: not built yet, kept as a placeholder -->
  <section id="patients">
    <h3>1. My patients</h3>
    <form method="get" action="">
      Search pet or owner: <input type="search" name="q">
      Type:
      <select name="type">
        <option value="">All types</option>
        <option>Dog</option><option>Cat</option><option>Bird</option>
        <option>Rabbit</option><option>Reptile</option><option>Other</option>
      </select>
      <button type="submit">Filter</button>
    </form>
    <div class="table-wrap">
    <table>
      <tr><th>Animal</th><th>Type</th><th>Breed</th><th>Age</th><th>Owner</th><th>Phone</th><th>Action</th></tr>
      <tr><td colspan="7">Nothing here yet.</td></tr>
    </table>
    </div>
  </section>

  <section id="vet-appointments">
    <h3>2. My appointments</h3>
    <p>See and organize every appointment booked with the clinic.</p>
    <p><a class="btn btn-light" href="appointments.php">Open "Appointments" &rarr;</a></p>
  </section>
</section>

<hr>

<!-- support: email, questions and a contact form -->
<section id="support">
  <h2>Support</h2>
  <p>Email: <a href="mailto:support@smartvet.tn">support@smartvet.tn</a></p>
  <h3>Questions</h3>
  <details>
    <summary>How do I book a veterinarian?</summary>
    <p>Open "Find a veterinarian", choose a city and a specialty, then book.</p>
  </details>
  <details>
    <summary>How do I add my pet?</summary>
    <p>Go to "My pets" and open "Add an animal".</p>
  </details>
  <details>
    <summary>How does adoption work?</summary>
    <p>Open "Adopt a pet", choose an animal and send a request.</p>
  </details>
  <details>
    <summary>I am a veterinarian, where are my patients?</summary>
    <p>Open the veterinarian space, part "My patients".</p>
  </details>
  <h3>Write to us</h3>
  <form method="post" action="mailto:support@smartvet.tn" enctype="text/plain">
    Name: <input type="text" name="name" required><br>
    Email: <input type="email" name="email" required><br>
    Message:<br>
    <textarea name="message" rows="3" cols="40"></textarea><br>
    <button type="submit">Send</button>
  </form>
</section>

<?php include __DIR__ . '/../partials/footer.php'; ?>

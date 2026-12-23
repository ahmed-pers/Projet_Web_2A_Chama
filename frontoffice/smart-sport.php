<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$loggedIn = !empty($_SESSION['user_id']);
$username = (string) ($_SESSION['username'] ?? '');
$firstName = trim(explode(' ', $username)[0]);

$loginUrl = '../FixMyCity/index.php?action=auth&next=' . rawurlencode('/Projet_Web_2A_Chama/frontoffice/smart-sport.php');
$logoutUrl = '../FixMyCity/index.php?action=logout';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function selectedIf(string $current, string $option): string
{
    return $current === $option ? ' selected' : '';
}

$SPORTS = ['Football', 'Basketball', 'Volleyball', 'Handball', 'Tennis'];
$STADIUMS = ['Municipal Stadium', 'Smart City Sports Hall', 'Green Court Arena', 'Ace Tennis Club'];
$SLOTS = [
    '09:00-10:00 (Football)' => 'Football',
    '10:00-11:00 (Tennis)' => 'Tennis',
    '17:00-18:00 (Volleyball)' => 'Volleyball',
    '19:00-20:30 (Handball)' => 'Handball',
];
$matches = [
    ['key' => 'football_thu', 'sport' => 'Football', 'stadium' => 'Municipal Stadium', 'date' => 'Thu 19 Nov 2026', 'time' => '09:00-10:00', 'players' => '8/12', 'status' => 'OPEN'],
    ['key' => 'basketball_wed', 'sport' => 'Basketball', 'stadium' => 'Smart City Sports Hall', 'date' => 'Wed 18 Nov 2026', 'time' => '18:00-19:30', 'players' => '6/6', 'status' => 'FULL'],
    ['key' => 'tennis_thu', 'sport' => 'Tennis', 'stadium' => 'Ace Tennis Club', 'date' => 'Thu 19 Nov 2026', 'time' => '10:00-11:00', 'players' => '1/4', 'status' => 'OPEN'],
    ['key' => 'volleyball_fri', 'sport' => 'Volleyball', 'stadium' => 'Green Court Arena', 'date' => 'Fri 20 Nov 2026', 'time' => '17:00-18:00', 'players' => '3/12', 'status' => 'OPEN'],
    ['key' => 'handball_sat', 'sport' => 'Handball', 'stadium' => 'Smart City Sports Hall', 'date' => 'Sat 21 Nov 2026', 'time' => '19:00-20:30', 'players' => '2/14', 'status' => 'OPEN'],
];

$action = (string) ($_POST['action'] ?? $_GET['action'] ?? '');
$notice = '';
$noticeType = 'info';
$bookingError = '';
$bookingOld = ['sport' => '', 'stadium' => '', 'date' => '', 'slot' => ''];

// Actions are public to browse, but every action requires an account.
if ($action !== '' && !$loggedIn) {
    header('Location: ' . $loginUrl);
    exit;
}

if ($loggedIn) {
    if (!isset($_SESSION['sport_participations']) || !is_array($_SESSION['sport_participations'])) {
        $_SESSION['sport_participations'] = [];
    }

    if ($action === 'join' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $key = preg_replace('/[^a-z0-9_-]/i', '', (string) ($_POST['match'] ?? '')) ?: '';
        $match = null;
        foreach ($matches as $candidate) {
            if ($candidate['key'] === $key) {
                $match = $candidate;
                break;
            }
        }
        if ($match === null || $match['status'] === 'FULL') {
            http_response_code(422);
            $notice = 'This match is not available to join.';
            $noticeType = 'error';
        } else {
            // Use the authoritative match details, never client-submitted hidden fields.
            $_SESSION['sport_participations'][$match['key']] = [
                'sport'   => $match['sport'],
                'stadium' => $match['stadium'],
                'date'    => $match['date'],
                'time'    => $match['time'],
            ];
            header('Location: smart-sport.php?joined=1#my-participations');
            exit;
        }
    } elseif ($action === 'book' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $bookingOld = [
            'sport'   => trim((string) ($_POST['sport'] ?? '')),
            'stadium' => trim((string) ($_POST['stadium'] ?? '')),
            'date'    => trim((string) ($_POST['date'] ?? '')),
            'slot'    => trim((string) ($_POST['slot'] ?? '')),
        ];
        $sport = $bookingOld['sport'];
        $stadium = $bookingOld['stadium'];
        $date = $bookingOld['date'];
        $slot = $bookingOld['slot'];
        $dateParts = explode('-', $date);
        $validDate = count($dateParts) === 3 && checkdate((int) $dateParts[1], (int) $dateParts[2], (int) $dateParts[0]);

        if (!in_array($sport, $SPORTS, true)) {
            $bookingError = 'Choose a sport from the list.';
        } elseif (!in_array($stadium, $STADIUMS, true)) {
            $bookingError = 'Choose a stadium from the list.';
        } elseif (!$validDate || $date < date('Y-m-d')) {
            $bookingError = 'Enter a valid date (today or later).';
        } elseif (!isset($SLOTS[$slot])) {
            $bookingError = 'Choose an available time slot from the list.';
        } elseif ($SLOTS[$slot] !== $sport) {
            $bookingError = 'Choose a time slot that matches the selected sport.';
        }

        if ($bookingError !== '') {
            http_response_code(422);
            $notice = $bookingError;
            $noticeType = 'error';
        } else {
            $time = explode(' ', $slot)[0];
            $_SESSION['sport_participations']['book_' . md5($sport . $stadium . $date . $slot . $loggedIn)] = [
                'sport'   => $sport,
                'stadium' => $stadium,
                'date'    => $date,
                'time'    => $time,
            ];
            header('Location: smart-sport.php?booked=1#my-participations');
            exit;
        }
    } elseif ($action === 'cancel' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $key = preg_replace('/[^a-z0-9_-]/i', '', (string) ($_POST['key'] ?? '')) ?: '';
        if ($key !== '') {
            unset($_SESSION['sport_participations'][$key]);
            header('Location: smart-sport.php?cancelled=1#my-participations');
            exit;
        }
    }

    if (isset($_GET['joined'])) {
        $notice = 'You joined the match. See it in My participations.';
    } elseif (isset($_GET['booked'])) {
        $notice = 'Your slot is booked. See it in My participations.';
    } elseif (isset($_GET['cancelled'])) {
        $notice = 'Your participation has been cancelled.';
    }
}

/** Renders an action as a direct login link (logged out) or a protected POST form (logged in). */
function actionControl(string $label, string $class, array $fields, string $loginUrl): string
{
    if (!isset($GLOBALS['loggedIn']) || !$GLOBALS['loggedIn']) {
        return '<a class="' . e($class) . '" href="' . e($loginUrl) . '">' . e($label) . '</a>';
    }
    $html = '<form class="inline-action" method="post" action="smart-sport.php">';
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e((string) $name) . '" value="' . e((string) $value) . '">';
    }
    $html .= '<button class="' . e($class) . '" type="submit">' . e($label) . '</button></form>';
    return $html;
}

$participations = $loggedIn ? $_SESSION['sport_participations'] : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Smart Sport - MyBledi</title>
  <link rel="stylesheet" href="../smart-queue/assets/css/style.css?v=15">
  <style>
    .sport-meta{display:flex;gap:16px;flex-wrap:wrap;margin-top:18px}
    .sport-meta span{padding:6px 10px;border-radius:999px;background:rgba(255,255,255,.12);color:var(--accent-soft);font-size:.8rem;font-weight:700}
    .table-wrap{overflow:auto}
    .simple-table{width:100%;min-width:700px;border-collapse:collapse;font-size:.9rem;background:var(--surface)}
    .simple-table th{padding:11px 16px;background:var(--paper);border-bottom:1px solid var(--line);color:var(--muted);font-size:.68rem;font-weight:700;letter-spacing:.08em;text-align:left;text-transform:uppercase}
    .simple-table td{padding:12px 16px;border-bottom:1px solid var(--line);vertical-align:middle}
    .simple-table tr:hover td{background:var(--subtle)}
    .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
    .form-grid .full{grid-column:1/-1}
    .inline-action{display:inline;margin:0}
    .inline-action .btn{cursor:pointer}
    .sport-gate{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:22px;padding:14px 18px;border:1px solid var(--gold-line);border-left:3px solid var(--gold);border-radius:12px;background:var(--gold-soft);color:var(--gold-ink);font-size:.9rem;font-weight:600}
    .sport-gate .btn{flex:0 0 auto}
    .locked-box{padding:28px;text-align:center;color:var(--muted)}
    .locked-box h3{color:var(--ink);margin-bottom:6px}
    .locked-box p{margin-bottom:16px}
    @media(max-width:700px){.form-grid{grid-template-columns:1fr}.form-grid .full{grid-column:auto}}
  </style>
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../services.php">
        <img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi">
        MyBledi
      </a>
      <nav class="main-nav">
        <a href="#home">Home</a>
        <a href="#sports">Sports</a>
        <a href="#stadiums">Stadiums</a>
        <a href="#matches">Matches</a>
        <a href="<?= $loggedIn ? '#my-participations' : e($loginUrl) ?>">My participations</a>
        <details class="services-menu">
          <summary>Other services</summary>
          <div class="services-menu-list">
            <a href="../FixMyCity/index.php?action=report_form">FixMyCity</a>
            <a href="../lost-and-found/index.php?action=dashboard">Lost &amp; Found</a>
            <a href="../smart-queue/index.php">Smart Queue</a>
            <a href="../smart-vet/frontoffice/smart-vet.php">Smart Vet</a>
            <a href="transport.php">Transport</a>
            <a href="../services.php">All services</a>
          </div>
        </details>
        <?php if ($loggedIn): ?>
          <span class="nav-user-name">Hi, <?= e($firstName) ?></span>
          <a class="nav-logout" href="<?= e($logoutUrl) ?>">Log out</a>
          <a class="nav-cta" href="#booking">Book a slot</a>
        <?php else: ?>
          <a class="nav-cta" href="<?= e($loginUrl) ?>">Log in</a>
        <?php endif; ?>
      </nav>
      <?php $toolsBase = '../'; include dirname(__DIR__) . '/assets/partials/header-tools.php'; ?>
    </div>
  </header>

  <main class="container page">
    <?php if ($notice !== ''): ?>
      <p class="alert alert-<?= e($noticeType) ?>" role="<?= $noticeType === 'error' ? 'alert' : 'status' ?>"><?= e($notice) ?></p>
    <?php endif; ?>

    <?php if (!$loggedIn): ?>
      <div class="sport-gate">
        <span>Browse sports, stadiums and matches freely. Sign in to join a match or book a slot.</span>
        <a class="btn btn-primary btn-sm" href="<?= e($loginUrl) ?>">Log in</a>
      </div>
    <?php endif; ?>

    <section class="hero" id="home">
      <div class="hero-copy">
        <span class="eyebrow">CITY SPORTS</span>
        <h1>Find a sport.<br><span>Play together.</span></h1>
        <p class="hero-sub">No team? No problem. Pick a sport, choose a time slot, and join a match with other people from your city.</p>
        <div class="hero-actions">
          <a class="btn btn-primary btn-lg" href="#matches">Discover matches</a>
          <a class="btn btn-ghost btn-lg" href="<?= $loggedIn ? '#booking' : e($loginUrl) ?>">Book a slot</a>
        </div>
        <p class="hero-note">Simple, local, and open to everyone.</p>
      </div>

      <aside class="live-panel">
        <div class="live-head">
          <span class="live-dot"></span>
          FEATURED MATCHES
          <span class="live-date">This week</span>
        </div>
        <ul class="live-list">
          <li>
            <div><p class="live-name">Football Match</p><p class="live-meta">Thu 09:00-10:00 · Municipal Stadium</p></div>
            <div class="live-side"><span class="live-code">4</span><span>places left</span></div>
          </li>
          <li>
            <div><p class="live-name">Volleyball Match</p><p class="live-meta">Fri 17:00-18:00 · Green Court Arena</p></div>
            <div class="live-side"><span class="live-code">9</span><span>places left</span></div>
          </li>
          <li>
            <div><p class="live-name">Tennis Match</p><p class="live-meta">Thu 10:00-11:00 · Ace Tennis Club</p></div>
            <div class="live-side"><span class="live-code">3</span><span>places left</span></div>
          </li>
        </ul>
        <p class="live-foot">Choose a match and join in one click.</p>
      </aside>
    </section>

    <section class="block" id="sports">
      <div class="block-head">
        <h2>Available sports</h2>
        <p>Pick a sport and find an open match.</p>
      </div>
      <div class="service-list">
        <article class="service-row"><span class="service-prefix">FB</span><div class="service-main"><h3>Football</h3><p>Team matches at local stadiums.</p></div><a class="btn btn-outline btn-sm" href="#matches">Select</a></article>
        <article class="service-row"><span class="service-prefix">BK</span><div class="service-main"><h3>Basketball</h3><p>Indoor and outdoor games.</p></div><a class="btn btn-outline btn-sm" href="#matches">Select</a></article>
        <article class="service-row"><span class="service-prefix">VB</span><div class="service-main"><h3>Volleyball</h3><p>Casual and competitive sessions.</p></div><a class="btn btn-outline btn-sm" href="#matches">Select</a></article>
        <article class="service-row"><span class="service-prefix">HB</span><div class="service-main"><h3>Handball</h3><p>Fast team play, open slots.</p></div><a class="btn btn-outline btn-sm" href="#matches">Select</a></article>
        <article class="service-row"><span class="service-prefix">TN</span><div class="service-main"><h3>Tennis</h3><p>Book a court and find players.</p></div><a class="btn btn-outline btn-sm" href="#matches">Select</a></article>
      </div>
    </section>

    <section class="block" id="stadiums">
      <div class="block-head">
        <h2>Stadiums</h2>
        <p>Places where you can play.</p>
      </div>
      <div class="panel">
        <div class="table-wrap">
          <table class="simple-table">
            <thead><tr><th>Stadium</th><th>Address</th><th>Sport facilities</th><th>Capacity</th><th>Availability</th></tr></thead>
            <tbody>
              <tr><td>Municipal Stadium</td><td>Avenue de la Republique, Manouba</td><td>Football</td><td>500</td><td>Available</td></tr>
              <tr><td>Smart City Sports Hall</td><td>Rue de l'Innovation, Douar Hicher</td><td>Basketball, Handball, Volleyball</td><td>300</td><td>Available</td></tr>
              <tr><td>Green Court Arena</td><td>Parc Urbain, Manouba</td><td>Volleyball</td><td>150</td><td>Available</td></tr>
              <tr><td>Ace Tennis Club</td><td>Rue des Jasmins, Tunis</td><td>Tennis</td><td>40</td><td>Available</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <section class="block" id="matches">
      <div class="block-head">
        <h2>Matches</h2>
        <p>Find an open match and join.</p>
      </div>
      <div class="panel">
        <div class="table-wrap">
          <table class="simple-table">
            <thead><tr><th>Sport</th><th>Stadium</th><th>Date</th><th>Time</th><th>Players</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($matches as $m): ?>
                <tr>
                  <td><?= e($m['sport']) ?></td>
                  <td><?= e($m['stadium']) ?></td>
                  <td><?= e($m['date']) ?></td>
                  <td><?= e($m['time']) ?></td>
                  <td><?= e($m['players']) ?></td>
                  <td><span class="badge badge-<?= strtolower($m['status']) ?>"><?= e($m['status']) ?></span></td>
                  <td>
                    <?php if ($m['status'] === 'FULL'): ?>
                      <button class="btn btn-sm btn-ghost" type="button" disabled>Full</button>
                    <?php else: ?>
                      <?= actionControl('Join', 'btn btn-sm btn-outline', [
                          'action'  => 'join',
                          'match'   => $m['key'],
                          'sport'   => $m['sport'],
                          'stadium' => $m['stadium'],
                          'date'    => $m['date'],
                          'time'    => $m['time'],
                      ], $loginUrl) ?>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <section class="block" id="booking">
      <div class="block-head">
        <h2>Book a slot</h2>
        <p>Choose your sport, stadium, and time.</p>
      </div>
      <div class="card form-wrap">
        <form class="form" method="post" action="smart-sport.php">
          <input type="hidden" name="action" value="book">
          <?php if ($bookingError !== ''): ?><p class="alert alert-error" role="alert"><?= e($bookingError) ?></p><?php endif; ?>
          <div class="form-grid">
            <div class="field"><label for="sport">Sport</label><select id="sport" name="sport" required><option value="">Choose a sport</option><?php foreach ($SPORTS as $sportOption): ?><option<?= selectedIf($bookingOld['sport'], $sportOption) ?>><?= e($sportOption) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="stadium">Stadium</label><select id="stadium" name="stadium" required><option value="">Choose a stadium</option><?php foreach ($STADIUMS as $stadiumOption): ?><option<?= selectedIf($bookingOld['stadium'], $stadiumOption) ?>><?= e($stadiumOption) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="date">Date</label><input id="date" type="date" name="date" value="<?= e($bookingOld['date']) ?>" required></div>
            <div class="field"><label for="slot">Available time slot</label><select id="slot" name="slot" required><option value="">Choose a time slot</option><?php foreach (array_keys($SLOTS) as $slotOption): ?><option<?= selectedIf($bookingOld['slot'], $slotOption) ?>><?= e($slotOption) ?></option><?php endforeach; ?></select></div>
          </div>
          <?php if ($loggedIn): ?>
            <button class="btn btn-primary" type="submit">Join this match</button>
            <p class="form-note">Confirmation will be shown after registration.</p>
          <?php else: ?>
            <a class="btn btn-primary" href="<?= e($loginUrl) ?>">Log in to book a slot</a>
            <p class="form-note">A MyBledi account is required to book a slot.</p>
          <?php endif; ?>
        </form>
      </div>
    </section>

    <section class="block" id="my-participations">
      <div class="block-head">
        <h2>My participations</h2>
        <p>Your upcoming and previous matches.</p>
      </div>
      <?php if (!$loggedIn): ?>
        <div class="panel locked-box">
          <h3>Sign in to see your participations</h3>
          <p>Join a match or book a slot to see it here.</p>
          <a class="btn btn-primary" href="<?= e($loginUrl) ?>">Log in</a>
        </div>
      <?php else: ?>
        <div class="panel">
          <div class="panel-head"><h2>Upcoming matches</h2></div>
          <?php if (!$participations): ?>
            <div class="locked-box"><p>No participations yet. <a href="#matches">Find an open match</a> or <a href="#booking">book a slot</a>.</p></div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="simple-table">
                <thead><tr><th>Sport</th><th>Stadium</th><th>Date</th><th>Time</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($participations as $key => $p): ?>
                    <tr>
                      <td><?= e((string) $p['sport']) ?></td>
                      <td><?= e((string) $p['stadium']) ?></td>
                      <td><?= e((string) $p['date']) ?></td>
                      <td><?= e((string) $p['time']) ?></td>
                      <td><?= actionControl('Cancel', 'btn btn-sm btn-danger', ['action' => 'cancel', 'key' => (string) $key], $loginUrl) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <a class="brand brand-small" href="../services.php"><img class="brand-logo" src="../assets/img/mybledi.png" alt="MyBledi" style="width:28px;height:28px">MyBledi</a>
      <p><?= date('Y') ?></p>
    </div>
  </footer>
</body>
</html>

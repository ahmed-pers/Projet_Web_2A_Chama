<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__) . '/smart-sport/database.php';
require_once dirname(__DIR__) . '/smart-sport/SportService.php';
require_once dirname(__DIR__) . '/smart-sport/helpers.php';

$service = new SportService();
$config = $service->config();

$loggedIn = !empty($_SESSION['user_id']);
$userId = (int) ($_SESSION['user_id'] ?? 0);
$user = $loggedIn ? $service->getSharedUserById($userId) : null;
$username = (string) ($_SESSION['username'] ?? ($user['username'] ?? ''));
$firstName = trim(explode(' ', $username)[0]);
$userEmail = (string) ($user['email'] ?? '');

$frontPath = '/Projet_Web_2A_Chama/frontoffice/smart-sport.php';
$loginUrl = '../FixMyCity/index.php?action=auth&next=' . rawurlencode($frontPath);
$loginBookingUrl = '../FixMyCity/index.php?action=auth&next=' . rawurlencode($frontPath . '#booking');
$loginMyUrl = '../FixMyCity/index.php?action=auth&next=' . rawurlencode($frontPath . '#my-participations');
$logoutUrl = '../FixMyCity/index.php?action=logout';

$notice = '';
$noticeType = 'success';
$bookingErrors = [];
$bookingOld = [];

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$action = (string) ($_POST['action'] ?? '');

if ($method === 'POST' && $action !== '') {
    if (!$loggedIn) {
        header('Location: ' . $loginBookingUrl);
        exit;
    }
    if (!SmartCsrf::validate((string) ($_POST['csrf_token'] ?? ''))) {
        $notice = 'Invalid security token. Please try again.';
        $noticeType = 'error';
    } elseif ($action === 'participate') {
        $bookingOld = $_POST;
        $errors = $service->validateParticipationPayload($_POST);
        if ($errors) {
            $bookingErrors = $errors;
            $notice = 'Please correct the highlighted fields.';
            $noticeType = 'error';
        } else {
            $match = $service->findMatch((int) $_POST['id_match']);
            $stadiumId = (int) ($match['id_stadium'] ?? 0);
            if ($stadiumId <= 0) {
                $stadiumId = (int) ($_POST['id_stadium'] ?? 0);
            }
            $newId = $service->createParticipation([
                'nom' => trim((string) $_POST['nom']),
                'prenom' => trim((string) $_POST['prenom']),
                'email' => trim((string) $_POST['email']),
                'telephone' => trim((string) $_POST['telephone']),
                'sport' => (string) $match['sport'],
                'niveau' => trim((string) $_POST['niveau']),
                'id_match' => (int) $match['id_match'],
                'id_stadium' => $stadiumId,
                'id_user' => $userId,
            ]);
            header('Location: smart-sport.php?joined=' . $newId . '&email=' . rawurlencode(strtolower(trim((string) $_POST['email']))) . '#my-participations');
            exit;
        }
    } elseif ($action === 'cancel_participation') {
        $id = (int) ($_POST['id_participation'] ?? 0);
        $participation = $id > 0 ? $service->findParticipation($id) : null;
        if ($participation && ((int) $participation['id_user'] === $userId
                || ($userEmail !== '' && strtolower($participation['email']) === strtolower($userEmail)))) {
            $service->deleteParticipation($id);
            header('Location: smart-sport.php?cancelled=1#my-participations');
            exit;
        }
        $notice = 'Participation not found or you are not allowed to cancel it.';
        $noticeType = 'error';
    }
}

if (isset($_GET['joined'])) {
    $notice = 'Your participation request #' . (int) $_GET['joined'] . ' has been recorded with status Pending.';
    $noticeType = 'success';
} elseif (isset($_GET['cancelled'])) {
    $notice = 'Your participation has been cancelled.';
    $noticeType = 'success';
}

function selectedIf(string $current, string $option): string
{
    return $current === $option ? ' selected' : '';
}

/** Public action control: direct login link when logged out, CSRF-protected POST when logged in. */
function actionControl(string $label, string $class, array $fields, string $loginUrl): string
{
    if (!isset($GLOBALS['loggedIn']) || !$GLOBALS['loggedIn']) {
        return '<a class="' . e($class) . '" href="' . e($loginUrl) . '">' . e($label) . '</a>';
    }
    $html = '<form class="sport-inline-form" method="post" action="smart-sport.php">';
    $html .= SmartCsrf::inputField();
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e((string) $name) . '" value="' . e((string) $value) . '">';
    }
    $html .= '<button class="' . e($class) . '" type="submit">' . e($label) . '</button></form>';
    return $html;
}

// Filters & data
$matchFilters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'sport' => trim((string) ($_GET['sport'] ?? '')),
    'id_stadium' => trim((string) ($_GET['id_stadium'] ?? '')),
    'date_match' => trim((string) ($_GET['date_match'] ?? '')),
    'statut' => trim((string) ($_GET['statut'] ?? '')),
];
$onlyUpcoming = (string) ($_GET['historique'] ?? '') !== '1';

$stadiumFilters = [
    'q' => trim((string) ($_GET['st_q'] ?? '')),
    'gouvernorat' => trim((string) ($_GET['gouvernorat'] ?? '')),
    'ville' => trim((string) ($_GET['ville'] ?? '')),
];

$stats = $service->getStats();
$allUpcoming = $service->getMatchs([], true);
$matchs = $service->getMatchs($matchFilters, $onlyUpcoming);
$stadiums = $service->getStadiums($stadiumFilters);
$villes = $service->getDistinctVilles($stadiumFilters['gouvernorat']);
$villesMap = $service->getVillesByGouvernoratMap();

$selectedMatchId = (int) ($_GET['id'] ?? 0);
if ($selectedMatchId <= 0 && $allUpcoming !== []) {
    $selectedMatchId = (int) $allUpcoming[0]['id_match'];
}
$selectedMatch = $selectedMatchId > 0 ? $service->findMatch($selectedMatchId) : null;
$participants = $selectedMatch ? $service->getByMatchId((int) $selectedMatch['id_match'], 'acceptee') : [];
$balancedTeams = $selectedMatch ? $service->getBalancedTeams((int) $selectedMatch['id_match']) : null;

$myParticipations = $loggedIn ? $service->getParticipations(['id_user' => $userId]) : [];
$statusEmail = trim((string) ($_GET['email'] ?? ''));
$statusParticipations = $statusEmail !== '' ? $service->getParticipations(['email' => $statusEmail]) : [];

$prefixes = ['Football' => 'FB', 'Basketball' => 'BK', 'Volleyball' => 'VB', 'Handball' => 'HB', 'Tennis' => 'TN', 'Padel' => 'PD', 'Futsal' => 'FT'];
$descriptions = [
    'Football' => 'Team matches at local stadiums.',
    'Basketball' => 'Indoor and outdoor games.',
    'Volleyball' => 'Casual and competitive sessions.',
    'Handball' => 'Fast team play, open slots.',
    'Tennis' => 'Book a court and find players.',
    'Padel' => 'Racket matches with balanced pairs.',
    'Futsal' => 'Fast five-a-side games.',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Smart Sport - MyBledi</title>
  <link rel="stylesheet" href="../smart-queue/assets/css/style.css?v=15">
  <link rel="stylesheet" href="../FixMyCity/assets/vendor/leaflet/leaflet.css">
  <link rel="stylesheet" href="../smart-sport/assets/css/sport-upgrade.css">
  <script>
    (function(){try{if(localStorage.getItem('mb-theme')==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();
  </script>
  <style>
    .sport-meta{display:flex;gap:16px;flex-wrap:wrap;margin-top:18px}
    .sport-meta span{padding:6px 10px;border-radius:999px;background:rgba(255,255,255,.12);color:var(--accent-soft);font-size:.8rem;font-weight:700}
    .table-wrap{overflow:auto}
    .simple-table{width:100%;min-width:760px;border-collapse:collapse;font-size:.9rem;background:var(--surface)}
    .simple-table th{padding:11px 16px;background:var(--paper);border-bottom:1px solid var(--line);color:var(--muted);font-size:.68rem;font-weight:700;letter-spacing:.08em;text-align:left;text-transform:uppercase}
    .simple-table td{padding:12px 16px;border-bottom:1px solid var(--line);vertical-align:middle}
    .simple-table tr:hover td{background:var(--subtle)}
    .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
    .form-grid .full{grid-column:1/-1}
    .sport-gate{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:22px;padding:14px 18px;border:1px solid var(--gold-line);border-left:3px solid var(--gold);border-radius:12px;background:var(--gold-soft);color:var(--gold-ink);font-size:.9rem;font-weight:600}
    .sport-gate .btn{flex:0 0 auto}
    .locked-box{padding:28px;text-align:center;color:var(--muted)}
    .locked-box h3{color:var(--ink);margin-bottom:6px}
    .locked-box p{margin-bottom:16px}
    .inline-search{display:flex;flex-wrap:wrap;gap:10px;align-items:end}
    .inline-search .field{flex:1 1 260px}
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
        <a href="<?= $loggedIn ? '#my-participations' : e($loginMyUrl) ?>">My participations</a>
        <details class="services-menu">
          <summary>Other services</summary>
          <div class="services-menu-list">
            <a href="../FixMyCity/index.php?action=report_form">FixMyCity</a>
            <a href="../smart%20lost%20and%20found%20final%20touch/index.php?action=dashboard">Lost &amp; Found</a>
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
        <span>Browse sports, stadiums, matches and balanced teams freely. Sign in to join a match or cancel your participation.</span>
        <a class="btn btn-primary btn-sm" href="<?= e($loginBookingUrl) ?>">Log in</a>
      </div>
    <?php endif; ?>

    <section class="hero" id="home">
      <div class="hero-copy">
        <span class="eyebrow">CITY SPORTS &bull; SMART STADIUM LOCATOR</span>
        <h1>Find a sport.<br><span>Play together.</span></h1>
        <p class="hero-sub">No team? No problem. Pick a sport, locate a stadium across Tunisia, choose your level and join a match with balanced teams from your city.</p>
        <div class="hero-actions">
          <a class="btn btn-primary btn-lg" href="#matches">Discover matches</a>
          <a class="btn btn-ghost btn-lg" href="#stadiums">Smart Stadium Locator</a>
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
          <?php if ($allUpcoming === []): ?>
            <li class="live-empty"><p>No upcoming matches yet.</p></li>
          <?php else: ?>
            <?php foreach (array_slice($allUpcoming, 0, 4) as $m): ?>
              <li>
                <div>
                  <p class="live-name"><?= e($m['sport']) ?> Match</p>
                  <p class="live-meta"><?= e(sport_date((string) $m['date_match'])) ?> &middot; <?= e(sport_time((string) $m['heure_debut'])) ?> &middot; <?= e($m['nom_stadium'] ?? 'Stadium') ?></p>
                </div>
                <div class="live-side">
                  <span class="live-code<?= (int) $m['places_restantes'] === 0 ? ' is-empty' : '' ?>"><?= (int) $m['places_restantes'] ?></span>
                  <span>places left</span>
                </div>
              </li>
            <?php endforeach; ?>
          <?php endif; ?>
        </ul>
        <p class="live-foot">Choose a match and join in one click.</p>
      </aside>
    </section>

    <section class="stat-strip sport-kpis" aria-label="Smart Sport statistics">
      <article class="stat"><span>Open matches</span><strong><?= $stats['match']['a_venir'] ?></strong><small>Out of <?= $stats['match']['total'] ?> matches recorded</small></article>
      <article class="stat"><span>Validated players</span><strong><?= $stats['participation']['acceptees'] ?></strong><small><?= $stats['participation']['en_attente'] ?> pending request(s)</small></article>
      <article class="stat"><span>Stadiums</span><strong><?= $stats['stadiums'] ?></strong><small>Geo-located across Tunisia</small></article>
      <article class="stat"><span>Full matches</span><strong><?= $stats['match']['complets'] ?></strong><small>Balanced teams ready</small></article>
    </section>

    <section class="block" id="sports">
      <div class="block-head">
        <h2>Available sports</h2>
        <p>Pick a sport and find an open match.</p>
      </div>
      <div class="service-list">
        <?php foreach ($config['sports'] as $sportOption): ?>
          <article class="service-row">
            <span class="service-prefix"><?= e($prefixes[$sportOption] ?? strtoupper(substr($sportOption, 0, 2))) ?></span>
            <div class="service-main">
              <h3><?= e($sportOption) ?></h3>
              <p><?= e($descriptions[$sportOption] ?? 'Open matches and balanced teams.') ?></p>
            </div>
            <a class="btn btn-outline btn-sm" href="smart-sport.php?sport=<?= rawurlencode($sportOption) ?>#matches">Select</a>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="block" id="stadiums">
      <div class="block-head">
        <h2>Stadiums &mdash; Smart Stadium Locator</h2>
        <p>Explore geo-located stadiums across the 24 Tunisian governorates and Zarzis.</p>
      </div>
      <div class="panel">
        <form class="sport-filter-bar" method="get" action="smart-sport.php">
          <div class="field"><label for="st_q">Search</label><input id="st_q" type="text" name="st_q" value="<?= e($stadiumFilters['q']) ?>" placeholder="Name, city, address..."></div>
          <div class="field"><label for="st_gouvernorat">Governorate</label>
            <select id="st_gouvernorat" name="gouvernorat">
              <option value="">All Tunisia</option>
              <?php foreach ($config['gouvernorats'] as $govName => $coords): ?>
                <option value="<?= e($govName) ?>"<?= selectedIf($stadiumFilters['gouvernorat'], (string) $govName) ?>><?= e($govName) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label for="st_ville">City</label>
            <select id="st_ville" name="ville">
              <option value="">All cities</option>
              <?php foreach ($villes as $vName): ?>
                <option value="<?= e((string) $vName) ?>"<?= selectedIf($stadiumFilters['ville'], (string) $vName) ?>><?= e((string) $vName) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="filter-actions">
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-ghost" href="smart-sport.php#stadiums">Reset</a>
          </div>
        </form>
        <div style="padding:18px 20px 0">
          <div class="panel-head" style="padding:0 0 12px;border:0">
            <h2>Interactive map of Tunisia</h2>
            <button class="btn btn-outline btn-sm" type="button" id="resetTunisiaZoom">General Tunisia view</button>
          </div>
          <div
            id="tunisiaStadiumMap"
            class="sport-map"
            data-stadiums="<?= e(json_encode($stadiums, JSON_UNESCAPED_UNICODE)) ?>"
            data-gouvernorats="<?= e(json_encode($config['gouvernorats'], JSON_UNESCAPED_UNICODE)) ?>"
            data-villes-map="<?= e(json_encode($villesMap, JSON_UNESCAPED_UNICODE)) ?>"
            data-selected-gov="<?= e($stadiumFilters['gouvernorat']) ?>"
          ></div>
          <?php
          $mappedCount = count(array_filter($stadiums, static fn(array $st): bool => $st['latitude'] !== null && $st['longitude'] !== null));
          ?>
          <p class="sport-muted" style="font-size:.82rem;margin:10px 0 0">
            <?= $mappedCount ?> geo-located stadium(s) out of <?= count($stadiums) ?> displayed. Select a governorate or click a stadium to zoom.
          </p>
        </div>
        <div class="table-wrap" style="margin-top:14px">
          <table class="simple-table">
            <thead><tr><th>Stadium</th><th>Governorate &amp; City</th><th>Address</th><th>GPS</th><th>Capacity</th><th>Matches</th><th>Actions</th></tr></thead>
            <tbody>
              <?php if ($stadiums === []): ?>
                <tr><td colspan="7" class="sport-empty">No stadium matches these filters.</td></tr>
              <?php else: ?>
                <?php foreach ($stadiums as $st): ?>
                  <?php $hasGps = $st['latitude'] !== null && $st['longitude'] !== null; ?>
                  <tr>
                    <td><strong><?= e($st['nom_stadium']) ?></strong></td>
                    <td><?= e($st['gouvernorat'] ?? 'Tunisia') ?><span class="sport-subtext"><?= e($st['ville'] ?? '-') ?></span></td>
                    <td><?= e($st['adresse']) ?></td>
                    <td><?= $hasGps ? e((string) $st['latitude']) . ', ' . e((string) $st['longitude']) : '<span class="sport-muted">Not set</span>' ?></td>
                    <td><span class="sport-badge upcoming"><?= (int) $st['capacite'] ?> places</span></td>
                    <td><?= (int) $st['total_matchs'] ?></td>
                    <td>
                      <div class="sport-actions">
                        <a class="btn btn-sm btn-outline" href="smart-sport.php?id_stadium=<?= (int) $st['id_stadium'] ?>#matches">View matches</a>
                        <?php if ($hasGps): ?>
                          <button class="btn btn-sm btn-primary js-zoom-stadium" type="button"
                                  data-id="<?= (int) $st['id_stadium'] ?>"
                                  data-lat="<?= e((string) $st['latitude']) ?>"
                                  data-lng="<?= e((string) $st['longitude']) ?>">Zoom</button>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <section class="block" id="matches">
      <div class="block-head">
        <h2>Matches</h2>
        <p>Find an open match, check places left, and see balanced teams.</p>
      </div>
      <div class="panel">
        <form class="sport-filter-bar" method="get" action="smart-sport.php">
          <div class="field"><label for="f_q">Search</label><input id="f_q" type="text" name="q" value="<?= e($matchFilters['q']) ?>" placeholder="Sport, stadium, city..."></div>
          <div class="field"><label for="f_sport">Sport</label>
            <select id="f_sport" name="sport">
              <option value="">All sports</option>
              <?php foreach ($config['sports'] as $sp): ?>
                <option value="<?= e($sp) ?>"<?= selectedIf($matchFilters['sport'], $sp) ?>><?= e($sp) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label for="f_stadium">Stadium</label>
            <select id="f_stadium" name="id_stadium">
              <option value="">All stadiums</option>
              <?php foreach ($service->getStadiums() as $st): ?>
                <option value="<?= (int) $st['id_stadium'] ?>"<?= selectedIf($matchFilters['id_stadium'], (string) $st['id_stadium']) ?>><?= e($st['nom_stadium']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label for="f_date">Date</label><input id="f_date" type="date" name="date_match" value="<?= e($matchFilters['date_match']) ?>"></div>
          <div class="field"><label for="f_statut">Status</label>
            <select id="f_statut" name="statut">
              <option value="">All statuses</option>
              <?php foreach ($config['statuts_match'] as $k => $lbl): ?>
                <option value="<?= e((string) $k) ?>"<?= selectedIf($matchFilters['statut'], (string) $k) ?>><?= e($lbl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="filter-actions">
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-ghost" href="smart-sport.php#matches">Reset</a>
          </div>
        </form>
        <div class="table-wrap">
          <table class="simple-table">
            <thead><tr><th>Sport</th><th>Stadium</th><th>Date</th><th>Time</th><th>Players</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php if ($matchs === []): ?>
                <tr><td colspan="7" class="sport-empty">No match matches these filters.</td></tr>
              <?php else: ?>
                <?php foreach ($matchs as $m): ?>
                  <?php
                  $accepted = (int) $m['inscrits_acceptes'];
                  $total = max(1, (int) $m['nombre_joueurs']);
                  $places = (int) $m['places_restantes'];
                  $pct = min(100, (int) round(($accepted / $total) * 100));
                  $canJoin = $places > 0 && $m['statut'] !== 'complet' && $m['statut'] !== 'termine' && !$service->isPast($m);
                  ?>
                  <tr>
                    <td><strong><?= e($m['sport']) ?></strong><span class="sport-subtext">#<?= (int) $m['id_match'] ?></span></td>
                    <td><?= e($m['nom_stadium'] ?? 'To be defined') ?><span class="sport-subtext"><?= e($m['adresse_stadium'] ?? '') ?></span></td>
                    <td><?= e(sport_date((string) $m['date_match'])) ?></td>
                    <td><?= e(sport_time((string) $m['heure_debut'])) ?> - <?= e(sport_time((string) $m['heure_fin'])) ?></td>
                    <td>
                      <div class="sport-progress">
                        <div class="sport-progress-head"><span><?= $accepted ?> / <?= $total ?></span><span><?= $places ?> left</span></div>
                        <div class="sport-progress-bar"><div class="sport-progress-fill" style="width:<?= $pct ?>%"></div></div>
                      </div>
                    </td>
                    <td><span class="sport-badge <?= e(sport_match_badge((string) $m['statut'])) ?>"><?= e(sport_label((string) $m['statut'], $config['statuts_match'])) ?></span></td>
                    <td>
                      <div class="sport-actions">
                        <a class="btn btn-sm btn-outline" href="smart-sport.php?id=<?= (int) $m['id_match'] ?>#match-details">Details</a>
                        <?php if ($canJoin): ?>
                          <a class="btn btn-sm btn-primary" href="smart-sport.php?id=<?= (int) $m['id_match'] ?>#booking">Join</a>
                        <?php else: ?>
                          <button class="btn btn-sm btn-ghost" type="button" disabled>Full</button>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <?php if ($selectedMatch): ?>
      <section class="block" id="match-details">
        <div class="block-head">
          <h2>Match details &amp; balanced teams</h2>
          <p>Match #<?= (int) $selectedMatch['id_match'] ?> &mdash; <?= e($selectedMatch['sport']) ?> &middot; <?= e(sport_date((string) $selectedMatch['date_match'])) ?></p>
        </div>
        <div class="panel">
          <div class="panel-head">
            <h2>General information</h2>
            <span class="sport-badge <?= e(sport_match_badge((string) $selectedMatch['statut'])) ?>"><?= e(sport_label((string) $selectedMatch['statut'], $config['statuts_match'])) ?></span>
          </div>
          <div class="sport-details-grid">
            <dl class="sport-dl">
              <dt>Sport</dt><dd><?= e($selectedMatch['sport']) ?></dd>
              <dt>Date</dt><dd><?= e(sport_date((string) $selectedMatch['date_match'])) ?></dd>
              <dt>Time</dt><dd><?= e(sport_time((string) $selectedMatch['heure_debut'])) ?> &ndash; <?= e(sport_time((string) $selectedMatch['heure_fin'])) ?></dd>
              <dt>Stadium</dt><dd><?= e($selectedMatch['nom_stadium'] ?? 'Not defined') ?></dd>
              <dt>Address</dt><dd><?= e($selectedMatch['adresse_stadium'] ?? '-') ?></dd>
            </dl>
            <dl class="sport-dl">
              <dt>Players</dt><dd><?= (int) $selectedMatch['inscrits_acceptes'] ?> accepted / <?= (int) $selectedMatch['nombre_joueurs'] ?> (<?= (int) $selectedMatch['places_restantes'] ?> left)</dd>
              <dt>Pending</dt><dd><?= (int) $selectedMatch['inscrits_attente'] ?></dd>
              <dt>Stadium capacity</dt><dd><?= (int) ($selectedMatch['capacite_stadium'] ?? 0) ?> places</dd>
              <dt>Location</dt><dd><?= e($selectedMatch['gouvernorat'] ?? 'Tunisia') ?><?= !empty($selectedMatch['ville']) ? ' &bull; ' . e($selectedMatch['ville']) : '' ?></dd>
              <dt>Action</dt><dd><a class="btn btn-sm btn-primary" href="smart-sport.php?id=<?= (int) $selectedMatch['id_match'] ?>#booking">Join this match</a></dd>
            </dl>
          </div>
        </div>

        <div class="panel">
          <div class="panel-head">
            <h2>Validated players (<?= count($participants) ?>)</h2>
          </div>
          <?php if ($participants === []): ?>
            <div class="sport-empty">No player has been validated yet. Be the first to register!</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="simple-table">
                <thead><tr><th>Player</th><th>Level</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach ($participants as $p): ?>
                    <tr>
                      <td><strong><?= e($p['prenom'] . ' ' . $p['nom']) ?></strong></td>
                      <td><?= e(sport_label((string) $p['niveau'], $config['niveaux'])) ?></td>
                      <td><span class="sport-badge accepted">Accepted</span></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($balancedTeams): ?>
          <div class="panel">
            <div class="panel-head">
              <h2>Balanced teams preview</h2>
              <span class="sport-badge upcoming">Level gap: <?= (int) $balancedTeams['diff'] ?> pt(s)</span>
            </div>
            <div class="sport-teams">
              <div class="sport-team-box">
                <h3>Team A <span class="sport-badge upcoming">Score: <?= (int) $balancedTeams['score_a'] ?></span></h3>
                <ul class="sport-team-list">
                  <?php foreach ($balancedTeams['team_a'] as $pl): ?>
                    <li><span><strong><?= e($pl['prenom'] . ' ' . $pl['nom']) ?></strong></span><small><?= e(sport_label((string) $pl['niveau'], $config['niveaux'])) ?></small></li>
                  <?php endforeach; ?>
                </ul>
              </div>
              <div class="sport-team-box">
                <h3>Team B <span class="sport-badge accepted">Score: <?= (int) $balancedTeams['score_b'] ?></span></h3>
                <ul class="sport-team-list">
                  <?php foreach ($balancedTeams['team_b'] as $pl): ?>
                    <li><span><strong><?= e($pl['prenom'] . ' ' . $pl['nom']) ?></strong></span><small><?= e(sport_label((string) $pl['niveau'], $config['niveaux'])) ?></small></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <section class="block" id="booking">
      <div class="block-head">
        <h2>Book a slot / Join a match</h2>
        <p>Choose your match and skill level for automatic team balancing.</p>
      </div>
      <div class="card form-wrap">
        <form class="form" method="post" action="smart-sport.php" data-validate="participation" novalidate>
          <input type="hidden" name="action" value="participate">
          <?= SmartCsrf::inputField() ?>
          <?php if ($bookingErrors): ?>
            <p class="alert alert-error" role="alert">Please correct the highlighted fields.</p>
          <?php endif; ?>
          <div class="form-grid sport-form-grid">
            <div class="field full">
              <label for="id_match">Match *</label>
              <select id="id_match" name="id_match" required>
                <option value="">Choose a match</option>
                <?php foreach ($allUpcoming as $m): ?>
                  <?php
                  $places = (int) $m['places_restantes'];
                  $disabled = ($places <= 0 || $m['statut'] === 'complet') ? ' disabled' : '';
                  $presetId = (int) ($bookingOld['id_match'] ?? $selectedMatchId);
                  $sel = ((int) $m['id_match'] === $presetId) ? ' selected' : '';
                  ?>
                  <option value="<?= (int) $m['id_match'] ?>"
                          data-sport="<?= e($m['sport']) ?>"
                          data-stadium="<?= e($m['nom_stadium'] ?? 'Stadium') ?>"
                          data-stadium-id="<?= (int) ($m['id_stadium'] ?? 0) ?>"
                          data-places="<?= $places ?>"<?= $sel ?><?= $disabled ?>>
                    #<?= (int) $m['id_match'] ?> &mdash; <?= e($m['sport']) ?> | <?= e(sport_date((string) $m['date_match'])) ?> (<?= e(sport_time((string) $m['heure_debut'])) ?>) | <?= e($m['nom_stadium'] ?? 'Stadium') ?> (<?= $places ?> places)
                  </option>
                <?php endforeach; ?>
              </select>
              <?php if (!empty($bookingErrors['id_match'])): ?><span class="sport-error"><?= e($bookingErrors['id_match']) ?></span><?php endif; ?>
            </div>
            <div class="field" id="stadiumFallbackWrap" hidden>
              <label for="id_stadium">Desired stadium *</label>
              <select id="id_stadium" name="id_stadium">
                <option value="">Choose a stadium</option>
                <?php foreach ($service->getStadiums() as $st): ?>
                  <option value="<?= (int) $st['id_stadium'] ?>"><?= e($st['nom_stadium']) ?> (Capacity: <?= (int) $st['capacite'] ?>)</option>
                <?php endforeach; ?>
              </select>
              <?php if (!empty($bookingErrors['id_stadium'])): ?><span class="sport-error"><?= e($bookingErrors['id_stadium']) ?></span><?php endif; ?>
            </div>
            <div class="field">
              <label for="sport_display">Sport</label>
              <input id="sport_display" name="sport" type="text" readonly placeholder="Selected automatically from the match">
            </div>
            <div class="field">
              <label for="niveau">Your sport level *</label>
              <select id="niveau" name="niveau" required>
                <?php foreach ($config['niveaux'] as $k => $lbl): ?>
                  <option value="<?= e((string) $k) ?>"<?= selectedIf((string) ($bookingOld['niveau'] ?? 'intermediaire'), (string) $k) ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (!empty($bookingErrors['niveau'])): ?><span class="sport-error"><?= e($bookingErrors['niveau']) ?></span><?php endif; ?>
            </div>
            <div class="field">
              <label for="nom">Last name *</label>
              <input id="nom" name="nom" type="text" maxlength="80" required value="<?= e((string) ($bookingOld['nom'] ?? '')) ?>" placeholder="Ben Ali">
              <?php if (!empty($bookingErrors['nom'])): ?><span class="sport-error"><?= e($bookingErrors['nom']) ?></span><?php endif; ?>
            </div>
            <div class="field">
              <label for="prenom">First name *</label>
              <input id="prenom" name="prenom" type="text" maxlength="80" required value="<?= e((string) ($bookingOld['prenom'] ?? '')) ?>" placeholder="Karim">
              <?php if (!empty($bookingErrors['prenom'])): ?><span class="sport-error"><?= e($bookingErrors['prenom']) ?></span><?php endif; ?>
            </div>
            <div class="field">
              <label for="email">Email address *</label>
              <input id="email" name="email" type="email" maxlength="150" required value="<?= e((string) ($bookingOld['email'] ?? $userEmail)) ?>" placeholder="example@mybledi.tn">
              <?php if (!empty($bookingErrors['email'])): ?><span class="sport-error"><?= e($bookingErrors['email']) ?></span><?php endif; ?>
            </div>
            <div class="field">
              <label for="telephone">Phone *</label>
              <input id="telephone" name="telephone" type="tel" maxlength="30" required value="<?= e((string) ($bookingOld['telephone'] ?? '')) ?>" placeholder="+216 20 000 000">
              <?php if (!empty($bookingErrors['telephone'])): ?><span class="sport-error"><?= e($bookingErrors['telephone']) ?></span><?php endif; ?>
            </div>
          </div>

          <div id="matchPreviewBanner" class="sport-info-banner" hidden></div>

          <div class="sport-form-actions">
            <?php if ($loggedIn): ?>
              <button class="btn btn-primary" type="submit">Validate my registration</button>
              <p class="form-note">Your participation starts as Pending and can be tracked below.</p>
            <?php else: ?>
              <a class="btn btn-primary" href="<?= e($loginBookingUrl) ?>">Log in to join a match</a>
              <p class="form-note">A MyBledi account is required to submit a participation.</p>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </section>

    <section class="block" id="my-participations">
      <div class="block-head">
        <h2>My participations</h2>
        <p>Your matches and live validation status.</p>
      </div>

      <div class="panel" style="padding:18px 20px">
        <h3 style="margin:0 0 12px">Track by email</h3>
        <form class="inline-search" method="get" action="smart-sport.php">
          <div class="field"><label for="status_email">Email used at registration</label>
            <input id="status_email" type="email" name="email" value="<?= e($statusEmail) ?>" placeholder="example@esprit.tn" required>
          </div>
          <button class="btn btn-primary" type="submit">Check status</button>
          <a class="btn btn-ghost" href="smart-sport.php#my-participations">Clear</a>
        </form>
      </div>

      <?php if ($statusEmail !== ''): ?>
        <div class="panel">
          <div class="panel-head"><h2>Results for <?= e($statusEmail) ?></h2></div>
          <?php if ($statusParticipations === []): ?>
            <div class="sport-empty">No participation found for this email address.</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="simple-table">
                <thead><tr><th>Sport</th><th>Match</th><th>Date &amp; Time</th><th>Stadium</th><th>Level</th><th>Registered</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach ($statusParticipations as $p): ?>
                    <tr>
                      <td><strong><?= e($p['sport']) ?></strong></td>
                      <td>#<?= (int) $p['id_match'] ?></td>
                      <td><?= e(sport_date((string) $p['date_match'])) ?><span class="sport-subtext"><?= e(sport_time((string) $p['heure_debut'])) ?> - <?= e(sport_time((string) $p['heure_fin'])) ?></span></td>
                      <td><?= e($p['nom_stadium']) ?></td>
                      <td><?= e(sport_label((string) $p['niveau'], $config['niveaux'])) ?></td>
                      <td><?= e(sport_datetime((string) $p['date_inscription'])) ?></td>
                      <td><span class="sport-badge <?= e(sport_participation_badge((string) $p['statut'])) ?>"><?= e(sport_label((string) $p['statut'], $config['statuts_participation'])) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if (!$loggedIn): ?>
        <div class="panel locked-box">
          <h3>Sign in to see your participations</h3>
          <p>Join a match or book a slot to see it here.</p>
          <a class="btn btn-primary" href="<?= e($loginMyUrl) ?>">Log in</a>
        </div>
      <?php else: ?>
        <div class="panel">
          <div class="panel-head"><h2>My upcoming and previous matches</h2></div>
          <?php if ($myParticipations === []): ?>
            <div class="locked-box"><p>No participations yet. <a href="#matches">Find an open match</a> or <a href="#booking">book a slot</a>.</p></div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="simple-table">
                <thead><tr><th>#</th><th>Sport</th><th>Stadium</th><th>Date</th><th>Time</th><th>Level</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($myParticipations as $p): ?>
                    <tr>
                      <td>#<?= (int) $p['id_participation'] ?></td>
                      <td><?= e($p['sport']) ?></td>
                      <td><?= e($p['nom_stadium']) ?></td>
                      <td><?= e(sport_date((string) $p['date_match'])) ?></td>
                      <td><?= e(sport_time((string) $p['heure_debut'])) ?></td>
                      <td><?= e(sport_label((string) $p['niveau'], $config['niveaux'])) ?></td>
                      <td><span class="sport-badge <?= e(sport_participation_badge((string) $p['statut'])) ?>"><?= e(sport_label((string) $p['statut'], $config['statuts_participation'])) ?></span></td>
                      <td><?= actionControl('Cancel', 'btn btn-sm btn-danger', ['action' => 'cancel_participation', 'id_participation' => (int) $p['id_participation']], $loginMyUrl) ?></td>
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

  <div class="sport-modal" id="confirmModal" hidden role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle">
    <div class="sport-modal-card">
      <h3 id="confirmModalTitle">Confirm deletion</h3>
      <p id="confirmModalMessage">Are you sure?</p>
      <div class="sport-modal-actions">
        <button class="btn btn-ghost" type="button" data-modal-close>Cancel</button>
        <button class="btn btn-danger" type="button" id="confirmModalSubmit">Confirm</button>
      </div>
    </div>
  </div>

  <script src="../FixMyCity/assets/vendor/leaflet/leaflet.js"></script>
  <script src="../smart-sport/assets/js/sport-locator.js"></script>
  <script src="../smart-sport/assets/js/sport-forms.js"></script>
  <script src="../assets/js/mb-tools.js"></script>
</body>
</html>

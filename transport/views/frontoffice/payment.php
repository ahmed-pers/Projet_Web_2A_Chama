<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>D17 Demo Checkout | Transport</title>
  <link rel="stylesheet" href="../transport/assets/css/transport.css">
</head>
<body class="friendly-transport">
  <div class="app-shell">
    <aside class="sidebar">
      <a class="brand" href="../services.php"><span class="brand-mark">◆</span> City Services</a>
      <nav class="side-nav"><a href="transport.php">Back to transport</a><a href="../services.php">All services</a></nav>
      <div class="sidebar-note"><strong>D17 checkout preview</strong>This project checkout simulates payment and does not charge a wallet.</div>
    </aside>
    <main class="workspace">
      <div class="topbar"><span class="breadcrumb">Transport / Demo checkout</span><span class="topbar-label">D17 · DEMO</span></div>
      <header class="page-heading"><span class="eyebrow">Secure payment preview</span><h1>Pay for your rental</h1><p>Review the details, enter sample D17 information, and generate your demo receipt.</p></header>
      <p class="alert payment-demo-warning" role="note"><strong>DEMO ONLY — NO REAL PAYMENT.</strong> This page is not connected to D17 and will not move money. Never enter your real D17 password, PIN, or OTP.</p>
      <div class="payment-layout">
        <section class="panel payment-summary">
          <span class="eyebrow">Rental summary</span>
          <h2><?= VehicleController::escape($paymentRental['name']) ?></h2>
          <p><?= VehicleController::escape($paymentRental['type']) ?> · <?= VehicleController::escape($paymentRental['location']) ?></p>
          <div class="payment-line"><span>Rental period</span><strong><?= (int) $paymentRental['rental_days'] ?> <?= (int) $paymentRental['rental_days'] === 1 ? 'day' : 'days' ?></strong></div>
          <div class="payment-line"><span>Daily rate</span><strong><?= VehicleController::escape(number_format((float) $paymentRental['price_per_day'], 2)) ?> TND</strong></div>
          <div class="payment-total"><span>Demo total</span><strong><?= VehicleController::escape(number_format($paymentAmount, 2)) ?> TND</strong></div>
          <p class="results-count">The return countdown starts after you confirm this demo payment.</p>
        </section>
        <section class="panel payment-form-panel">
          <h2>Pay with D17 (simulation)</h2>
          <?php if ($paymentError): ?><p class="alert error" role="alert"><?= VehicleController::escape($paymentError) ?></p><?php endif; ?>
          <form action="transport.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= VehicleController::escape(VehicleController::csrfToken()) ?>">
            <input type="hidden" name="action" value="pay_demo">
            <input type="hidden" name="rental_id" value="<?= (int) $paymentRental['id'] ?>">
            <div class="field"><label for="payer-name">Payer name</label><input id="payer-name" name="payer_name" maxlength="100" required value="<?= VehicleController::escape($payerName) ?>"></div>
            <div class="field"><label for="payer-phone">D17 wallet phone number (sample)</label><input id="payer-phone" name="payer_phone" type="tel" inputmode="tel" pattern="(?:(?:\+216|216|00216)[ .\-]?)?2(?:[ .\-]?[0-9]){7}" title="8 Tunisian mobile digits starting with 2, optionally prefixed with +216, e.g. 20 000 000" placeholder="e.g. 20 000 000" value="<?= VehicleController::escape($payerPhone) ?>" required></div>
            <p class="results-count">Use fictional sample details. No wallet password, PIN, or OTP is requested.</p>
            <button class="button" type="submit">Simulate D17 payment · <?= VehicleController::escape(number_format($paymentAmount, 2)) ?> TND</button>
          </form>
          <form class="payment-cancel-form" action="transport.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= VehicleController::escape(VehicleController::csrfToken()) ?>">
            <input type="hidden" name="action" value="cancel_payment">
            <input type="hidden" name="rental_id" value="<?= (int) $paymentRental['id'] ?>">
            <button class="payment-cancel" type="submit">Cancel checkout and release vehicle</button>
          </form>
        </section>
      </div>
    </main>
  </div>
</body>
</html>

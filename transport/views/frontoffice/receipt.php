<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Rental Receipt | Transport</title>
  <link rel="stylesheet" href="../transport/assets/css/transport.css">
</head>
<body class="friendly-transport">
  <div class="app-shell">
    <aside class="sidebar">
      <a class="brand" href="../services.php"><span class="brand-mark">◆</span> City Services</a>
      <nav class="side-nav"><a href="transport.php">Transport</a><a href="../services.php">All services</a></nav>
      <div class="sidebar-note"><strong>Rental receipt</strong>Save or print this ticket for your records.</div>
    </aside>
    <main class="workspace">
      <div class="topbar"><span class="breadcrumb">Transport / Rental receipt</span><button class="button secondary" type="button" onclick="window.print()">Print receipt</button></div>
      <section class="panel receipt-card">
        <div class="receipt-head"><div><span class="eyebrow">Chama Transport</span><h1>Rental payment receipt</h1></div><span class="status-pill">Demo paid</span></div>
        <p class="alert payment-demo-warning"><strong>DEMO RECEIPT — NOT PROOF OF A REAL D17 PAYMENT.</strong> No money was charged.</p>
        <dl class="receipt-details">
          <div><dt>Receipt / payment reference</dt><dd><?= VehicleController::escape($receipt['payment_reference']) ?></dd></div>
          <div><dt>Rental ticket</dt><dd>#<?= (int) $receipt['id'] ?></dd></div>
          <div><dt>Renter</dt><dd><?= VehicleController::escape($receipt['payer_name']) ?> (<?= VehicleController::escape($receipt['username']) ?>)</dd></div>
          <div><dt>D17 wallet used for demo</dt><dd><?= VehicleController::escape($receipt['payer_phone']) ?></dd></div>
          <div><dt>Vehicle</dt><dd><?= VehicleController::escape($receipt['name']) ?> · <?= VehicleController::escape($receipt['type']) ?></dd></div>
          <div><dt>Pickup location</dt><dd><?= VehicleController::escape($receipt['location']) ?></dd></div>
          <div><dt>Rented at</dt><dd><?= VehicleController::escape(date('M j, Y g:i:s A', strtotime((string) $receipt['rented_at']))) ?></dd></div>
          <div><dt>Return by</dt><dd><?= VehicleController::escape(date('M j, Y g:i:s A', strtotime((string) $receipt['due_at']))) ?></dd></div>
          <div><dt>Rental period</dt><dd><?= (int) $receipt['rental_days'] ?> <?= (int) $receipt['rental_days'] === 1 ? 'day' : 'days' ?></dd></div>
          <div class="receipt-total"><dt>Amount shown as paid</dt><dd><?= VehicleController::escape(number_format((float) $receipt['amount_paid'], 2)) ?> TND</dd></div>
          <div><dt>Payment type</dt><dd>D17 demo simulation</dd></div>
          <div><dt>Payment time</dt><dd><?= VehicleController::escape(date('M j, Y g:i:s A', strtotime((string) $receipt['paid_at']))) ?></dd></div>
        </dl>
        <div class="form-actions"><a class="button" href="transport.php#my-rentals">View my rentals</a><button class="button secondary" type="button" onclick="window.print()">Print ticket</button></div>
      </section>
    </main>
  </div>
</body>
</html>

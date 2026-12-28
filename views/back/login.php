<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Back Office — Smart Sport</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/css/sport-theme.css">
    <link rel="stylesheet" href="public/css/sport-responsive.css">
</head>
<body class="sc-login-body">
    <div class="sc-login-card">
        <div class="sc-login-brand">
            <span class="sc-brand-badge">SC</span>
            <div>
                <h1>Smart Sport &mdash; Back Office</h1>
                <p>Accès organisateur (mode autonome)</p>
            </div>
        </div>
        <?php require __DIR__ . '/../partials/flash_messages.php'; ?>
        <form method="post" action="index.php?r=back/login" class="sc-form">
            <?= Csrf::inputField() ?>
            <div class="sc-field">
                <label for="pin">Code d'accès organisateur *</label>
                <input type="password" id="pin" name="pin" required autofocus placeholder="Saisissez le code (démo : sport2026)">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Accéder au tableau de bord</button>
        </form>
        <div class="sc-login-footer">
            <a href="index.php?r=front/dashboard">&larr; Retour au Front Office</a>
        </div>
    </div>
</body>
</html>

<?php require __DIR__ . '/../partials/front_header.php'; ?>
<?php require __DIR__ . '/../partials/front_navbar.php'; ?>
<main class="sc-front-main">
    <div class="sc-front-container">
        <?php require __DIR__ . '/../partials/flash_messages.php'; ?>
        <?= $content ?>
    </div>
</main>
<?php require __DIR__ . '/../partials/front_footer.php'; ?>

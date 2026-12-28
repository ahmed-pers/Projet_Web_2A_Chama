<?php require __DIR__ . '/../partials/back_header.php'; ?>
<?php require __DIR__ . '/../partials/back_topbar.php'; ?>
<div class="sc-shell">
    <?php require __DIR__ . '/../partials/back_sidebar.php'; ?>
    <main class="sc-main">
        <?php require __DIR__ . '/../partials/flash_messages.php'; ?>
        <?= $content ?>
    </main>
</div>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>

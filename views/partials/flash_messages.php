<?php
$flashes = isset($auth) && $auth instanceof Auth ? $auth->consumeFlashes() : [];
if (!empty($flashes)):
?>
<div class="flash-stack" role="status" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <span class="alert-dot"></span>
            <div class="alert-body"><?= e($flash['message']) ?></div>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

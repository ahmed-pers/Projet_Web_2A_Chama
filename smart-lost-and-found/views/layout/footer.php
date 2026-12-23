function page_end(): void
{
    ?>
</main>
<footer class="site-footer">
  <div class="footer-inner">
    <div>
      <div class="footer-brand"><?= h(t('brand')) ?></div>
      <p><?= h(t('slogan')) ?></p>
    </div>
    <div>
      <p><?= h(t('footer')) ?></p>
      <p class="muted">Ãƒâ€šÃ‚Â© <?= date('Y') ?> <?= h(t('app_name')) ?></p>
    </div>
  </div>
</footer>
<script src="assets/app.js"></script>
</body>
</html>
<?php
}


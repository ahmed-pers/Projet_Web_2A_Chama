} elseif ($action === 'my_items') {
    require_login();
    page_start(t('my_items'));
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('profile')) ?></p>
      <h1><?= h(t('my_items')) ?></h1>
      <p class="muted"><?= h(t('my_items_sub')) ?></p>
    </section>
    <section class="section">
      <?php if (!$items): ?>
        <div class="empty"><p><?= h(t('no_my_items')) ?></p><a class="btn" href="<?= h(item_url('create')) ?>"><?= h(t('add_item')) ?></a></div>
      <?php else: ?>
        <div class="cards-grid">
          <?php foreach ($items as $row) render_item_card($row, true); ?>
        </div>
      <?php endif; ?>
    </section>
    <?php
    page_end();




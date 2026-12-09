} elseif ($action === 'list') {
    page_start(t('browse_items'));
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('app_name')) ?></p>
      <h1><?= h(t('browse_items')) ?></h1>
      <p class="muted"><?= h(t('latest_sub')) ?></p>
    </section>
    <section class="section">
      <form class="search-bar" method="get" action="index.php">
        <input type="hidden" name="action" value="list">
        <input type="text" name="q" value="<?= h($q) ?>" placeholder="<?= h(t('search_placeholder')) ?>">
        <select name="category_id">
          <option value="0"><?= h(t('all_categories')) ?></option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['category_id'] ?>" <?= $categoryFilter === (int) $cat['category_id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="type">
          <option value=""><?= h(t('all')) ?></option>
          <option value="lost" <?= $typeFilter === 'lost' ? 'selected' : '' ?>><?= h(t('lost')) ?></option>
          <option value="found" <?= $typeFilter === 'found' ? 'selected' : '' ?>><?= h(t('found')) ?></option>
        </select>
        <button class="btn" type="submit"><?= h(t('filter')) ?></button>
      </form>
      <?php if (!$items): ?>
        <div class="empty"><p><?= h(t('no_items')) ?></p><a class="btn" href="<?= h(item_url('create')) ?>"><?= h(t('add_item')) ?></a></div>
      <?php else: ?>
        <div class="cards-grid">
          <?php foreach ($items as $row) render_item_card($row, true); ?>
        </div>
      <?php endif; ?>
    </section>
    <?php
    page_end();


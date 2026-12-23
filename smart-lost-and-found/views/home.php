if ($action === 'home') {
    page_start(t('home'));
    ?>
    <section class="hero">
      <div class="hero-inner">
        <div class="hero-copy">
          <p class="eyebrow"><?= h(t('brand')) ?> ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ <?= h(t('slogan')) ?></p>
          <h1><?= h(t('hero_title')) ?></h1>
          <p class="hero-text"><?= h(t('hero_sub')) ?></p>
          <div class="hero-actions">
            <a class="btn" href="<?= h(item_url('create', 0, ['type' => 'lost'])) ?>"><?= h(t('report_lost')) ?></a>
            <a class="btn-secondary" href="<?= h(item_url('create', 0, ['type' => 'found'])) ?>"><?= h(t('report_found')) ?></a>
          </div>
        </div>
        <div class="hero-panel">
          <div class="hero-panel-card">
            <p class="panel-label"><?= h(t('quick_actions')) ?></p>
            <a class="panel-link" href="<?= h(item_url('list')) ?>"><span>ÃƒÂ°Ã…Â¸Ã¢â‚¬ÂÃ…Â½</span> <?= h(t('browse_items')) ?></a>
            <a class="panel-link" href="<?= h(item_url('create', 0, ['type' => 'lost'])) ?>"><span>ÃƒÂ°Ã…Â¸Ã¢â‚¬Å“Ã‚Â£</span> <?= h(t('report_lost')) ?></a>
            <a class="panel-link" href="<?= h(item_url('create', 0, ['type' => 'found'])) ?>"><span>ÃƒÂ°Ã…Â¸Ã‚Â¤Ã‚Â</span> <?= h(t('report_found')) ?></a>
            <?php if (!is_logged_in()): ?>
              <a class="panel-link" href="<?= h(item_url('register')) ?>"><span>ÃƒÂ°Ã…Â¸Ã¢â‚¬ËœÃ‚Â¤</span> <?= h(t('register')) ?></a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <section class="section">
      <?php if ($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?>
      <?php if ($notice): ?><div class="alert success"><?= h($notice) ?></div><?php endif; ?>
      <div class="stats-grid">
        <div class="stat-card"><span class="stat-icon">ÃƒÂ°Ã…Â¸Ã¢â‚¬Å“Ã¢â‚¬Â¹</span><div><strong><?= (int) $counts['total'] ?></strong><p><?= h(t('total')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon lost">!</span><div><strong><?= (int) $counts['lost'] ?></strong><p><?= h(t('total_lost')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon found">ÃƒÂ¢Ã…â€œÃ¢â‚¬Å“</span><div><strong><?= (int) $counts['found'] ?></strong><p><?= h(t('total_found')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon returned">ÃƒÂ¢Ã¢â‚¬Â Ã‚Âº</span><div><strong><?= (int) $counts['returned'] ?></strong><p><?= h(t('total_returned')) ?></p></div></div>
      </div>
    </section>

    <section class="section">
      <div class="section-head row-between">
        <div>
          <p class="eyebrow"><?= h(t('browse_items')) ?></p>
          <h2><?= h(t('latest_title')) ?></h2>
          <p class="muted"><?= h(t('latest_sub')) ?></p>
        </div>
        <a class="btn-secondary" href="<?= h(item_url('list')) ?>"><?= h(t('browse_items')) ?></a>
      </div>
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
        <button class="btn" type="submit"><?= h(t('search')) ?></button>
      </form>
      <?php if (!$items): ?>
        <div class="empty"><p><?= h(t('no_items')) ?></p></div>
      <?php else: ?>
        <div class="cards-grid">
          <?php foreach ($items as $row) render_item_card($row); ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="section">
      <div class="section-head">
        <p class="eyebrow"><?= h(t('app_name')) ?></p>
        <h2><?= h(t('how_title')) ?></h2>
      </div>
      <div class="steps-grid">
        <div class="step-card"><div class="step-num">1</div><h3><?= h(t('how_1')) ?></h3><p><?= h(t('how_1b')) ?></p></div>
        <div class="step-card"><div class="step-num">2</div><h3><?= h(t('how_2')) ?></h3><p><?= h(t('how_2b')) ?></p></div>
        <div class="step-card"><div class="step-num">3</div><h3><?= h(t('how_3')) ?></h3><p><?= h(t('how_3b')) ?></p></div>
      </div>
    </section>
    <?php
    page_end();


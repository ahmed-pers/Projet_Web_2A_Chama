function render_item_card(array $row, bool $showManage = false): void
{
    $u = current_user();
    $canManage = $showManage && $u && (is_admin() || (int)$u['user_id'] === (int)$row['user_id']);
    ?>
    <article class="item-card">
      <div class="card-top">
        <span class="badge <?= h($row['type']) ?>"><?= h(t($row['type'])) ?></span>
        <span class="status <?= h($row['status']) ?>"><?= h(t($row['status'])) ?></span>
      </div>
      <p class="category-label"><?= h($row['category_name']) ?></p>
      <h3><a href="<?= h(item_url('detail', (int) $row['item_id'])) ?>"><?= h($row['title']) ?></a></h3>
      <p class="meta"><span>ÃƒÂ°Ã…Â¸Ã¢â‚¬Å“Ã‚Â <?= h($row['location']) ?></span> <span>ÃƒÂ°Ã…Â¸Ã¢â‚¬Å“Ã¢â‚¬Â¦ <?= h($row['item_date']) ?></span></p>
      <p class="desc"><?= h(mb_strimwidth((string) $row['description'], 0, 110, '...')) ?></p>
      <div class="card-bottom">
        <span class="contact-mini"><?= h(t('reporter')) ?>: <?= h($row['full_name']) ?></span>
      </div>
      <div class="actions">
        <a class="btn-small" href="<?= h(item_url('detail', (int) $row['item_id'])) ?>"><?= h(t('view')) ?></a>
        <?php if ($canManage): ?>
          <a class="link-muted" href="<?= h(item_url('edit', (int) $row['item_id'])) ?>"><?= h(t('edit')) ?></a>
          <a class="danger-link" href="<?= h(item_url('delete', (int) $row['item_id'])) ?>" data-confirm="<?= h(t('confirm_delete')) ?>"><?= h(t('delete')) ?></a>
        <?php endif; ?>
      </div>
    </article>
    <?php
}
?><?php

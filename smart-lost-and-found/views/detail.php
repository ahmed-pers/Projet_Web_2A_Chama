} elseif ($action === 'detail' && $item) {
    page_start(t('details'));
    $canManage = is_logged_in() && can_manage_item($item);
    ?>
    <section class="section page-intro">
      <a class="back-link" href="<?= h(item_url('list')) ?>">ÃƒÂ¢Ã¢â‚¬Â Ã‚Â <?= h(t('back')) ?></a>
    </section>
    <section class="section detail-layout">
      <div class="detail-card">
        <div class="card-top">
          <span class="badge <?= h($item['type']) ?>"><?= h(t($item['type'])) ?></span>
          <span class="status <?= h($item['status']) ?>"><?= h(t($item['status'])) ?></span>
        </div>
        <p class="eyebrow"><?= h($item['category_name']) ?></p>
        <h1><?= h($item['title']) ?></h1>
        <?php if ($notice): ?><div class="alert success"><?= h($notice) ?></div><?php endif; ?>
        <div class="info-grid">
          <div class="info-box"><span><?= h(t('location')) ?></span><strong><?= h($item['location']) ?></strong></div>
          <div class="info-box"><span><?= h(t('date')) ?></span><strong><?= h($item['item_date']) ?></strong></div>
          <div class="info-box"><span><?= h(t('reporter')) ?></span><strong><?= h($item['full_name']) ?></strong></div>
          <div class="info-box"><span><?= h(t('contact')) ?></span><strong><?= h($item['contact']) ?></strong></div>
        </div>
        <div class="description-box">
          <span class="label"><?= h(t('description')) ?></span>
          <p><?= nl2br(h((string) ($item['description'] ?: '-'))) ?></p>
        </div>
        <div class="actions">
          <?php if ($canManage): ?>
            <a class="btn" href="<?= h(item_url('edit', (int) $item['item_id'])) ?>"><?= h(t('edit')) ?></a>
            <?php if ($item['status'] !== 'returned'): ?>
              <a class="btn-secondary" href="<?= h(item_url('returned', (int) $item['item_id'])) ?>"><?= h(t('mark_returned')) ?></a>
            <?php endif; ?>
            <a class="danger-link" href="<?= h(item_url('delete', (int) $item['item_id'])) ?>" data-confirm="<?= h(t('confirm_delete')) ?>"><?= h(t('delete')) ?></a>
          <?php endif; ?>
        </div>
      </div>

      <div class="message-card">
        <p class="eyebrow"><?= h(t('messages')) ?></p>
        <h2><?= h(t('send_message_title')) ?></h2>
        <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <?php if (!$messages): ?>
          <p class="muted"><?= h(t('no_messages')) ?></p>
        <?php else: ?>
          <div class="messages">
            <?php foreach ($messages as $msg): ?>
              <div class="message">
                <div class="message-head"><strong><?= h($msg['full_name']) ?></strong><span><?= h($msg['email']) ?></span></div>
                <p><?= nl2br(h($msg['content'])) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (is_logged_in()): ?>
          <form method="post" action="<?= h(item_url('message', (int) $item['item_id'])) ?>" class="form message-form" data-validate>
            <label><?= h(t('message')) ?> *<textarea name="content" rows="4" required placeholder="<?= h(t('message')) ?>"></textarea></label>
            <button class="btn" type="submit"><?= h(t('send_message')) ?></button>
          </form>
        <?php else: ?>
          <div class="alert" style="margin-top:16px;background:var(--bg-soft);border-color:var(--line);">
            <a href="<?= h(item_url('login')) ?>"><?= h(t('login')) ?></a> <?= h(t('login_required')) ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
    <?php
    page_end();


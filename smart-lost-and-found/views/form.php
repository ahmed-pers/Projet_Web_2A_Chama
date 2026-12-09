} elseif ($action === 'create' || $action === 'edit') {
    require_login();
    if ($action === 'edit' && (!$item || !can_manage_item($item))) { $_SESSION['flash_error'] = t('owner_only'); go(item_url('home')); }
    page_start($action === 'create' ? t('new_item') : t('edit_item'));
    ?>
    <section class="section form-page">
      <div class="form-card">
        <p class="eyebrow"><?= h(t('brand')) ?> ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ <?= h(t('app_name')) ?></p>
        <h1><?= $action === 'create' ? h(t('new_item')) : h(t('edit_item')) ?></h1>
        <p class="muted"><?= h(t('tagline')) ?></p>
        <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <form method="post" class="form" data-validate>
          <div class="form-grid">
            <label><?= h(t('title')) ?> *
              <input name="title" required value="<?= e('title', $formValues) ?>" placeholder="<?= h(t('title')) ?>">
            </label>
            <label><?= h(t('type')) ?> *
              <select name="type">
                <option value="lost" <?= ($formValues['type'] ?? 'lost') === 'lost' ? 'selected' : '' ?>><?= h(t('lost')) ?></option>
                <option value="found" <?= ($formValues['type'] ?? '') === 'found' ? 'selected' : '' ?>><?= h(t('found')) ?></option>
              </select>
            </label>
          </div>
          <div class="form-grid">
            <label><?= h(t('category')) ?> *
              <select name="category_id" required>
                <option value=""><?= h(t('choose_category')) ?></option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['category_id'] ?>" <?= (string) ($formValues['category_id'] ?? '') === (string) $cat['category_id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label><?= h(t('location')) ?> *
              <input name="location" required value="<?= e('location', $formValues) ?>" placeholder="<?= h(t('location')) ?>">
            </label>
          </div>
          <div class="form-grid">
            <label><?= h(t('date')) ?> *
              <input type="date" name="item_date" required value="<?= e('item_date', $formValues) ?>">
            </label>
            <label><?= h(t('contact')) ?> *
              <input name="contact" required value="<?= e('contact', $formValues) ?>" placeholder="<?= h(t('contact')) ?>">
            </label>
          </div>
          <label><?= h(t('description')) ?>
            <textarea name="description" rows="4" placeholder="<?= h(t('description')) ?>"><?= e('description', $formValues) ?></textarea>
          </label>
          <?php if ($action === 'edit'): ?>
            <label><?= h(t('status')) ?>
              <select name="status">
                <option value="active" <?= ($formValues['status'] ?? '') === 'active' ? 'selected' : '' ?>><?= h(t('active')) ?></option>
                <option value="returned" <?= ($formValues['status'] ?? '') === 'returned' ? 'selected' : '' ?>><?= h(t('returned')) ?></option>
              </select>
            </label>
          <?php else: ?>
            <input type="hidden" name="status" value="active">
          <?php endif; ?>
          <div class="actions">
            <button class="btn" type="submit"><?= h(t('save')) ?></button>
            <a class="btn-secondary" href="<?= h(item_url($action === 'edit' && $item ? 'detail' : 'list', $action === 'edit' && $item ? (int)$item['item_id'] : 0)) ?>"><?= h(t('cancel')) ?></a>
          </div>
        </form>
      </div>
    </section>
    <?php
    page_end();


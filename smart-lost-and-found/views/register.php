} elseif ($action === 'register') {
    if (is_logged_in()) go(item_url('home'));
    page_start(t('register'));
    ?>
    <section class="section form-page auth-page">
      <div class="form-card auth-card">
        <p class="eyebrow"><?= h(t('brand')) ?></p>
        <h1><?= h(t('register_title')) ?></h1>
        <p class="muted"><?= h(t('register_sub')) ?></p>
        <?php if ($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?>
        <form method="post" class="form" data-validate>
          <label><?= h(t('your_name')) ?> *
            <input name="full_name" required value="<?= e('full_name', $_POST) ?>" placeholder="<?= h(t('your_name')) ?>">
          </label>
          <label><?= h(t('your_email')) ?> *
            <input type="email" name="email" required value="<?= e('email', $_POST) ?>" placeholder="name@example.com">
          </label>
          <label><?= h(t('password')) ?> *
            <input type="password" name="password" required minlength="6" placeholder="ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢">
          </label>
          <label><?= h(t('confirm_password')) ?> *
            <input type="password" name="confirm_password" required minlength="6" placeholder="ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢">
          </label>
          <button class="btn btn-block" type="submit"><?= h(t('register')) ?></button>
        </form>
        <p class="auth-alt"><?= h(t('have_account')) ?> <a href="<?= h(item_url('login')) ?>"><?= h(t('login')) ?></a></p>
      </div>
    </section>
    <?php
    page_end();


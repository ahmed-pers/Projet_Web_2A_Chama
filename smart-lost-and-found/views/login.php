} elseif ($action === 'login') {
    if (is_logged_in()) go(item_url('home'));
    page_start(t('login'));
    ?>
    <section class="section form-page auth-page">
      <div class="form-card auth-card">
        <p class="eyebrow"><?= h(t('brand')) ?></p>
        <h1><?= h(t('login_title')) ?></h1>
        <p class="muted"><?= h(t('login_sub')) ?></p>
        <?php if ($error): ?><div class="alert error"><?= h($error) ?></div><?php endif; ?>
        <?php if ($notice): ?><div class="alert success"><?= h($notice) ?></div><?php endif; ?>
        <form method="post" class="form" data-validate>
          <label><?= h(t('your_email')) ?> *
            <input type="email" name="email" required value="<?= e('email', $_POST) ?>" placeholder="name@example.com">
          </label>
          <label><?= h(t('password')) ?> *
            <input type="password" name="password" required placeholder="ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¢">
          </label>
          <button class="btn btn-block" type="submit"><?= h(t('login')) ?></button>
        </form>
        <p class="auth-alt"><?= h(t('no_account')) ?> <a href="<?= h(item_url('register')) ?>"><?= h(t('register')) ?></a></p>
        <div class="demo-box">
          <strong>Demo admin</strong>
          <span>admin@mybledi.tn / admin123</span>
        </div>
      </div>
    </section>
    <?php
    page_end();


<!doctype html>
<html
  lang="<?= clair_h(clair_html_language()) ?>"
  data-i18n-page-title="page_title_login"
>
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta
      name="description"
      content="<?= clair_h(clair_t('meta_description')) ?>"
      data-i18n-content="meta_description"
    >
    <title><?= clair_h(clair_t('page_title_login')) ?></title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/app.js" defer></script>
  </head>
  <body>
    <main
      class="login-page"
      data-i18n-state="<?= clair_h(clair_i18n_state_json()) ?>"
    >
      <div class="login-orb login-orb-one" aria-hidden="true"></div>
      <div class="login-orb login-orb-two" aria-hidden="true"></div>
      <section class="login-card" aria-labelledby="login-title">
        <div class="auth-toolbar">
          <?php require __DIR__ . '/language-switcher.php'; ?>
        </div>
        <div class="brand-mark" aria-hidden="true">C</div>
        <p class="eyebrow" data-i18n="app_eyebrow">
          <?= clair_h(clair_t('app_eyebrow')) ?>
        </p>
        <h1 id="login-title">Clair</h1>
        <p class="login-intro" data-i18n="login_intro">
          <?= clair_h(clair_t('login_intro')) ?>
        </p>
        <form id="login-form" method="post" action="/api/auth/login">
          <label for="username" data-i18n="username">
            <?= clair_h(clair_t('username')) ?>
          </label>
          <input
            id="username"
            name="username"
            type="text"
            autocomplete="username"
            placeholder="<?= clair_h(clair_t('username_placeholder')) ?>"
            data-i18n-placeholder="username_placeholder"
            maxlength="40"
            required
            autofocus
          >
          <label for="password" data-i18n="password">
            <?= clair_h(clair_t('password')) ?>
          </label>
          <input
            id="password"
            name="password"
            type="password"
            autocomplete="current-password"
            placeholder="<?= clair_h(clair_t('password_placeholder')) ?>"
            data-i18n-placeholder="password_placeholder"
            required
          >
          <p class="form-error" id="login-error" role="alert" hidden></p>
          <button
            class="primary-button full-button"
            type="submit"
            data-i18n="login_submit"
          >
            <?= clair_h(clair_t('login_submit')) ?>
          </button>
        </form>
        <p class="security-note">
          <span aria-hidden="true">●</span>
          <span data-i18n="private_nas"><?= clair_h(clair_t('private_nas')) ?></span>
        </p>
        <p class="belgian-pride" data-i18n="belgian_pride">
          <?= clair_h(clair_t('belgian_pride')) ?>
        </p>
      </section>
    </main>
  </body>
</html>

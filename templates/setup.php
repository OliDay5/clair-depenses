<!doctype html>
<html
  lang="<?= clair_h(clair_html_language()) ?>"
  data-i18n-page-title="page_title_setup"
>
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta
      name="description"
      content="<?= clair_h(clair_t('meta_description_setup')) ?>"
      data-i18n-content="meta_description_setup"
    >
    <title><?= clair_h(clair_t('page_title_setup')) ?></title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/app.js" defer></script>
  </head>
  <body>
    <main
      class="login-page setup-page"
      data-i18n-state="<?= clair_h(clair_i18n_state_json()) ?>"
      data-setup-csrf-token="<?= clair_h($csrfToken) ?>"
    >
      <div class="login-orb login-orb-one" aria-hidden="true"></div>
      <div class="login-orb login-orb-two" aria-hidden="true"></div>
      <section class="login-card setup-card" aria-labelledby="setup-title">
        <div class="auth-toolbar">
          <?php require __DIR__ . '/language-switcher.php'; ?>
        </div>
        <div class="brand-mark" aria-hidden="true">C</div>
        <p class="eyebrow" data-i18n="setup_eyebrow">
          <?= clair_h(clair_t('setup_eyebrow')) ?>
        </p>
        <h1 id="setup-title" data-i18n="setup_title">
          <?= clair_h(clair_t('setup_title')) ?>
        </h1>
        <p class="login-intro" data-i18n="setup_intro">
          <?= clair_h(clair_t('setup_intro')) ?>
        </p>

        <?php if ($setupAvailable): ?>
          <form id="setup-form" method="post" action="/api/setup">
            <label for="setup-token" data-i18n="setup_token">
              <?= clair_h(clair_t('setup_token')) ?>
            </label>
            <input
              id="setup-token"
              name="setupToken"
              type="password"
              autocomplete="off"
              placeholder="<?= clair_h(clair_t('setup_token_placeholder')) ?>"
              data-i18n-placeholder="setup_token_placeholder"
              required
              autofocus
            >
            <p class="field-help">
              <span data-i18n="setup_token_help_before"><?= clair_h(clair_t('setup_token_help_before')) ?></span>
              <code>docker logs clair-depenses</code>.
              <span data-i18n="setup_token_help_after"><?= clair_h(clair_t('setup_token_help_after')) ?></span>
              <code>CLAIR_SETUP_TOKEN</code>.
            </p>
            <div class="setup-code-tools">
              <button
                class="secondary-button"
                id="setup-log-code"
                type="button"
                data-i18n="setup_log_code"
              >
                <?= clair_h(clair_t('setup_log_code')) ?>
              </button>
              <p
                class="setup-code-status"
                id="setup-log-code-status"
                role="status"
                aria-live="polite"
                hidden
              ></p>
              <p class="field-help">
                <span data-i18n="setup_terminal_help"><?= clair_h(clair_t('setup_terminal_help')) ?></span>
                <code>cat /app/data/.clair-setup-token</code>
              </p>
            </div>

            <div class="form-grid setup-grid">
              <label>
                <span data-i18n="display_name"><?= clair_h(clair_t('display_name')) ?></span>
                <input
                  id="setup-display-name"
                  name="displayName"
                  type="text"
                  autocomplete="name"
                  maxlength="80"
                  placeholder="<?= clair_h(clair_t('display_name_placeholder')) ?>"
                  data-i18n-placeholder="display_name_placeholder"
                  required
                >
              </label>
              <label>
                <span data-i18n="username"><?= clair_h(clair_t('username')) ?></span>
                <input
                  id="setup-username"
                  name="username"
                  type="text"
                  autocomplete="username"
                  minlength="3"
                  maxlength="40"
                  pattern="[A-Za-z0-9][A-Za-z0-9._-]*"
                  placeholder="<?= clair_h(clair_t('username_example')) ?>"
                  data-i18n-placeholder="username_example"
                  required
                >
              </label>
              <label>
                <span data-i18n="password"><?= clair_h(clair_t('password')) ?></span>
                <input
                  id="setup-password"
                  name="password"
                  type="password"
                  autocomplete="new-password"
                  minlength="12"
                  maxlength="256"
                  required
                >
              </label>
              <label>
                <span data-i18n="password_confirmation"><?= clair_h(clair_t('password_confirmation')) ?></span>
                <input
                  id="setup-password-confirmation"
                  name="passwordConfirmation"
                  type="password"
                  autocomplete="new-password"
                  minlength="12"
                  maxlength="256"
                  required
                >
              </label>
            </div>

            <p class="form-error" id="setup-error" role="alert" hidden></p>
            <button
              class="primary-button full-button"
              type="submit"
              data-i18n="setup_submit"
            >
              <?= clair_h(clair_t('setup_submit')) ?>
            </button>
          </form>
        <?php else: ?>
          <div class="setup-blocked" role="alert">
            <strong data-i18n="setup_missing_title">
              <?= clair_h(clair_t('setup_missing_title')) ?>
            </strong>
            <p>
              <span data-i18n="setup_missing_text_before"><?= clair_h(clair_t('setup_missing_text_before')) ?></span>
              <code>CLAIR_SETUP_TOKEN</code>
              <span data-i18n="setup_missing_text_after"><?= clair_h(clair_t('setup_missing_text_after')) ?></span>
            </p>
          </div>
        <?php endif; ?>

        <p class="security-note">
          <span aria-hidden="true">●</span>
          <span data-i18n="setup_security"><?= clair_h(clair_t('setup_security')) ?></span>
        </p>
        <p class="belgian-pride" data-i18n="belgian_pride">
          <?= clair_h(clair_t('belgian_pride')) ?>
        </p>
      </section>
    </main>
  </body>
</html>

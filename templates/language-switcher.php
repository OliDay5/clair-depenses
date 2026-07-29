<?php
$languageOptions = clair_supported_languages();
$selectedLanguage = clair_language_code();
?>
<label class="language-switcher">
  <span class="sr-only" data-i18n="language_selector_label">
    <?= clair_h(clair_t('language_selector_label')) ?>
  </span>
  <select
    data-language-select
    aria-label="<?= clair_h(clair_t('language_selector_label')) ?>"
    title="<?= clair_h($languageOptions[$selectedLanguage]['name']) ?>"
    data-i18n-aria-label="language_selector_label"
  >
    <?php foreach ($languageOptions as $code => $language): ?>
      <option
        value="<?= clair_h($code) ?>"
        title="<?= clair_h($language['name']) ?>"
        aria-label="<?= clair_h($language['name']) ?>"
        <?= $code === $selectedLanguage ? 'selected' : '' ?>
      ><?= clair_h($language['flag']) ?></option>
    <?php endforeach; ?>
  </select>
</label>

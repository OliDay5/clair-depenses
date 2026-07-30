<?php
$categoryByName = [];
foreach ($categories as $category) {
    $categoryByName[(string) $category['name']] = $category;
}
$categoryMonthlyTotal = array_reduce(
    $categoryBreakdown,
    static function (int $sum, array $item): int {
        return $sum + (int) $item['totalCents'];
    },
    0
);
$maxCategoryTotal = max(array_merge(
    [1],
    array_map(static function (array $item): int {
        return (int) $item['totalCents'];
    }, $categoryBreakdown)
));
$maxForecast = max(array_merge(
    [1],
    array_map(static function (array $month): int {
        return (int) $month['totalCents'];
    }, $forecast)
));
$forecastSegmentsByMonth = [];
foreach ($forecast as $month) {
    $segments = [];
    $categoryTotals = is_array($month['categoryTotals'] ?? null)
        ? $month['categoryTotals']
        : [];
    foreach ($categories as $category) {
        $name = (string) $category['name'];
        $totalCents = (int) ($categoryTotals[$name] ?? 0);
        if ($totalCents <= 0) {
            continue;
        }
        $segments[] = [
            'name' => $name,
            'label' => clair_category_label($name),
            'color' => (string) $category['color'],
            'totalCents' => $totalCents,
        ];
    }
    $missingTotal = 0;
    foreach ($categoryTotals as $name => $totalCents) {
        if (!isset($categoryByName[(string) $name])) {
            $missingTotal += (int) $totalCents;
        }
    }
    if ($missingTotal > 0) {
        $segments[] = [
            'name' => '',
            'label' => clair_t('uncategorized'),
            'color' => '#C9344D',
            'totalCents' => $missingTotal,
        ];
    }
    $forecastSegmentsByMonth[(string) $month['key']] = $segments;
}
$upcomingTotal = array_reduce(
    $nextDue,
    static function (int $sum, array $item): int {
        return $sum + (int) $item['expense']['amountCents'];
    },
    0
);
$timelineByDay = [];
$lateMonthTotal = 0;
foreach ($monthlyTimeline as $expense) {
    $day = (int) $expense['paymentDay'];
    if (!isset($timelineByDay[$day])) {
        $timelineByDay[$day] = [
            'totalCents' => 0,
            'expenses' => [],
        ];
    }
    $timelineByDay[$day]['totalCents'] += (int) $expense['amountCents'];
    $timelineByDay[$day]['expenses'][] = $expense;
    if ($day >= 21) {
        $lateMonthTotal += (int) $expense['amountCents'];
    }
}
$stateJson = json_encode(
    [
        'expenses' => $expenses,
        'categories' => $categories,
        'csrfToken' => $csrfToken,
        'horizon' => $horizon,
        'currentUser' => $currentUser,
        'canEditExpenses' => $canEditExpenses,
        'canManageCategories' => $canManageCategories,
        'canManageUsers' => $canManageUsers,
    ],
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES |
    JSON_INVALID_UTF8_SUBSTITUTE
);
?>
<!doctype html>
<html
  lang="<?= clair_h(clair_html_language()) ?>"
  data-i18n-page-title="page_title_dashboard"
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
    <title><?= clair_h(clair_t('page_title_dashboard')) ?></title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/app.js" defer></script>
  </head>
  <body>
    <main
      class="app-shell"
      id="clair-app"
      data-state="<?= clair_h($stateJson ?: '{}') ?>"
      data-i18n-state="<?= clair_h(clair_i18n_state_json()) ?>"
    >
      <header class="topbar">
        <a
          class="brand"
          href="#overview"
          aria-label="<?= clair_h(clair_t('brand_home')) ?>"
          data-i18n-aria-label="brand_home"
        >
          <span class="brand-mark small-mark">C</span>
          <span>Clair</span>
        </a>
        <nav
          class="main-nav"
          aria-label="<?= clair_h(clair_t('nav_label')) ?>"
          data-i18n-aria-label="nav_label"
        >
          <a class="active" href="#overview" data-i18n="nav_overview"><?= clair_h(clair_t('nav_overview')) ?></a>
          <a href="#monthly-timeline" data-i18n="nav_calendar"><?= clair_h(clair_t('nav_calendar')) ?></a>
          <a href="#category-breakdown" data-i18n="nav_categories"><?= clair_h(clair_t('nav_categories')) ?></a>
          <a href="#expenses" data-i18n="nav_expenses"><?= clair_h(clair_t('nav_expenses')) ?></a>
          <a href="#simulator" data-i18n="nav_simulator"><?= clair_h(clair_t('nav_simulator')) ?></a>
        </nav>
        <div class="topbar-actions">
          <?php require __DIR__ . '/language-switcher.php'; ?>
          <span class="user-chip" title="<?= clair_h((string) $currentUser['username']) ?>">
            <?= clair_h((string) $currentUser['displayName']) ?>
          </span>
          <a
            class="icon-button"
            href="/api/export"
            title="<?= clair_h(clair_t('export_data')) ?>"
            aria-label="<?= clair_h(clair_t('export_data')) ?>"
            data-i18n-title="export_data"
            data-i18n-aria-label="export_data"
          >↓</a>
          <?php if ($canManageUsers): ?>
            <button
              class="icon-button"
              type="button"
              data-action="manage-users"
              title="<?= clair_h(clair_t('manage_users')) ?>"
              aria-label="<?= clair_h(clair_t('manage_users')) ?>"
              data-i18n-title="manage_users"
              data-i18n-aria-label="manage_users"
            >⚙</button>
          <?php endif; ?>
          <button
            class="icon-button"
            type="button"
            data-action="logout"
            title="<?= clair_h(clair_t('logout')) ?>"
            aria-label="<?= clair_h(clair_t('logout')) ?>"
            data-i18n-title="logout"
            data-i18n-aria-label="logout"
          >↗</button>
          <?php if ($canEditExpenses): ?>
            <button class="primary-button" type="button" data-action="add">
              <span aria-hidden="true">＋</span>
              <span class="button-label" data-i18n="add"><?= clair_h(clair_t('add')) ?></span>
            </button>
          <?php endif; ?>
        </div>
      </header>

      <div class="content">
        <button class="notice" id="notice" type="button" hidden></button>

        <section class="hero" id="overview">
          <div>
            <p class="eyebrow" data-i18n="overview_eyebrow"><?= clair_h(clair_t('overview_eyebrow')) ?></p>
            <h1 data-i18n="overview_title"><?= clair_h(clair_t('overview_title')) ?></h1>
            <p class="hero-copy" data-i18n="overview_intro"><?= clair_h(clair_t('overview_intro')) ?></p>
          </div>
          <div
            class="horizon-control"
            aria-label="<?= clair_h(clair_t('forecast_horizon')) ?>"
            data-i18n-aria-label="forecast_horizon"
          >
            <?php foreach ([3, 6, 12, 24] as $item): ?>
              <button
                type="button"
                data-horizon="<?= $item ?>"
                class="<?= $item === $horizon ? 'selected' : '' ?>"
              ><?= clair_h(clair_t('months_count', ['count' => $item])) ?></button>
            <?php endforeach; ?>
          </div>
        </section>

        <section
          class="metric-grid"
          aria-label="<?= clair_h(clair_t('metrics_label')) ?>"
          data-i18n-aria-label="metrics_label"
        >
          <article class="metric-card featured">
            <p data-i18n="metric_monthly"><?= clair_h(clair_t('metric_monthly')) ?></p>
            <strong id="metric-monthly"><?= clair_h(clair_format_money($monthlyAverage)) ?></strong>
            <span id="metric-active-count">
              <?= clair_h(clair_t(
                  count($activeExpenses) === 1
                      ? 'active_expense_one'
                      : 'active_expense_many',
                  ['count' => count($activeExpenses)]
              )) ?>
            </span>
          </article>
          <article class="metric-card">
            <p data-i18n="metric_annual"><?= clair_h(clair_t('metric_annual')) ?></p>
            <strong id="metric-annual"><?= clair_h(clair_format_money($annualAverage)) ?></strong>
            <span data-i18n="metric_annual_help"><?= clair_h(clair_t('metric_annual_help')) ?></span>
          </article>
          <article class="metric-card">
            <p id="metric-horizon-label"><?= clair_h(clair_t('metric_horizon', ['count' => 12])) ?></p>
            <strong id="metric-horizon"><?= clair_h(clair_format_money($horizonTotal)) ?></strong>
            <span data-i18n="metric_horizon_help"><?= clair_h(clair_t('metric_horizon_help')) ?></span>
          </article>
          <article class="metric-card">
            <p data-i18n="metric_upcoming"><?= clair_h(clair_t('metric_upcoming')) ?></p>
            <strong id="metric-upcoming"><?= clair_h(clair_format_money($upcomingTotal)) ?></strong>
            <span id="metric-upcoming-count">
              <?= clair_h(clair_t(
                  count($nextDue) === 1
                      ? 'upcoming_payment_one'
                      : 'upcoming_payment_many',
                  ['count' => count($nextDue)]
              )) ?>
            </span>
          </article>
        </section>

        <section
          class="panel reserve-panel"
          id="monthly-reserve"
          aria-labelledby="monthly-reserve-title"
        >
          <div class="reserve-summary">
            <p class="eyebrow" data-i18n="reserve_eyebrow"><?= clair_h(clair_t('reserve_eyebrow')) ?></p>
            <h2 id="monthly-reserve-title" data-i18n="reserve_title"><?= clair_h(clair_t('reserve_title')) ?></h2>
            <p class="reserve-intro" data-i18n="reserve_intro"><?= clair_h(clair_t('reserve_intro')) ?></p>
            <div class="reserve-total-card">
              <span data-i18n="reserve_full_budget"><?= clair_h(clair_t('reserve_full_budget')) ?></span>
              <strong id="reserve-full-total"><?= clair_h(clair_format_money($monthlyAverage)) ?></strong>
            </div>
            <div class="reserve-split">
              <article>
                <span data-i18n="reserve_regular"><?= clair_h(clair_t('reserve_regular')) ?></span>
                <strong id="reserve-regular"><?= clair_h(clair_format_money($regularMonthly)) ?></strong>
              </article>
              <article class="accent">
                <span data-i18n="reserve_to_set_aside"><?= clair_h(clair_t('reserve_to_set_aside')) ?></span>
                <strong id="reserve-total"><?= clair_h(clair_format_money($monthlyReserve)) ?></strong>
              </article>
            </div>
          </div>
          <div class="reserve-details">
            <h3 data-i18n="reserve_details_title"><?= clair_h(clair_t('reserve_details_title')) ?></h3>
            <div id="reserve-content">
              <?php if ($monthlyReserveItems): ?>
                <div class="reserve-list" role="list">
                  <?php foreach ($monthlyReserveItems as $expense): ?>
                    <?php
                    $knownCategory = $categoryByName[
                        (string) ($expense['category'] ?? '')
                    ] ?? null;
                    $categoryColor = is_array($knownCategory)
                        ? (string) $knownCategory['color']
                        : '#C9344D';
                    $categoryName = is_array($knownCategory)
                        ? clair_category_label((string) $expense['category'])
                        : clair_t('uncategorized');
                    ?>
                    <article class="reserve-row" role="listitem">
                      <span
                        class="category-dot"
                        style="background: <?= clair_h($categoryColor) ?>"
                      ></span>
                      <div class="reserve-row-copy">
                        <strong><?= clair_h((string) $expense['name']) ?></strong>
                        <span class="<?= is_array($knownCategory) ? '' : 'missing-category' ?>">
                          <?= clair_h($categoryName) ?> ·
                          <?= clair_h(clair_frequency_label(
                              (int) $expense['frequencyCount'],
                              (string) $expense['frequencyUnit']
                          )) ?>
                        </span>
                        <small>
                          <?= clair_h(clair_t('reserve_due', [
                              'amount' => clair_format_money((int) $expense['amountCents']),
                              'date' => (string) $expense['nextDueDate'],
                          ])) ?>
                        </small>
                      </div>
                      <div class="reserve-row-amount">
                        <strong><?= clair_h(clair_format_money((int) $expense['monthlyReserveCents'])) ?></strong>
                        <span data-i18n="reserve_per_month"><?= clair_h(clair_t('reserve_per_month')) ?></span>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <p class="quiet-copy" data-i18n="reserve_empty"><?= clair_h(clair_t('reserve_empty')) ?></p>
              <?php endif; ?>
            </div>
          </div>
        </section>

        <section
          class="panel category-breakdown-panel"
          id="category-breakdown"
          aria-labelledby="category-breakdown-title"
        >
          <div class="panel-heading">
            <div>
              <p class="eyebrow" data-i18n="category_breakdown_eyebrow"><?= clair_h(clair_t('category_breakdown_eyebrow')) ?></p>
              <h2 id="category-breakdown-title" data-i18n="category_breakdown_title"><?= clair_h(clair_t('category_breakdown_title')) ?></h2>
              <p class="timeline-intro" data-i18n="category_breakdown_intro"><?= clair_h(clair_t('category_breakdown_intro')) ?></p>
            </div>
            <div class="category-heading-actions">
              <p class="panel-summary">
                <span data-i18n="metric_monthly"><?= clair_h(clair_t('metric_monthly')) ?></span>
                <strong id="category-breakdown-total"><?= clair_h(clair_format_money($categoryMonthlyTotal)) ?></strong>
              </p>
              <?php if ($canManageCategories): ?>
                <button
                  class="secondary-button"
                  type="button"
                  data-action="manage-categories"
                  data-i18n="manage_categories"
                ><?= clair_h(clair_t('manage_categories')) ?></button>
              <?php endif; ?>
            </div>
          </div>
          <div id="category-breakdown-content">
            <?php if ($categoryBreakdown): ?>
              <div class="category-breakdown-list" role="list">
                <?php foreach ($categoryBreakdown as $item): ?>
                  <?php
                  $isMissing = !empty($item['missing']);
                  $categoryLabel = $isMissing
                      ? clair_t('uncategorized')
                      : clair_category_label((string) $item['category']);
                  $width = max(
                      3,
                      ((int) $item['totalCents'] / $maxCategoryTotal) * 100
                  );
                  ?>
                  <article
                    class="category-breakdown-row<?= $isMissing ? ' missing' : '' ?>"
                    role="listitem"
                  >
                    <span
                      class="category-dot"
                      style="background: <?= clair_h((string) $item['color']) ?>"
                    ></span>
                    <strong><?= clair_h($categoryLabel) ?></strong>
                    <span class="category-breakdown-amount">
                      <?= clair_h(clair_format_money((int) $item['totalCents'])) ?>
                    </span>
                    <span class="category-breakdown-track" aria-hidden="true">
                      <span
                        class="category-breakdown-bar"
                        style="width: <?= round($width, 2) ?>%; background: <?= clair_h((string) $item['color']) ?>"
                      ></span>
                    </span>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <p class="quiet-copy" data-i18n="category_breakdown_empty"><?= clair_h(clair_t('category_breakdown_empty')) ?></p>
            <?php endif; ?>
          </div>
        </section>

        <section class="panel forecast-panel" aria-labelledby="forecast-title">
          <div class="panel-heading">
            <div>
              <p class="eyebrow" data-i18n="forecast_eyebrow"><?= clair_h(clair_t('forecast_eyebrow')) ?></p>
              <h2 id="forecast-title" data-i18n="forecast_title"><?= clair_h(clair_t('forecast_title')) ?></h2>
            </div>
            <p class="panel-summary">
              <span id="forecast-total-label"><?= clair_h(clair_t('forecast_total', ['count' => 12])) ?></span>
              <strong id="forecast-total"><?= clair_h(clair_format_money($horizonTotal)) ?></strong>
            </p>
          </div>
          <div id="forecast-content">
            <?php if ($horizonTotal > 0): ?>
              <div
                class="forecast-chart"
                role="list"
                aria-label="<?= clair_h(clair_t('forecast_chart_label')) ?>"
              >
                <?php foreach ($forecast as $month): ?>
                  <?php
                  $monthTotal = (int) $month['totalCents'];
                  $height = $monthTotal > 0
                      ? max(5, ($monthTotal / $maxForecast) * 100)
                      : 0;
                  $segments = $forecastSegmentsByMonth[
                      (string) $month['key']
                  ] ?? [];
                  ?>
                  <div class="chart-column" role="listitem">
                    <span class="chart-value">
                      <?= $monthTotal
                          ? clair_h(str_replace(',00', '', clair_format_money($monthTotal)))
                          : '—' ?>
                    </span>
                    <div class="chart-track">
                      <div class="chart-bar" style="height: <?= round($height, 2) ?>%">
                        <?php foreach ($segments as $segment): ?>
                          <?php
                          $share = $monthTotal > 0
                              ? ((int) $segment['totalCents'] / $monthTotal) * 100
                              : 0;
                          $tooltipLabel = (string) $segment['label'] .
                              ' — ' .
                              clair_format_money((int) $segment['totalCents']) .
                              ' — ' .
                              (string) $month['label'];
                          ?>
                          <button
                            class="chart-segment"
                            type="button"
                            style="--segment-height: <?= round($share, 4) ?>%; background: <?= clair_h((string) $segment['color']) ?>"
                            data-tooltip-category="<?= clair_h((string) $segment['label']) ?>"
                            data-tooltip-amount="<?= (int) $segment['totalCents'] ?>"
                            data-tooltip-month="<?= clair_h((string) $month['label']) ?>"
                            data-tooltip-color="<?= clair_h((string) $segment['color']) ?>"
                            aria-label="<?= clair_h($tooltipLabel) ?>"
                          ></button>
                        <?php endforeach; ?>
                      </div>
                    </div>
                    <span class="chart-label"><?= clair_h((string) $month['label']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
              <div
                class="forecast-tooltip"
                id="forecast-tooltip"
                role="tooltip"
                hidden
              ></div>
            <?php else: ?>
              <div class="empty-state">
                <span class="empty-symbol" aria-hidden="true">+</span>
                <strong data-i18n="forecast_empty_title"><?= clair_h(clair_t('forecast_empty_title')) ?></strong>
                <p data-i18n="forecast_empty_text"><?= clair_h(clair_t('forecast_empty_text')) ?></p>
                <?php if ($canEditExpenses): ?>
                  <button class="secondary-button" type="button" data-action="add">
                    <span data-i18n="add_expense"><?= clair_h(clair_t('add_expense')) ?></span>
                  </button>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </section>

        <section
          class="panel monthly-timeline-panel"
          id="monthly-timeline"
          aria-labelledby="monthly-timeline-title"
        >
          <div class="panel-heading">
            <div>
              <p class="eyebrow" data-i18n="timeline_eyebrow"><?= clair_h(clair_t('timeline_eyebrow')) ?></p>
              <h2 id="monthly-timeline-title" data-i18n="timeline_title"><?= clair_h(clair_t('timeline_title')) ?></h2>
              <p class="timeline-intro" data-i18n="timeline_intro"><?= clair_h(clair_t('timeline_intro')) ?></p>
            </div>
            <p class="panel-summary">
              <span data-i18n="timeline_after_twenty"><?= clair_h(clair_t('timeline_after_twenty')) ?></span>
              <strong id="late-month-total"><?= clair_h(clair_format_money($lateMonthTotal)) ?></strong>
            </p>
          </div>
          <div id="monthly-timeline-content">
            <?php if ($monthlyTimeline): ?>
              <div
                class="month-timeline"
                role="img"
                aria-label="<?= clair_h(clair_t('timeline_chart_label')) ?>"
              >
                <div class="timeline-scale" aria-hidden="true">
                  <span style="left: 0%">1</span>
                  <span style="left: 30%">10</span>
                  <span style="left: 63.33%">20</span>
                  <span style="left: 100%">31</span>
                </div>
                <div class="timeline-rail">
                  <?php foreach ($timelineByDay as $day => $group): ?>
                    <?php $position = (($day - 1) / 30) * 100; ?>
                    <span class="timeline-marker" style="left: <?= round($position, 2) ?>%">
                      <span class="timeline-bubble">
                        <?= clair_h(clair_format_money((int) $group['totalCents'])) ?>
                      </span>
                      <span class="timeline-dot"></span>
                      <span class="timeline-marker-day"><?= $day ?></span>
                    </span>
                  <?php endforeach; ?>
                </div>
              </div>
              <div class="timeline-payments" role="list">
                <?php foreach ($monthlyTimeline as $expense): ?>
                  <?php
                  $expenseCategory = $categoryByName[
                      (string) $expense['category']
                  ] ?? null;
                  ?>
                  <article class="timeline-payment" role="listitem">
                    <span class="timeline-day"><?= (int) $expense['paymentDay'] ?></span>
                    <span
                      class="category-dot"
                      style="background: <?= clair_h(
                          (string) ($expenseCategory['color'] ?? '#C9344D')
                      ) ?>"
                    ></span>
                    <span class="timeline-payment-name">
                      <strong><?= clair_h((string) $expense['name']) ?></strong>
                      <small class="<?= $expenseCategory === null ? 'missing-category' : '' ?>">
                        <?= clair_h(
                            $expenseCategory === null
                                ? clair_t('uncategorized')
                                : clair_category_label((string) $expense['category'])
                        ) ?>
                      </small>
                    </span>
                    <strong><?= clair_h(clair_format_money((int) $expense['amountCents'])) ?></strong>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="timeline-empty">
                <span class="empty-symbol" aria-hidden="true">⌁</span>
                <div>
                  <strong data-i18n="timeline_empty_title"><?= clair_h(clair_t('timeline_empty_title')) ?></strong>
                  <p data-i18n="timeline_empty_text"><?= clair_h(clair_t('timeline_empty_text')) ?></p>
                </div>
                <?php if ($canEditExpenses): ?>
                  <button class="secondary-button" type="button" data-action="add">
                    <span data-i18n="add_expense"><?= clair_h(clair_t('add_expense')) ?></span>
                  </button>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </section>

        <section class="dashboard-columns">
          <div class="panel expenses-panel" id="expenses">
            <div class="panel-heading compact">
              <div>
                <p class="eyebrow" data-i18n="inventory_eyebrow"><?= clair_h(clair_t('inventory_eyebrow')) ?></p>
                <h2 data-i18n="inventory_title"><?= clair_h(clair_t('inventory_title')) ?></h2>
              </div>
              <label class="search-field">
                <span aria-hidden="true">⌕</span>
                <span class="sr-only" data-i18n="search"><?= clair_h(clair_t('search')) ?></span>
                <input
                  id="expense-search"
                  type="search"
                  placeholder="<?= clair_h(clair_t('search')) ?>"
                  aria-label="<?= clair_h(clair_t('search')) ?>"
                  data-i18n-placeholder="search"
                  data-i18n-aria-label="search"
                >
              </label>
            </div>
            <div id="expenses-content">
              <?php if ($expenses): ?>
                <div class="expense-list">
                  <?php foreach ($expenses as $expense): ?>
                    <?php
                    $expenseCategory = $categoryByName[
                        (string) $expense['category']
                    ] ?? null;
                    ?>
                    <article class="expense-row <?= $expense['active'] ? '' : 'inactive' ?>">
                      <span
                        class="category-dot"
                        style="background: <?= clair_h(
                            (string) ($expenseCategory['color'] ?? '#C9344D')
                        ) ?>"
                      ></span>
                      <div class="expense-name">
                        <strong><?= clair_h((string) $expense['name']) ?></strong>
                        <span>
                          <span class="<?= $expenseCategory === null ? 'missing-category' : '' ?>">
                            <?= clair_h(
                                $expenseCategory === null
                                    ? clair_t('uncategorized')
                                    : clair_category_label((string) $expense['category'])
                            ) ?>
                          </span> ·
                          <?= clair_h(clair_frequency_label(
                              (int) $expense['frequencyCount'],
                              (string) $expense['frequencyUnit']
                          )) ?>
                          <?php if ($expense['paymentDay'] !== null): ?>
                            · <?= clair_h(clair_t('payment_day_short', ['day' => (int) $expense['paymentDay']])) ?>
                          <?php endif; ?>
                        </span>
                      </div>
                      <div class="expense-amount">
                        <strong><?= clair_h(clair_format_money((int) $expense['amountCents'])) ?></strong>
                        <span>
                          <?= clair_h(clair_t('monthly_approx', [
                              'amount' => clair_format_money(clair_monthly_average_cents($expense)),
                          ])) ?>
                        </span>
                      </div>
                      <?php if ($canEditExpenses): ?>
                        <div class="row-actions">
                          <button type="button" data-action="edit" data-id="<?= clair_h((string) $expense['id']) ?>">
                            <?= clair_h(clair_t('edit')) ?>
                          </button>
                          <button
                            type="button"
                            class="danger-link"
                            data-action="delete"
                            data-id="<?= clair_h((string) $expense['id']) ?>"
                          ><?= clair_h(clair_t('delete')) ?></button>
                        </div>
                      <?php endif; ?>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="empty-state">
                  <span class="empty-symbol" aria-hidden="true">+</span>
                  <strong data-i18n="first_expense"><?= clair_h(clair_t('first_expense')) ?></strong>
                  <p data-i18n="first_expense_help"><?= clair_h(clair_t('first_expense_help')) ?></p>
                  <?php if ($canEditExpenses): ?>
                    <button class="secondary-button" type="button" data-action="add">
                      <span data-i18n="add_expense"><?= clair_h(clair_t('add_expense')) ?></span>
                    </button>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <aside class="panel upcoming-panel" aria-labelledby="upcoming-title">
            <div class="panel-heading compact">
              <div>
                <p class="eyebrow" data-i18n="upcoming_eyebrow"><?= clair_h(clair_t('upcoming_eyebrow')) ?></p>
                <h2 id="upcoming-title" data-i18n="upcoming_title"><?= clair_h(clair_t('upcoming_title')) ?></h2>
              </div>
            </div>
            <div id="upcoming-content">
              <?php if ($nextDue): ?>
                <div class="upcoming-list">
                  <?php foreach (array_slice($nextDue, 0, 5) as $item): ?>
                    <div class="upcoming-row">
                      <span class="date-badge">
                        <strong><?= $item['due']->format('d') ?></strong>
                        <?= clair_h(clair_month_label($item['due'], 12)) ?>
                      </span>
                      <span class="upcoming-name"><?= clair_h((string) $item['expense']['name']) ?></span>
                      <strong><?= clair_h(clair_format_money((int) $item['expense']['amountCents'])) ?></strong>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <p class="quiet-copy" data-i18n="no_upcoming"><?= clair_h(clair_t('no_upcoming')) ?></p>
              <?php endif; ?>
            </div>
          </aside>
        </section>

        <section class="panel simulator-panel" id="simulator">
          <div class="simulator-copy">
            <p class="eyebrow" data-i18n="simulator_eyebrow"><?= clair_h(clair_t('simulator_eyebrow')) ?></p>
            <h2 data-i18n="simulator_title"><?= clair_h(clair_t('simulator_title')) ?></h2>
            <p data-i18n="simulator_intro"><?= clair_h(clair_t('simulator_intro')) ?></p>
          </div>
          <div class="simulator-form">
            <label>
              <span data-i18n="amount"><?= clair_h(clair_t('amount')) ?></span>
              <span class="money-input">
                <input
                  id="simulation-amount"
                  inputmode="decimal"
                  value="19,99"
                  aria-label="<?= clair_h(clair_t('amount')) ?>"
                  data-i18n-aria-label="amount"
                >
                <span>€</span>
              </span>
            </label>
            <label>
              <span data-i18n="frequency"><?= clair_h(clair_t('frequency')) ?></span>
              <span class="frequency-input">
                <input
                  id="simulation-count"
                  type="number"
                  min="1"
                  max="365"
                  value="1"
                  aria-label="<?= clair_h(clair_t('frequency_count_label')) ?>"
                  data-i18n-aria-label="frequency_count_label"
                >
                <select
                  id="simulation-unit"
                  aria-label="<?= clair_h(clair_t('frequency_unit_label')) ?>"
                  data-i18n-aria-label="frequency_unit_label"
                >
                  <option value="day" data-i18n="unit_days"><?= clair_h(clair_t('unit_days')) ?></option>
                  <option value="week" data-i18n="unit_weeks"><?= clair_h(clair_t('unit_weeks')) ?></option>
                  <option value="month" data-i18n="unit_months" selected><?= clair_h(clair_t('unit_months')) ?></option>
                  <option value="year" data-i18n="unit_years"><?= clair_h(clair_t('unit_years')) ?></option>
                </select>
              </span>
            </label>
          </div>
          <div class="simulation-results">
            <div>
              <span data-i18n="impact_monthly"><?= clair_h(clair_t('impact_monthly')) ?></span>
              <strong id="simulation-monthly">+ 19,99 €</strong>
              <small id="simulation-new-total">
                <?= clair_h(clair_t('new_total', [
                    'amount' => clair_format_money($monthlyAverage + 1999),
                ])) ?>
              </small>
            </div>
            <div>
              <span id="simulation-horizon-label"><?= clair_h(clair_t('impact_horizon', ['count' => 12])) ?></span>
              <strong id="simulation-horizon">+ 239,88 €</strong>
              <small data-i18n="frequency_help"><?= clair_h(clair_t('frequency_help')) ?></small>
            </div>
          </div>
        </section>

        <footer>
          <span data-i18n="footer_private"><?= clair_h(clair_t('footer_private')) ?></span>
          <span class="footer-pride" data-i18n="belgian_pride"><?= clair_h(clair_t('belgian_pride')) ?></span>
          <span data-i18n="footer_version"><?= clair_h(clair_t('footer_version')) ?></span>
        </footer>
      </div>

      <div class="modal-backdrop" id="expense-modal" role="presentation" hidden>
        <section
          class="expense-modal"
          role="dialog"
          aria-modal="true"
          aria-labelledby="expense-form-title"
        >
          <div class="modal-heading">
            <div>
              <p class="eyebrow" id="expense-form-eyebrow"><?= clair_h(clair_t('new_expense')) ?></p>
              <h2 id="expense-form-title"><?= clair_h(clair_t('add_commitment')) ?></h2>
            </div>
            <button
              class="close-button"
              type="button"
              data-action="close-modal"
              aria-label="<?= clair_h(clair_t('close')) ?>"
              data-i18n-aria-label="close"
            >×</button>
          </div>
          <form class="expense-form" id="expense-form">
            <input type="hidden" id="expense-id">
            <div class="form-grid">
              <label class="span-two" for="expense-name">
                <span data-i18n="expense_name"><?= clair_h(clair_t('expense_name')) ?></span>
                <input
                  id="expense-name"
                  placeholder="<?= clair_h(clair_t('expense_name_placeholder')) ?>"
                  data-i18n-placeholder="expense_name_placeholder"
                  maxlength="120"
                  required
                >
              </label>
              <label for="expense-amount">
                <span data-i18n="amount"><?= clair_h(clair_t('amount')) ?></span>
                <span class="money-input">
                  <input id="expense-amount" inputmode="decimal" placeholder="19,99" required>
                  <span>€</span>
                </span>
              </label>
              <label for="expense-category">
                <span data-i18n="category"><?= clair_h(clair_t('category')) ?></span>
                <select id="expense-category" required>
                  <option value="" disabled data-i18n="uncategorized">
                    <?= clair_h(clair_t('uncategorized')) ?>
                  </option>
                  <?php foreach ($categories as $category): ?>
                    <option
                      value="<?= clair_h((string) $category['name']) ?>"
                      data-i18n="<?= clair_h(
                          clair_category_translation_key(
                              (string) $category['name']
                          ) ?? ''
                      ) ?>"
                      <?= $category['name'] === 'Streaming' ? ' selected' : '' ?>
                    >
                      <?= clair_h(clair_category_label((string) $category['name'])) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label for="expense-frequency-count">
                <span data-i18n="every"><?= clair_h(clair_t('every')) ?></span>
                <input id="expense-frequency-count" type="number" min="1" max="365" value="1" required>
              </label>
              <label for="expense-frequency-unit">
                <span data-i18n="unit"><?= clair_h(clair_t('unit')) ?></span>
                <select id="expense-frequency-unit">
                  <option value="day" data-i18n="unit_days"><?= clair_h(clair_t('unit_days')) ?></option>
                  <option value="week" data-i18n="unit_weeks"><?= clair_h(clair_t('unit_weeks')) ?></option>
                  <option value="month" data-i18n="unit_months" selected><?= clair_h(clair_t('unit_months')) ?></option>
                  <option value="year" data-i18n="unit_years"><?= clair_h(clair_t('unit_years')) ?></option>
                </select>
              </label>
              <label id="expense-payment-day-field" for="expense-payment-day">
                <span data-i18n="usual_day"><?= clair_h(clair_t('usual_day')) ?></span>
                <input
                  id="expense-payment-day"
                  type="number"
                  min="1"
                  max="31"
                  value="<?= (int) gmdate('j') ?>"
                  required
                >
                <small data-i18n="usual_day_help"><?= clair_h(clair_t('usual_day_help')) ?></small>
              </label>
              <label for="expense-next-due-date">
                <span data-i18n="next_due"><?= clair_h(clair_t('next_due')) ?></span>
                <input id="expense-next-due-date" type="date" value="<?= gmdate('Y-m-d') ?>" required>
              </label>
              <label for="expense-end-date">
                <span data-i18n="end_date"><?= clair_h(clair_t('end_date')) ?></span>
                <small data-i18n="optional"><?= clair_h(clair_t('optional')) ?></small>
                <input id="expense-end-date" type="date">
              </label>
              <label class="span-two" for="expense-notes">
                <span data-i18n="notes"><?= clair_h(clair_t('notes')) ?></span>
                <small data-i18n="optional"><?= clair_h(clair_t('optional')) ?></small>
                <textarea
                  id="expense-notes"
                  maxlength="1000"
                  rows="3"
                  placeholder="<?= clair_h(clair_t('notes_placeholder')) ?>"
                  data-i18n-placeholder="notes_placeholder"
                ></textarea>
              </label>
            </div>
            <label class="switch-row">
              <input id="expense-active" type="checkbox" checked>
              <span>
                <strong data-i18n="active_expense"><?= clair_h(clair_t('active_expense')) ?></strong>
                <small data-i18n="active_expense_help"><?= clair_h(clair_t('active_expense_help')) ?></small>
              </span>
            </label>
            <p class="form-error" id="expense-form-error" role="alert" hidden></p>
            <div class="modal-actions">
              <button type="button" class="secondary-button" data-action="close-modal" data-i18n="cancel"><?= clair_h(clair_t('cancel')) ?></button>
              <button class="primary-button" type="submit" data-i18n="save"><?= clair_h(clair_t('save')) ?></button>
            </div>
          </form>
        </section>
      </div>

      <?php if ($canManageCategories): ?>
        <div class="modal-backdrop" id="categories-modal" role="presentation" hidden>
          <section
            class="expense-modal categories-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="categories-title"
          >
            <div class="modal-heading">
              <div>
                <p class="eyebrow" data-i18n="categories_eyebrow"><?= clair_h(clair_t('categories_eyebrow')) ?></p>
                <h2 id="categories-title" data-i18n="categories_title"><?= clair_h(clair_t('categories_title')) ?></h2>
              </div>
              <button
                class="close-button"
                type="button"
                data-action="close-categories"
                aria-label="<?= clair_h(clair_t('close')) ?>"
                data-i18n-aria-label="close"
              >×</button>
            </div>

            <div class="categories-layout">
              <section aria-labelledby="categories-list-title">
                <div class="users-section-heading">
                  <div>
                    <h3 id="categories-list-title" data-i18n="categories_list_title"><?= clair_h(clair_t('categories_list_title')) ?></h3>
                    <p data-i18n="categories_help"><?= clair_h(clair_t('categories_help')) ?></p>
                  </div>
                  <button
                    class="secondary-button"
                    type="button"
                    data-action="new-category"
                    data-i18n="add"
                  ><?= clair_h(clair_t('add')) ?></button>
                </div>
                <div class="category-list" id="categories-list" aria-live="polite"></div>
              </section>

              <form class="expense-form category-form" id="category-form">
                <input type="hidden" id="category-id">
                <div>
                  <p class="eyebrow" id="category-form-eyebrow"><?= clair_h(clair_t('new_category')) ?></p>
                  <h3 id="category-form-title"><?= clair_h(clair_t('add_category')) ?></h3>
                </div>
                <div class="form-grid">
                  <label for="category-name">
                    <span data-i18n="category_name"><?= clair_h(clair_t('category_name')) ?></span>
                    <input id="category-name" maxlength="80" required>
                  </label>
                  <label for="category-color">
                    <span data-i18n="category_color"><?= clair_h(clair_t('category_color')) ?></span>
                    <input id="category-color" type="color" value="#6758D9" required>
                  </label>
                </div>
                <p class="form-error" id="category-form-error" role="alert" hidden></p>
                <div class="modal-actions">
                  <button
                    type="button"
                    class="secondary-button"
                    data-action="reset-category-form"
                    data-i18n="cancel"
                  ><?= clair_h(clair_t('cancel')) ?></button>
                  <button class="primary-button" type="submit" data-i18n="save">
                    <?= clair_h(clair_t('save')) ?>
                  </button>
                </div>
              </form>
            </div>
          </section>
        </div>
      <?php endif; ?>

      <?php if ($canManageUsers): ?>
        <div class="modal-backdrop" id="users-modal" role="presentation" hidden>
          <section
            class="expense-modal users-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="users-title"
          >
            <div class="modal-heading">
              <div>
                <p class="eyebrow" data-i18n="users_eyebrow"><?= clair_h(clair_t('users_eyebrow')) ?></p>
                <h2 id="users-title" data-i18n="users_title"><?= clair_h(clair_t('users_title')) ?></h2>
              </div>
              <button
                class="close-button"
                type="button"
                data-action="close-users"
                aria-label="<?= clair_h(clair_t('close')) ?>"
                data-i18n-aria-label="close"
              >×</button>
            </div>

            <div class="users-layout">
              <section aria-labelledby="users-list-title">
                <div class="users-section-heading">
                  <div>
                    <h3 id="users-list-title" data-i18n="authorized_people"><?= clair_h(clair_t('authorized_people')) ?></h3>
                    <p data-i18n="authorized_people_help"><?= clair_h(clair_t('authorized_people_help')) ?></p>
                  </div>
                  <button
                    class="secondary-button"
                    type="button"
                    data-action="new-user"
                    data-i18n="add"
                  ><?= clair_h(clair_t('add')) ?></button>
                </div>
                <div class="user-list" id="users-list" aria-live="polite">
                  <p class="quiet-copy" data-i18n="loading_users"><?= clair_h(clair_t('loading_users')) ?></p>
                </div>
              </section>

              <form
                class="expense-form user-form"
                id="user-form"
                method="post"
                action="/api/users"
              >
                <input type="hidden" id="user-id">
                <div>
                  <p class="eyebrow" id="user-form-eyebrow"><?= clair_h(clair_t('new_account')) ?></p>
                  <h3 id="user-form-title"><?= clair_h(clair_t('add_person')) ?></h3>
                </div>
                <div class="form-grid">
                  <label for="user-display-name">
                    <span data-i18n="display_name"><?= clair_h(clair_t('display_name')) ?></span>
                    <input id="user-display-name" maxlength="80" required>
                  </label>
                  <label for="user-username">
                    <span data-i18n="username"><?= clair_h(clair_t('username')) ?></span>
                    <input
                      id="user-username"
                      minlength="3"
                      maxlength="40"
                      pattern="[A-Za-z0-9][A-Za-z0-9._-]*"
                      required
                    >
                  </label>
                  <label for="user-role">
                    <span data-i18n="role"><?= clair_h(clair_t('role')) ?></span>
                    <select id="user-role">
                      <option value="member" data-i18n="role_member_option"><?= clair_h(clair_t('role_member_option')) ?></option>
                      <option value="viewer" data-i18n="role_viewer"><?= clair_h(clair_t('role_viewer')) ?></option>
                      <option value="admin" data-i18n="role_admin"><?= clair_h(clair_t('role_admin')) ?></option>
                    </select>
                  </label>
                  <label for="user-password">
                    <span data-i18n="password"><?= clair_h(clair_t('password')) ?></span>
                    <input
                      id="user-password"
                      type="password"
                      autocomplete="new-password"
                      minlength="12"
                      maxlength="256"
                    >
                    <small id="user-password-help"><?= clair_h(clair_t('password_minimum')) ?></small>
                  </label>
                  <label for="user-password-confirmation">
                    <span data-i18n="password_confirmation"><?= clair_h(clair_t('password_confirmation')) ?></span>
                    <input
                      id="user-password-confirmation"
                      type="password"
                      autocomplete="new-password"
                      minlength="12"
                      maxlength="256"
                    >
                  </label>
                </div>
                <label class="switch-row">
                  <input id="user-active" type="checkbox" checked>
                  <span>
                    <strong data-i18n="account_active"><?= clair_h(clair_t('account_active')) ?></strong>
                    <small data-i18n="account_active_help"><?= clair_h(clair_t('account_active_help')) ?></small>
                  </span>
                </label>
                <p class="form-error" id="user-form-error" role="alert" hidden></p>
                <div class="modal-actions user-form-actions">
                  <button
                    type="button"
                    class="secondary-button"
                    data-action="reset-user-form"
                    data-i18n="cancel"
                  ><?= clair_h(clair_t('cancel')) ?></button>
                  <button class="primary-button" type="submit" data-i18n="save">
                    <?= clair_h(clair_t('save')) ?>
                  </button>
                </div>
              </form>
            </div>
          </section>
        </div>
      <?php endif; ?>
    </main>
  </body>
</html>

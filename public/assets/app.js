(() => {
  "use strict";

  const i18nHost = document.querySelector("[data-i18n-state]");
  let i18nState = {
    current: "fr",
    languages: {},
    catalogs: { fr: {} },
  };
  try {
    i18nState = JSON.parse(i18nHost?.dataset.i18nState || "{}");
  } catch {
    i18nState = {
      current: "fr",
      languages: {},
      catalogs: { fr: {} },
    };
  }

  function t(key, replacements = {}) {
    let value =
      i18nState.catalogs?.[i18nState.current]?.[key] ??
      i18nState.catalogs?.fr?.[key] ??
      key;
    Object.entries(replacements).forEach(([name, replacement]) => {
      value = value.replaceAll(`:${name}`, String(replacement));
    });
    return value;
  }

  function currentLocale() {
    return (
      i18nState.languages?.[i18nState.current]?.locale ||
      i18nState.languages?.fr?.locale ||
      "fr-BE"
    );
  }

  function applyTranslations(scope = document) {
    scope.querySelectorAll("[data-i18n]").forEach((element) => {
      element.textContent = t(element.dataset.i18n);
    });
    [
      ["data-i18n-placeholder", "placeholder"],
      ["data-i18n-title", "title"],
      ["data-i18n-aria-label", "aria-label"],
      ["data-i18n-content", "content"],
    ].forEach(([dataAttribute, targetAttribute]) => {
      scope.querySelectorAll(`[${dataAttribute}]`).forEach((element) => {
        element.setAttribute(
          targetAttribute,
          t(element.getAttribute(dataAttribute)),
        );
      });
    });
    document.documentElement.lang =
      i18nState.languages?.[i18nState.current]?.htmlLang ||
      i18nState.current;
    const titleKey = document.documentElement.dataset.i18nPageTitle;
    if (titleKey) document.title = t(titleKey);
    document.querySelectorAll("[data-language-select]").forEach((select) => {
      select.value = i18nState.current;
      select.title =
        i18nState.languages?.[i18nState.current]?.name ||
        t("language_selector_label");
    });
  }

  function selectLanguage(language) {
    if (!i18nState.catalogs?.[language]) return;
    i18nState.current = language;
    const secure = window.location.protocol === "https:" ? "; Secure" : "";
    document.cookie =
      `clair_language=${encodeURIComponent(language)}; ` +
      `Path=/; Max-Age=31536000; SameSite=Strict${secure}`;
    applyTranslations();
    document.dispatchEvent(
      new CustomEvent("clair:languagechange", {
        detail: { language },
      }),
    );
  }

  document.querySelectorAll("[data-language-select]").forEach((select) => {
    select.addEventListener("change", () => selectLanguage(select.value));
  });
  applyTranslations();

  const setupForm = document.querySelector("#setup-form");
  if (setupForm) {
    const setupError = document.querySelector("#setup-error");
    const setupButton = setupForm.querySelector('button[type="submit"]');
    const setupHost = setupForm.closest("[data-setup-csrf-token]");
    const setupLogButton = document.querySelector("#setup-log-code");
    const setupLogStatus = document.querySelector("#setup-log-code-status");

    setupLogButton?.addEventListener("click", async () => {
      setupLogStatus.hidden = true;
      setupLogButton.disabled = true;
      setupLogButton.textContent = t("setup_log_code_loading");
      try {
        const response = await fetch("/api/setup/log-code", {
          method: "POST",
          credentials: "same-origin",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": setupHost?.dataset.setupCsrfToken || "",
          },
          body: "{}",
        });
        const data = await response.json();
        if (!response.ok) {
          throw new Error(data.error || t("setup_log_code_error"));
        }
        const messageKey =
          data.mode === "configured"
            ? "setup_log_code_configured"
            : "setup_log_code_success";
        setupLogStatus.dataset.i18n = messageKey;
        setupLogStatus.textContent = t(messageKey);
        setupLogStatus.hidden = false;
      } catch (error) {
        delete setupLogStatus.dataset.i18n;
        setupLogStatus.textContent =
          error instanceof Error ? error.message : t("setup_log_code_error");
        setupLogStatus.hidden = false;
      } finally {
        setupLogButton.disabled = false;
        setupLogButton.textContent = t("setup_log_code");
      }
    });

    setupForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      setupError.hidden = true;
      setupButton.disabled = true;
      setupButton.textContent = t("setup_loading");
      try {
        const response = await fetch("/api/setup", {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            setupToken: document.querySelector("#setup-token").value,
            displayName: document.querySelector("#setup-display-name").value,
            username: document.querySelector("#setup-username").value,
            password: document.querySelector("#setup-password").value,
            passwordConfirmation: document.querySelector(
              "#setup-password-confirmation",
            ).value,
          }),
        });
        const data = await response.json();
        if (!response.ok) {
          throw new Error(data.error || t("setup_impossible"));
        }
        window.location.reload();
      } catch (error) {
        setupError.textContent =
          error instanceof Error ? error.message : t("setup_impossible");
        setupError.hidden = false;
      } finally {
        setupButton.disabled = false;
        setupButton.textContent = t("setup_submit");
      }
    });
    return;
  }

  const loginForm = document.querySelector("#login-form");
  if (loginForm) {
    const loginError = document.querySelector("#login-error");
    const loginButton = loginForm.querySelector('button[type="submit"]');

    loginForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      loginError.hidden = true;
      loginButton.disabled = true;
      loginButton.textContent = t("login_loading");
      try {
        const response = await fetch("/api/auth/login", {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            username: document.querySelector("#username").value,
            password: document.querySelector("#password").value,
          }),
        });
        const data = await response.json();
        if (!response.ok) {
          throw new Error(data.error || t("login_impossible"));
        }
        window.location.reload();
      } catch (error) {
        loginError.textContent =
          error instanceof Error ? error.message : t("login_impossible");
        loginError.hidden = false;
      } finally {
        loginButton.disabled = false;
        loginButton.textContent = t("login_submit");
      }
    });
    return;
  }

  const root = document.querySelector("#clair-app");
  if (!root) return;

  let initialState = {};
  try {
    initialState = JSON.parse(root.dataset.state || "{}");
  } catch {
    initialState = {};
  }

  const state = {
    expenses: Array.isArray(initialState.expenses)
      ? initialState.expenses
      : [],
    csrfToken: String(initialState.csrfToken || ""),
    horizon: Number(initialState.horizon) || 12,
    currentUser: initialState.currentUser || null,
    canEditExpenses: Boolean(initialState.canEditExpenses),
    canManageUsers: Boolean(initialState.canManageUsers),
    users: [],
    search: "",
  };

  const DAYS_PER_MONTH = 365.2425 / 12;
  const categoryColors = {
    Banque: "#6656d9",
    Streaming: "#ee5d75",
    "Web & cloud": "#2d8cff",
    Télécom: "#16a29a",
    Énergie: "#efa934",
    Assurance: "#7d6fe5",
    Maison: "#54a66d",
    Transport: "#e57d3d",
    Santé: "#ef6aa6",
    Loisirs: "#4d97c8",
    Autre: "#8b93a1",
  };
  const categoryKeys = {
    Banque: "category_bank",
    Streaming: "category_streaming",
    "Web & cloud": "category_web_cloud",
    Télécom: "category_telecom",
    Énergie: "category_energy",
    Assurance: "category_insurance",
    Maison: "category_home",
    Transport: "category_transport",
    Santé: "category_health",
    Loisirs: "category_leisure",
    Autre: "category_other",
  };

  const elements = {
    monthly: document.querySelector("#metric-monthly"),
    activeCount: document.querySelector("#metric-active-count"),
    annual: document.querySelector("#metric-annual"),
    horizonLabel: document.querySelector("#metric-horizon-label"),
    horizon: document.querySelector("#metric-horizon"),
    upcoming: document.querySelector("#metric-upcoming"),
    upcomingCount: document.querySelector("#metric-upcoming-count"),
    forecastTotalLabel: document.querySelector("#forecast-total-label"),
    forecastTotal: document.querySelector("#forecast-total"),
    forecastContent: document.querySelector("#forecast-content"),
    timelineContent: document.querySelector("#monthly-timeline-content"),
    lateMonthTotal: document.querySelector("#late-month-total"),
    expensesContent: document.querySelector("#expenses-content"),
    upcomingContent: document.querySelector("#upcoming-content"),
    search: document.querySelector("#expense-search"),
    notice: document.querySelector("#notice"),
    simulationAmount: document.querySelector("#simulation-amount"),
    simulationCount: document.querySelector("#simulation-count"),
    simulationUnit: document.querySelector("#simulation-unit"),
    simulationMonthly: document.querySelector("#simulation-monthly"),
    simulationNewTotal: document.querySelector("#simulation-new-total"),
    simulationHorizonLabel: document.querySelector(
      "#simulation-horizon-label",
    ),
    simulationHorizon: document.querySelector("#simulation-horizon"),
    modal: document.querySelector("#expense-modal"),
    form: document.querySelector("#expense-form"),
    formEyebrow: document.querySelector("#expense-form-eyebrow"),
    formTitle: document.querySelector("#expense-form-title"),
    formError: document.querySelector("#expense-form-error"),
    id: document.querySelector("#expense-id"),
    name: document.querySelector("#expense-name"),
    amount: document.querySelector("#expense-amount"),
    category: document.querySelector("#expense-category"),
    frequencyCount: document.querySelector("#expense-frequency-count"),
    frequencyUnit: document.querySelector("#expense-frequency-unit"),
    paymentDayField: document.querySelector("#expense-payment-day-field"),
    paymentDay: document.querySelector("#expense-payment-day"),
    nextDueDate: document.querySelector("#expense-next-due-date"),
    endDate: document.querySelector("#expense-end-date"),
    notes: document.querySelector("#expense-notes"),
    active: document.querySelector("#expense-active"),
    usersModal: document.querySelector("#users-modal"),
    usersList: document.querySelector("#users-list"),
    userForm: document.querySelector("#user-form"),
    userFormEyebrow: document.querySelector("#user-form-eyebrow"),
    userFormTitle: document.querySelector("#user-form-title"),
    userFormError: document.querySelector("#user-form-error"),
    userId: document.querySelector("#user-id"),
    userDisplayName: document.querySelector("#user-display-name"),
    userUsername: document.querySelector("#user-username"),
    userRole: document.querySelector("#user-role"),
    userPassword: document.querySelector("#user-password"),
    userPasswordConfirmation: document.querySelector(
      "#user-password-confirmation",
    ),
    userPasswordHelp: document.querySelector("#user-password-help"),
    userActive: document.querySelector("#user-active"),
  };

  let modalTrigger = null;
  let usersModalTrigger = null;

  function escapeHtml(value) {
    return String(value)
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#039;");
  }

  function formatMoney(cents) {
    return new Intl.NumberFormat(currentLocale(), {
      style: "currency",
      currency: "EUR",
      minimumFractionDigits: 2,
    }).format(cents / 100);
  }

  function parseMoney(value) {
    const amount = Number(String(value).replace(",", "."));
    return Number.isFinite(amount) ? Math.max(0, Math.round(amount * 100)) : 0;
  }

  function categoryLabel(category) {
    return categoryKeys[category] ? t(categoryKeys[category]) : category;
  }

  function frequencyLabel(count, unit) {
    if (count === 1) {
      return t(`frequency_every_${unit}`);
    }
    return t(`frequency_every_n_${unit}s`, { count });
  }

  function monthlyAverageCents(expense) {
    let monthsPerPayment;
    if (expense.frequencyUnit === "day") {
      monthsPerPayment = expense.frequencyCount / DAYS_PER_MONTH;
    } else if (expense.frequencyUnit === "week") {
      monthsPerPayment = (expense.frequencyCount * 7) / DAYS_PER_MONTH;
    } else if (expense.frequencyUnit === "month") {
      monthsPerPayment = expense.frequencyCount;
    } else {
      monthsPerPayment = expense.frequencyCount * 12;
    }
    return Math.round(expense.amountCents / monthsPerPayment);
  }

  function parseIsoDate(value) {
    const [year, month, day] = String(value).split("-").map(Number);
    return new Date(Date.UTC(year, month - 1, day, 12));
  }

  function toIsoDate(value) {
    return value.toISOString().slice(0, 10);
  }

  function addMonths(value, count, paymentDay = null) {
    const day = paymentDay || value.getUTCDate();
    const result = new Date(
      Date.UTC(value.getUTCFullYear(), value.getUTCMonth() + count, 1, 12),
    );
    const lastDay = new Date(
      Date.UTC(result.getUTCFullYear(), result.getUTCMonth() + 1, 0, 12),
    ).getUTCDate();
    result.setUTCDate(Math.min(day, lastDay));
    return result;
  }

  function addFrequency(value, count, unit, paymentDay = null) {
    const result = new Date(value);
    if (unit === "day") result.setUTCDate(result.getUTCDate() + count);
    if (unit === "week") result.setUTCDate(result.getUTCDate() + count * 7);
    if (unit === "month") return addMonths(result, count, paymentDay);
    if (unit === "year") return addMonths(result, count * 12, paymentDay);
    return result;
  }

  function addExpenseFrequency(value, expense) {
    return addFrequency(
      value,
      expense.frequencyCount,
      expense.frequencyUnit,
      expense.paymentDay || null,
    );
  }

  function monthKey(value) {
    return `${value.getUTCFullYear()}-${String(
      value.getUTCMonth() + 1,
    ).padStart(2, "0")}`;
  }

  function buildForecast(expenses, months, from = new Date()) {
    const start = new Date(
      Date.UTC(from.getUTCFullYear(), from.getUTCMonth(), 1, 12),
    );
    const end = addMonths(start, months);
    const formatter = new Intl.DateTimeFormat(currentLocale(), {
      month: "short",
      year: months > 12 ? "2-digit" : undefined,
      timeZone: "UTC",
    });
    const forecast = Array.from({ length: months }, (_, index) => {
      const date = addMonths(start, index);
      return {
        key: monthKey(date),
        label: formatter.format(date).replace(".", ""),
        totalCents: 0,
        occurrences: 0,
      };
    });
    const byMonth = new Map(forecast.map((item) => [item.key, item]));

    for (const expense of expenses.filter((item) => item.active)) {
      let due = parseIsoDate(expense.nextDueDate);
      let guard = 0;
      while (due < start && guard < 10000) {
        due = addExpenseFrequency(due, expense);
        guard += 1;
      }
      const expenseEnd = expense.endDate
        ? parseIsoDate(expense.endDate)
        : null;
      while (due < end && guard < 20000) {
        if (!expenseEnd || due <= expenseEnd) {
          const month = byMonth.get(monthKey(due));
          if (month) {
            month.totalCents += expense.amountCents;
            month.occurrences += 1;
          }
        }
        due = addExpenseFrequency(due, expense);
        guard += 1;
      }
    }
    return forecast;
  }

  function horizonTotalCents(expenses, months) {
    return buildForecast(expenses, months).reduce(
      (sum, month) => sum + month.totalCents,
      0,
    );
  }

  function dueWithinDays(expenses, days, from = new Date()) {
    const fromDay = parseIsoDate(toIsoDate(from));
    const end = new Date(fromDay);
    end.setUTCDate(end.getUTCDate() + days);

    return expenses
      .filter((expense) => expense.active)
      .map((expense) => {
        let due = parseIsoDate(expense.nextDueDate);
        let guard = 0;
        while (due < fromDay && guard < 10000) {
          due = addExpenseFrequency(due, expense);
          guard += 1;
        }
        return { expense, due };
      })
      .filter(({ expense, due }) => {
        const expenseEnd = expense.endDate
          ? parseIsoDate(expense.endDate)
          : null;
        return due <= end && (!expenseEnd || due <= expenseEnd);
      })
      .sort((left, right) => left.due.getTime() - right.due.getTime());
  }

  async function readApiError(response) {
    try {
      const body = await response.json();
      return body.error || t("generic_error");
    } catch {
      return t("generic_error");
    }
  }

  async function apiRequest(path, options = {}) {
    const response = await fetch(path, {
      ...options,
      credentials: "same-origin",
      headers: {
        ...(options.body ? { "Content-Type": "application/json" } : {}),
        "X-CSRF-Token": state.csrfToken,
        ...(options.headers || {}),
      },
    });
    if (!response.ok) {
      throw new Error(await readApiError(response));
    }
    return response.json();
  }

  function showNotice(message) {
    elements.notice.textContent = `${message} ×`;
    elements.notice.hidden = false;
  }

  function renderOverview() {
    const activeExpenses = state.expenses.filter((expense) => expense.active);
    const monthlyAverage = activeExpenses.reduce(
      (sum, expense) => sum + monthlyAverageCents(expense),
      0,
    );
    const annualAverage = activeExpenses.reduce(
      (sum, expense) => sum + monthlyAverageCents(expense) * 12,
      0,
    );
    const horizonTotal = horizonTotalCents(state.expenses, state.horizon);
    const upcoming = dueWithinDays(state.expenses, 30);
    const upcomingTotal = upcoming.reduce(
      (sum, item) => sum + item.expense.amountCents,
      0,
    );

    elements.monthly.textContent = formatMoney(monthlyAverage);
    elements.activeCount.textContent = t(
      activeExpenses.length === 1
        ? "active_expense_one"
        : "active_expense_many",
      { count: activeExpenses.length },
    );
    elements.annual.textContent = formatMoney(annualAverage);
    elements.horizonLabel.textContent = t("metric_horizon", {
      count: state.horizon,
    });
    elements.horizon.textContent = formatMoney(horizonTotal);
    elements.upcoming.textContent = formatMoney(upcomingTotal);
    elements.upcomingCount.textContent = t(
      upcoming.length === 1
        ? "upcoming_payment_one"
        : "upcoming_payment_many",
      { count: upcoming.length },
    );
    elements.forecastTotalLabel.textContent = t("forecast_total", {
      count: state.horizon,
    });
    elements.forecastTotal.textContent = formatMoney(horizonTotal);

    renderForecast();
    renderMonthlyTimeline();
    renderUpcoming(upcoming);
    renderSimulation(monthlyAverage);
  }

  function renderForecast() {
    const forecast = buildForecast(state.expenses, state.horizon);
    const maxForecast = Math.max(
      ...forecast.map((month) => month.totalCents),
      1,
    );
    if (!forecast.some((month) => month.totalCents > 0)) {
      elements.forecastContent.innerHTML = `
        <div class="empty-state">
          <span class="empty-symbol" aria-hidden="true">+</span>
          <strong>${escapeHtml(t("forecast_empty_title"))}</strong>
          <p>${escapeHtml(t("forecast_empty_text"))}</p>
          ${
            state.canEditExpenses
              ? `<button class="secondary-button" type="button" data-action="add">
                   ${escapeHtml(t("add_expense"))}
                 </button>`
              : ""
          }
        </div>`;
      return;
    }

    elements.forecastContent.innerHTML = `
      <div class="forecast-chart" role="img" aria-label="${escapeHtml(
        t("forecast_chart_label"),
      )}">
        ${forecast
          .map((month) => {
            const height = Math.max(
              5,
              (month.totalCents / maxForecast) * 100,
            );
            const value = month.totalCents
              ? formatMoney(month.totalCents).replace(",00", "")
              : "—";
            return `
              <div class="chart-column">
                <span class="chart-value">${escapeHtml(value)}</span>
                <div class="chart-track">
                  <div class="chart-bar" style="height:${height}%"></div>
                </div>
                <span class="chart-label">${escapeHtml(month.label)}</span>
              </div>`;
          })
          .join("")}
      </div>`;
  }

  function renderMonthlyTimeline() {
    const monthlyExpenses = state.expenses
      .filter(
        (expense) =>
          expense.active &&
          expense.frequencyUnit === "month" &&
          expense.frequencyCount === 1 &&
          Number.isInteger(expense.paymentDay) &&
          expense.paymentDay >= 1 &&
          expense.paymentDay <= 31,
      )
      .sort(
        (left, right) =>
          left.paymentDay - right.paymentDay ||
          left.name.localeCompare(right.name, currentLocale()),
      );

    const lateMonthTotal = monthlyExpenses
      .filter((expense) => expense.paymentDay >= 21)
      .reduce((sum, expense) => sum + expense.amountCents, 0);
    elements.lateMonthTotal.textContent = formatMoney(lateMonthTotal);

    if (!monthlyExpenses.length) {
      elements.timelineContent.innerHTML = `
        <div class="timeline-empty">
          <span class="empty-symbol" aria-hidden="true">⌁</span>
          <div>
            <strong>${escapeHtml(t("timeline_empty_title"))}</strong>
            <p>${escapeHtml(t("timeline_empty_text"))}</p>
          </div>
          ${
            state.canEditExpenses
              ? `<button class="secondary-button" type="button" data-action="add">
                   ${escapeHtml(t("add_expense"))}
                 </button>`
              : ""
          }
        </div>`;
      return;
    }

    const byDay = new Map();
    monthlyExpenses.forEach((expense) => {
      const current = byDay.get(expense.paymentDay) || 0;
      byDay.set(expense.paymentDay, current + expense.amountCents);
    });

    elements.timelineContent.innerHTML = `
      <div
        class="month-timeline"
        role="img"
        aria-label="${escapeHtml(t("timeline_chart_label"))}"
      >
        <div class="timeline-scale" aria-hidden="true">
          <span style="left:0%">1</span>
          <span style="left:30%">10</span>
          <span style="left:63.33%">20</span>
          <span style="left:100%">31</span>
        </div>
        <div class="timeline-rail">
          ${Array.from(byDay.entries())
            .map(([day, totalCents]) => {
              const position = ((day - 1) / 30) * 100;
              return `
                <span class="timeline-marker" style="left:${position}%">
                  <span class="timeline-bubble">${escapeHtml(
                    formatMoney(totalCents),
                  )}</span>
                  <span class="timeline-dot"></span>
                  <span class="timeline-marker-day">${day}</span>
                </span>`;
            })
            .join("")}
        </div>
      </div>
      <div class="timeline-payments" role="list">
        ${monthlyExpenses
          .map(
            (expense) => `
              <article class="timeline-payment" role="listitem">
                <span class="timeline-day">${expense.paymentDay}</span>
                <span
                  class="category-dot"
                  style="background:${
                    categoryColors[expense.category] || categoryColors.Autre
                  }"
                ></span>
                <span class="timeline-payment-name">
                  <strong>${escapeHtml(expense.name)}</strong>
                  <small>${escapeHtml(categoryLabel(expense.category))}</small>
                </span>
                <strong>${escapeHtml(formatMoney(expense.amountCents))}</strong>
              </article>`,
          )
          .join("")}
      </div>`;
  }

  function renderExpenses() {
    const search = state.search.toLocaleLowerCase(currentLocale()).trim();
    const visible = state.expenses.filter((expense) =>
      `${expense.name} ${expense.category}`
        .toLocaleLowerCase(currentLocale())
        .includes(search),
    );

    if (!visible.length) {
      const hasSearch = Boolean(search);
      elements.expensesContent.innerHTML = `
        <div class="empty-state">
          <span class="empty-symbol" aria-hidden="true">+</span>
          <strong>${escapeHtml(
            t(hasSearch ? "no_result" : "first_expense"),
          )}</strong>
          <p>${
            hasSearch
              ? escapeHtml(t("no_result_help"))
              : escapeHtml(t("first_expense_help"))
          }</p>
          ${
            hasSearch || !state.canEditExpenses
              ? ""
              : `<button class="secondary-button" type="button" data-action="add">
                   ${escapeHtml(t("add_expense"))}
                 </button>`
          }
        </div>`;
      return;
    }

    elements.expensesContent.innerHTML = `
      <div class="expense-list">
        ${visible
          .map(
            (expense) => {
              const paymentTiming = expense.paymentDay
                ? ` · ${t("payment_day_short", { day: expense.paymentDay })}`
                : "";
              return `
            <article class="expense-row ${expense.active ? "" : "inactive"}">
              <span
                class="category-dot"
                style="background:${categoryColors[expense.category] || categoryColors.Autre}"
              ></span>
              <div class="expense-name">
                <strong>${escapeHtml(expense.name)}</strong>
                <span>
                  ${escapeHtml(categoryLabel(expense.category))} ·
                  ${escapeHtml(
                    frequencyLabel(
                      expense.frequencyCount,
                      expense.frequencyUnit,
                    ),
                  )}${escapeHtml(paymentTiming)}
                </span>
              </div>
              <div class="expense-amount">
                <strong>${escapeHtml(formatMoney(expense.amountCents))}</strong>
                <span>
                  ${escapeHtml(
                    t("monthly_approx", {
                      amount: formatMoney(monthlyAverageCents(expense)),
                    }),
                  )}
                </span>
              </div>
              ${
                state.canEditExpenses
                  ? `<div class="row-actions">
                       <button type="button" data-action="edit" data-id="${escapeHtml(
                         expense.id,
                       )}">${escapeHtml(t("edit"))}</button>
                       <button
                         type="button"
                         class="danger-link"
                         data-action="delete"
                         data-id="${escapeHtml(expense.id)}"
                       >${escapeHtml(t("delete"))}</button>
                     </div>`
                  : ""
              }
            </article>`;
            },
          )
          .join("")}
      </div>`;
  }

  function renderUpcoming(items = dueWithinDays(state.expenses, 30)) {
    if (!items.length) {
      elements.upcomingContent.innerHTML =
        `<p class="quiet-copy">${escapeHtml(t("no_upcoming"))}</p>`;
      return;
    }

    const dayFormatter = new Intl.DateTimeFormat(currentLocale(), {
      day: "2-digit",
      timeZone: "UTC",
    });
    const monthFormatter = new Intl.DateTimeFormat(currentLocale(), {
      month: "short",
      timeZone: "UTC",
    });
    elements.upcomingContent.innerHTML = `
      <div class="upcoming-list">
        ${items
          .slice(0, 5)
          .map(
            ({ expense, due }) => `
              <div class="upcoming-row">
                <span class="date-badge">
                  <strong>${dayFormatter.format(due)}</strong>
                  ${escapeHtml(monthFormatter.format(due).replace(".", ""))}
                </span>
                <span class="upcoming-name">${escapeHtml(expense.name)}</span>
                <strong>${escapeHtml(formatMoney(expense.amountCents))}</strong>
              </div>`,
          )
          .join("")}
      </div>`;
  }

  function renderSimulation(currentMonthly = null) {
    const monthlyAverage =
      currentMonthly ??
      state.expenses
        .filter((expense) => expense.active)
        .reduce(
          (sum, expense) => sum + monthlyAverageCents(expense),
          0,
        );
    const simulatedExpense = {
      amountCents: parseMoney(elements.simulationAmount.value),
      frequencyCount: Math.max(
        1,
        Number(elements.simulationCount.value) || 1,
      ),
      frequencyUnit: elements.simulationUnit.value,
      nextDueDate: toIsoDate(new Date()),
      paymentDay: new Date().getUTCDate(),
      endDate: null,
      active: true,
    };
    const simulatedMonthly = monthlyAverageCents(simulatedExpense);
    const simulatedHorizon = horizonTotalCents(
      [simulatedExpense],
      state.horizon,
    );
    elements.simulationMonthly.textContent =
      `+ ${formatMoney(simulatedMonthly)}`;
    elements.simulationNewTotal.textContent = t("new_total", {
      amount: formatMoney(monthlyAverage + simulatedMonthly),
    });
    elements.simulationHorizonLabel.textContent = t("impact_horizon", {
      count: state.horizon,
    });
    elements.simulationHorizon.textContent =
      `+ ${formatMoney(simulatedHorizon)}`;
  }

  function renderAll() {
    renderOverview();
    renderExpenses();
    document.querySelectorAll("[data-horizon]").forEach((button) => {
      button.textContent = t("months_count", {
        count: Number(button.dataset.horizon),
      });
      button.classList.toggle(
        "selected",
        Number(button.dataset.horizon) === state.horizon,
      );
    });
  }

  function usesPaymentDay() {
    return ["month", "year"].includes(elements.frequencyUnit.value);
  }

  function syncPaymentDayField() {
    const visible = usesPaymentDay();
    elements.paymentDayField.hidden = !visible;
    elements.paymentDay.disabled = !visible;
    elements.paymentDay.required = visible;
    if (visible && !elements.paymentDay.value && elements.nextDueDate.value) {
      elements.paymentDay.value = String(
        parseIsoDate(elements.nextDueDate.value).getUTCDate(),
      );
    }
  }

  function syncNextDueDateToPaymentDay() {
    if (!usesPaymentDay() || !elements.nextDueDate.value) return;
    const paymentDay = Number(elements.paymentDay.value);
    if (!Number.isInteger(paymentDay) || paymentDay < 1 || paymentDay > 31) {
      return;
    }
    const current = parseIsoDate(elements.nextDueDate.value);
    const lastDay = new Date(
      Date.UTC(current.getUTCFullYear(), current.getUTCMonth() + 1, 0, 12),
    ).getUTCDate();
    current.setUTCDate(Math.min(paymentDay, lastDay));
    elements.nextDueDate.value = toIsoDate(current);
    elements.endDate.min = elements.nextDueDate.value;
  }

  function openModal(expense, trigger) {
    modalTrigger = trigger || document.activeElement;
    elements.form.reset();
    elements.formError.hidden = true;
    elements.id.value = expense ? expense.id : "";
    elements.formEyebrow.textContent = t(
      expense ? "edit_expense" : "new_expense",
    );
    elements.formTitle.textContent = expense
      ? expense.name
      : t("add_commitment");
    elements.name.value = expense ? expense.name : "";
    elements.amount.value = expense
      ? (expense.amountCents / 100).toFixed(2).replace(".", ",")
      : "";
    elements.category.value = expense ? expense.category : "Streaming";
    elements.frequencyCount.value = expense
      ? String(expense.frequencyCount)
      : "1";
    elements.frequencyUnit.value = expense
      ? expense.frequencyUnit
      : "month";
    elements.nextDueDate.value = expense
      ? expense.nextDueDate
      : toIsoDate(new Date());
    elements.paymentDay.value = String(
      expense?.paymentDay ||
        parseIsoDate(elements.nextDueDate.value).getUTCDate(),
    );
    syncPaymentDayField();
    elements.endDate.value = expense?.endDate || "";
    elements.endDate.min = elements.nextDueDate.value;
    elements.notes.value = expense ? expense.notes : "";
    elements.active.checked = expense ? expense.active : true;
    elements.modal.hidden = false;
    document.body.classList.add("modal-open");
    elements.name.focus();
  }

  function closeModal() {
    elements.modal.hidden = true;
    document.body.classList.remove("modal-open");
    if (modalTrigger instanceof HTMLElement) modalTrigger.focus();
  }

  async function deleteExpense(expense) {
    if (!window.confirm(t("expense_delete_confirm", { name: expense.name }))) {
      return;
    }
    try {
      await apiRequest(`/api/expenses/${expense.id}`, { method: "DELETE" });
      state.expenses = state.expenses.filter(
        (item) => item.id !== expense.id,
      );
      renderAll();
      showNotice(t("expense_deleted"));
    } catch (error) {
      showNotice(
        error instanceof Error ? error.message : t("delete_impossible"),
      );
    }
  }

  function roleLabel(role) {
    return {
      admin: t("role_admin"),
      member: t("role_member"),
      viewer: t("role_viewer"),
    }[role] || role;
  }

  function renderUsers() {
    if (!elements.usersList) return;
    if (!state.users.length) {
      elements.usersList.innerHTML =
        `<p class="quiet-copy">${escapeHtml(t("no_account"))}</p>`;
      return;
    }

    elements.usersList.innerHTML = state.users
      .map((user) => {
        const isCurrent = user.id === state.currentUser?.id;
        return `
          <article class="user-row ${user.active ? "" : "inactive"}">
            <span class="user-avatar" aria-hidden="true">${escapeHtml(
              user.displayName.slice(0, 1).toLocaleUpperCase(currentLocale()),
            )}</span>
            <span class="user-identity">
              <strong>
                ${escapeHtml(user.displayName)}
                ${
                  isCurrent
                    ? `<small class="current-user-label">${escapeHtml(t("you"))}</small>`
                    : ""
                }
              </strong>
              <small>@${escapeHtml(user.username)}</small>
            </span>
            <span class="role-badge role-${escapeHtml(user.role)}">
              ${escapeHtml(roleLabel(user.role))}
            </span>
            <span class="account-state ${user.active ? "" : "disabled"}">
              ${escapeHtml(t(user.active ? "active" : "disabled"))}
            </span>
            <span class="user-actions">
              <button
                type="button"
                data-action="edit-user"
                data-id="${escapeHtml(user.id)}"
              >${escapeHtml(t("edit"))}</button>
              ${
                isCurrent
                  ? ""
                  : `<button
                       type="button"
                       data-action="revoke-user"
                       data-id="${escapeHtml(user.id)}"
                     >${escapeHtml(t("revoke_sessions"))}</button>
                     <button
                       type="button"
                       class="danger-link"
                       data-action="delete-user"
                       data-id="${escapeHtml(user.id)}"
                     >${escapeHtml(t("delete"))}</button>`
              }
            </span>
          </article>`;
      })
      .join("");
  }

  function resetUserForm(focus = false) {
    if (!elements.userForm) return;
    elements.userForm.reset();
    elements.userId.value = "";
    elements.userRole.value = "member";
    elements.userActive.checked = true;
    elements.userPassword.required = true;
    elements.userPasswordConfirmation.required = true;
    elements.userPasswordHelp.textContent = t("password_minimum");
    elements.userFormEyebrow.textContent = t("new_account");
    elements.userFormTitle.textContent = t("add_person");
    elements.userFormError.hidden = true;
    if (focus) elements.userDisplayName.focus();
  }

  function editUser(user, trigger) {
    if (!elements.userForm) return;
    usersModalTrigger = trigger || usersModalTrigger;
    elements.userForm.reset();
    elements.userId.value = user.id;
    elements.userDisplayName.value = user.displayName;
    elements.userUsername.value = user.username;
    elements.userRole.value = user.role;
    elements.userActive.checked = user.active;
    elements.userPassword.required = false;
    elements.userPasswordConfirmation.required = false;
    elements.userPasswordHelp.textContent = t("password_keep");
    elements.userFormEyebrow.textContent = t("edit_account");
    elements.userFormTitle.textContent = user.displayName;
    elements.userFormError.hidden = true;
    elements.userDisplayName.focus();
  }

  async function openUsersModal(trigger) {
    if (!state.canManageUsers || !elements.usersModal) return;
    usersModalTrigger = trigger || document.activeElement;
    elements.usersModal.hidden = false;
    document.body.classList.add("modal-open");
    resetUserForm();
    try {
      const data = await apiRequest("/api/users");
      state.users = Array.isArray(data.users) ? data.users : [];
      renderUsers();
      elements.usersModal.querySelector(".close-button")?.focus();
    } catch (error) {
      elements.usersList.innerHTML = `<p class="form-error">${escapeHtml(
        error instanceof Error ? error.message : t("loading_impossible"),
      )}</p>`;
    }
  }

  function closeUsersModal() {
    if (!elements.usersModal) return;
    elements.usersModal.hidden = true;
    document.body.classList.remove("modal-open");
    if (usersModalTrigger instanceof HTMLElement) usersModalTrigger.focus();
  }

  async function revokeUser(user) {
    if (
      !window.confirm(
        t("revoke_confirm", { name: user.displayName }),
      )
    ) {
      return;
    }
    try {
      const data = await apiRequest(`/api/users/${user.id}/revoke`, {
        method: "POST",
      });
      const index = state.users.findIndex((item) => item.id === user.id);
      if (index >= 0) state.users[index] = data.user;
      renderUsers();
      showNotice(t("sessions_revoked"));
    } catch (error) {
      showNotice(
        error instanceof Error ? error.message : t("action_impossible"),
      );
    }
  }

  async function deleteUser(user) {
    if (
      !window.confirm(
        t("account_delete_confirm", { name: user.displayName }),
      )
    ) {
      return;
    }
    try {
      await apiRequest(`/api/users/${user.id}`, { method: "DELETE" });
      state.users = state.users.filter((item) => item.id !== user.id);
      if (elements.userId.value === user.id) resetUserForm();
      renderUsers();
      showNotice(t("account_deleted"));
    } catch (error) {
      showNotice(
        error instanceof Error ? error.message : t("delete_impossible"),
      );
    }
  }

  document.addEventListener("click", async (event) => {
    const target = event.target.closest("[data-action], [data-horizon]");
    if (!target) {
      if (event.target === elements.modal) closeModal();
      if (event.target === elements.usersModal) closeUsersModal();
      return;
    }

    if (target.dataset.horizon) {
      state.horizon = Number(target.dataset.horizon);
      renderAll();
      return;
    }

    const action = target.dataset.action;
    if (action === "add") {
      if (state.canEditExpenses) openModal(null, target);
    } else if (action === "close-modal") {
      closeModal();
    } else if (action === "edit") {
      if (!state.canEditExpenses) return;
      const expense = state.expenses.find(
        (item) => item.id === target.dataset.id,
      );
      if (expense) openModal(expense, target);
    } else if (action === "delete") {
      if (!state.canEditExpenses) return;
      const expense = state.expenses.find(
        (item) => item.id === target.dataset.id,
      );
      if (expense) await deleteExpense(expense);
    } else if (action === "manage-users") {
      await openUsersModal(target);
    } else if (action === "close-users") {
      closeUsersModal();
    } else if (action === "new-user") {
      resetUserForm(true);
    } else if (action === "reset-user-form") {
      resetUserForm(true);
    } else if (action === "edit-user") {
      const user = state.users.find((item) => item.id === target.dataset.id);
      if (user) editUser(user, target);
    } else if (action === "revoke-user") {
      const user = state.users.find((item) => item.id === target.dataset.id);
      if (user) await revokeUser(user);
    } else if (action === "delete-user") {
      const user = state.users.find((item) => item.id === target.dataset.id);
      if (user) await deleteUser(user);
    } else if (action === "logout") {
      try {
        await apiRequest("/api/auth/logout", { method: "POST" });
        window.location.reload();
      } catch (error) {
        showNotice(
          error instanceof Error ? error.message : t("logout_impossible"),
        );
      }
    }
  });

  elements.notice.addEventListener("click", () => {
    elements.notice.hidden = true;
  });

  elements.search.addEventListener("input", () => {
    state.search = elements.search.value;
    renderExpenses();
  });

  [
    elements.simulationAmount,
    elements.simulationCount,
    elements.simulationUnit,
  ].forEach((input) => {
    input.addEventListener("input", () => renderSimulation());
    input.addEventListener("change", () => renderSimulation());
  });

  elements.nextDueDate.addEventListener("change", () => {
    if (usesPaymentDay() && elements.nextDueDate.value) {
      elements.paymentDay.value = String(
        parseIsoDate(elements.nextDueDate.value).getUTCDate(),
      );
    }
    elements.endDate.min = elements.nextDueDate.value;
    if (
      elements.endDate.value &&
      elements.endDate.value < elements.nextDueDate.value
    ) {
      elements.endDate.value = "";
    }
  });

  elements.frequencyUnit.addEventListener("change", () => {
    syncPaymentDayField();
    syncNextDueDateToPaymentDay();
  });

  elements.paymentDay.addEventListener("input", syncNextDueDateToPaymentDay);
  elements.paymentDay.addEventListener("change", syncNextDueDateToPaymentDay);

  elements.form.addEventListener("submit", async (event) => {
    event.preventDefault();
    elements.formError.hidden = true;
    const submitButton = elements.form.querySelector('button[type="submit"]');
    submitButton.disabled = true;
    submitButton.textContent = t("saving");

    const payload = {
      name: elements.name.value,
      category: elements.category.value,
      amountCents: parseMoney(elements.amount.value),
      frequencyCount: Number(elements.frequencyCount.value),
      frequencyUnit: elements.frequencyUnit.value,
      nextDueDate: elements.nextDueDate.value,
      paymentDay: usesPaymentDay()
        ? Number(elements.paymentDay.value)
        : null,
      endDate: elements.endDate.value || null,
      active: elements.active.checked,
      notes: elements.notes.value,
    };
    const existingId = elements.id.value;

    try {
      const data = await apiRequest(
        existingId ? `/api/expenses/${existingId}` : "/api/expenses",
        {
          method: existingId ? "PUT" : "POST",
          body: JSON.stringify(payload),
        },
      );
      const existingIndex = state.expenses.findIndex(
        (expense) => expense.id === data.expense.id,
      );
      if (existingIndex >= 0) {
        state.expenses[existingIndex] = data.expense;
      } else {
        state.expenses.unshift(data.expense);
      }
      closeModal();
      renderAll();
      showNotice(
        existingId
          ? t("expense_updated")
          : t("expense_added"),
      );
    } catch (error) {
      elements.formError.textContent =
        error instanceof Error ? error.message : t("save_impossible");
      elements.formError.hidden = false;
    } finally {
      submitButton.disabled = false;
      submitButton.textContent = t("save");
    }
  });

  elements.userForm?.addEventListener("submit", async (event) => {
    event.preventDefault();
    elements.userFormError.hidden = true;
    const submitButton = elements.userForm.querySelector(
      'button[type="submit"]',
    );
    submitButton.disabled = true;
    submitButton.textContent = t("saving");

    const existingId = elements.userId.value;
    const payload = {
      displayName: elements.userDisplayName.value,
      username: elements.userUsername.value,
      role: elements.userRole.value,
      active: elements.userActive.checked,
      password: elements.userPassword.value,
      passwordConfirmation: elements.userPasswordConfirmation.value,
    };

    try {
      const data = await apiRequest(
        existingId ? `/api/users/${existingId}` : "/api/users",
        {
          method: existingId ? "PUT" : "POST",
          body: JSON.stringify(payload),
        },
      );
      if (data.csrfToken) state.csrfToken = String(data.csrfToken);
      const index = state.users.findIndex((user) => user.id === data.user.id);
      if (index >= 0) {
        state.users[index] = data.user;
      } else {
        state.users.push(data.user);
      }
      if (data.user.id === state.currentUser?.id) {
        state.currentUser = data.user;
        const chip = document.querySelector(".user-chip");
        if (chip) {
          chip.textContent = data.user.displayName;
          chip.title = data.user.username;
        }
      }
      renderUsers();
      resetUserForm();
      showNotice(existingId ? t("account_updated") : t("account_added"));
    } catch (error) {
      elements.userFormError.textContent =
        error instanceof Error ? error.message : t("save_impossible");
      elements.userFormError.hidden = false;
    } finally {
      submitButton.disabled = false;
      submitButton.textContent = t("save");
    }
  });

  document.addEventListener("keydown", (event) => {
    const activeModal =
      elements.usersModal && !elements.usersModal.hidden
        ? elements.usersModal
        : !elements.modal.hidden
          ? elements.modal
          : null;
    if (!activeModal) return;
    if (event.key === "Escape") {
      event.preventDefault();
      if (activeModal === elements.usersModal) {
        closeUsersModal();
      } else {
        closeModal();
      }
      return;
    }
    if (event.key !== "Tab") return;

    const focusable = Array.from(
      activeModal.querySelectorAll(
        'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])',
      ),
    ).filter((item) => !item.hidden);
    if (!focusable.length) return;
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });

  document.addEventListener("clair:languagechange", () => {
    renderAll();
    if (state.users.length) renderUsers();

    if (!elements.modal.hidden) {
      const expense = state.expenses.find(
        (item) => item.id === elements.id.value,
      );
      elements.formEyebrow.textContent = t(
        expense ? "edit_expense" : "new_expense",
      );
      elements.formTitle.textContent = expense
        ? expense.name
        : t("add_commitment");
    }

    if (elements.userForm && !elements.usersModal?.hidden) {
      const user = state.users.find(
        (item) => item.id === elements.userId.value,
      );
      elements.userPasswordHelp.textContent = t(
        user ? "password_keep" : "password_minimum",
      );
      elements.userFormEyebrow.textContent = t(
        user ? "edit_account" : "new_account",
      );
      elements.userFormTitle.textContent = user
        ? user.displayName
        : t("add_person");
    }
  });

  renderAll();
})();

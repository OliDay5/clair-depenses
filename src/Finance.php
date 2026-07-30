<?php

declare(strict_types=1);

const CLAIR_DAYS_PER_MONTH = 365.2425 / 12;

function clair_format_money(int $cents): string
{
    $language = clair_language_code();
    if ($language === 'uk') {
        return '€' . number_format($cents / 100, 2, '.', ',');
    }
    if ($language === 'nl') {
        return '€ ' . number_format($cents / 100, 2, ',', '.');
    }
    if (in_array($language, ['es', 'pt', 'it'], true)) {
        return number_format($cents / 100, 2, ',', '.') . ' €';
    }
    return number_format($cents / 100, 2, ',', "\u{202F}") . ' €';
}

function clair_frequency_label(int $count, string $unit): string
{
    if ($count === 1) {
        return clair_t('frequency_every_' . $unit);
    }

    return clair_t(
        'frequency_every_n_' . $unit . 's',
        ['count' => $count]
    );
}

/** @param array<string, mixed> $expense */
function clair_payment_interval_months(array $expense): float
{
    $count = (int) $expense['frequencyCount'];
    $unit = (string) $expense['frequencyUnit'];

    if ($unit === 'day') {
        return $count / CLAIR_DAYS_PER_MONTH;
    }
    if ($unit === 'week') {
        return ($count * 7) / CLAIR_DAYS_PER_MONTH;
    }
    if ($unit === 'month') {
        return (float) $count;
    }
    return (float) ($count * 12);
}

/** @param array<string, mixed> $expense */
function clair_monthly_average_cents(array $expense): int
{
    return (int) round(
        ((int) $expense['amountCents']) /
        clair_payment_interval_months($expense)
    );
}

/** @param array<string, mixed> $expense */
function clair_annual_average_cents(array $expense): int
{
    return clair_monthly_average_cents($expense) * 12;
}

/** @param array<string, mixed> $expense */
function clair_requires_monthly_reserve(array $expense): bool
{
    return clair_payment_interval_months($expense) > 1.000001;
}

/** @param array<int, array<string, mixed>> $expenses
 *  @return array<int, array<string, mixed>>
 */
function clair_monthly_reserve_items(array $expenses): array
{
    $items = [];
    foreach ($expenses as $expense) {
        if (
            empty($expense['active']) ||
            !clair_requires_monthly_reserve($expense)
        ) {
            continue;
        }
        $item = $expense;
        $item['monthlyReserveCents'] = clair_monthly_average_cents($expense);
        $items[] = $item;
    }

    usort($items, static function (array $left, array $right): int {
        $amount = (int) $right['monthlyReserveCents'] <=>
            (int) $left['monthlyReserveCents'];
        if ($amount !== 0) {
            return $amount;
        }
        return strcmp(
            (string) $left['nextDueDate'],
            (string) $right['nextDueDate']
        );
    });
    return $items;
}

/** @param array<int, array<string, mixed>> $expenses */
function clair_monthly_reserve_cents(array $expenses): int
{
    return array_reduce(
        clair_monthly_reserve_items($expenses),
        static function (int $sum, array $expense): int {
            return $sum + (int) $expense['monthlyReserveCents'];
        },
        0
    );
}

/** @param array<int, array<string, mixed>> $expenses
 *  @param array<int, array<string, mixed>> $categories
 *  @return array<int, array<string, mixed>>
 */
function clair_monthly_breakdown_by_category(
    array $expenses,
    array $categories
): array {
    $known = [];
    foreach ($categories as $category) {
        $name = (string) ($category['name'] ?? '');
        if ($name === '') {
            continue;
        }
        $known[$name] = [
            'category' => $name,
            'color' => (string) ($category['color'] ?? '#8B93A1'),
            'totalCents' => 0,
            'expenseCount' => 0,
            'missing' => false,
        ];
    }

    $missing = [
        'category' => null,
        'color' => '#C9344D',
        'totalCents' => 0,
        'expenseCount' => 0,
        'missing' => true,
    ];
    foreach ($expenses as $expense) {
        if (empty($expense['active'])) {
            continue;
        }
        $name = (string) ($expense['category'] ?? '');
        $amount = clair_monthly_average_cents($expense);
        if (isset($known[$name])) {
            $known[$name]['totalCents'] += $amount;
            $known[$name]['expenseCount'] += 1;
            continue;
        }
        $missing['totalCents'] += $amount;
        $missing['expenseCount'] += 1;
    }

    $breakdown = array_values(array_filter(
        $known,
        static function (array $item): bool {
            return (int) $item['expenseCount'] > 0;
        }
    ));
    if ($missing['expenseCount'] > 0) {
        $breakdown[] = $missing;
    }
    usort($breakdown, static function (array $left, array $right): int {
        $total = (int) $right['totalCents'] <=> (int) $left['totalCents'];
        if ($total !== 0) {
            return $total;
        }
        return strcasecmp(
            (string) ($left['category'] ?? ''),
            (string) ($right['category'] ?? '')
        );
    });

    return $breakdown;
}

function clair_parse_iso_date(string $value): DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        $value . ' 12:00:00',
        new DateTimeZone('UTC')
    );
    if (!$date) {
        throw new InvalidArgumentException(clair_t('error_next_due'));
    }
    return $date;
}

function clair_add_months(
    DateTimeImmutable $value,
    int $count,
    ?int $paymentDay = null
): DateTimeImmutable
{
    $day = $paymentDay ?? (int) $value->format('j');
    $monthIndex = ((int) $value->format('n') - 1) + $count;
    $year = (int) $value->format('Y') + intdiv($monthIndex, 12);
    $month = ($monthIndex % 12) + 1;
    $firstDay = new DateTimeImmutable(
        sprintf('%04d-%02d-01 12:00:00', $year, $month),
        new DateTimeZone('UTC')
    );
    $lastDay = (int) $firstDay->modify('last day of this month')->format('j');

    return $firstDay->setDate($year, $month, min($day, $lastDay));
}

function clair_date_with_payment_day(string $isoDate, int $paymentDay): string
{
    $date = clair_parse_iso_date($isoDate);
    $firstDay = new DateTimeImmutable(
        $date->format('Y-m-01') . ' 12:00:00',
        new DateTimeZone('UTC')
    );
    $lastDay = (int) $firstDay->modify('last day of this month')->format('j');

    return $firstDay
        ->setDate(
            (int) $firstDay->format('Y'),
            (int) $firstDay->format('n'),
            min($paymentDay, $lastDay)
        )
        ->format('Y-m-d');
}

function clair_add_frequency(
    DateTimeImmutable $value,
    int $count,
    string $unit,
    ?int $paymentDay = null
): DateTimeImmutable {
    if ($unit === 'day') {
        return $value->modify('+' . $count . ' days');
    }
    if ($unit === 'week') {
        return $value->modify('+' . ($count * 7) . ' days');
    }
    if ($unit === 'month') {
        return clair_add_months($value, $count, $paymentDay);
    }
    return clair_add_months($value, $count * 12, $paymentDay);
}

/** @param array<string, mixed> $expense */
function clair_next_expense_due(
    DateTimeImmutable $value,
    array $expense
): DateTimeImmutable {
    return clair_add_frequency(
        $value,
        (int) $expense['frequencyCount'],
        (string) $expense['frequencyUnit'],
        isset($expense['paymentDay']) ? (int) $expense['paymentDay'] : null
    );
}

/** @param array<int, array<string, mixed>> $expenses
 *  @return array<int, array<string, mixed>>
 */
function clair_monthly_timeline(array $expenses): array
{
    $items = array_values(array_filter(
        $expenses,
        static function (array $expense): bool {
            return !empty($expense['active']) &&
                ($expense['frequencyUnit'] ?? null) === 'month' &&
                (int) ($expense['frequencyCount'] ?? 0) === 1 &&
                isset($expense['paymentDay']) &&
                (int) $expense['paymentDay'] >= 1 &&
                (int) $expense['paymentDay'] <= 31;
        }
    ));

    usort($items, static function (array $left, array $right): int {
        $dayComparison = (int) $left['paymentDay'] <=> (int) $right['paymentDay'];
        return $dayComparison !== 0
            ? $dayComparison
            : strcasecmp((string) $left['name'], (string) $right['name']);
    });

    return $items;
}

function clair_month_key(DateTimeImmutable $value): string
{
    return $value->format('Y-m');
}

function clair_month_label(DateTimeImmutable $value, int $months): string
{
    $label = clair_t('month_' . $value->format('n') . '_short');
    return $months > 12 ? $label . ' ' . $value->format('y') : $label;
}

/** @param array<int, array<string, mixed>> $expenses
 *  @return array<int, array<string, mixed>>
 */
function clair_build_forecast(
    array $expenses,
    int $months,
    ?DateTimeImmutable $from = null
): array {
    $from = $from ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $start = new DateTimeImmutable(
        $from->format('Y-m-01') . ' 12:00:00',
        new DateTimeZone('UTC')
    );
    $end = clair_add_months($start, $months);
    $forecast = [];
    $indexes = [];

    for ($index = 0; $index < $months; $index += 1) {
        $date = clair_add_months($start, $index);
        $key = clair_month_key($date);
        $indexes[$key] = $index;
        $forecast[] = [
            'key' => $key,
            'label' => clair_month_label($date, $months),
            'totalCents' => 0,
            'occurrences' => 0,
            'categoryTotals' => [],
        ];
    }

    foreach ($expenses as $expense) {
        if (empty($expense['active'])) {
            continue;
        }

        $due = clair_parse_iso_date((string) $expense['nextDueDate']);
        $guard = 0;
        while ($due < $start && $guard < 10000) {
            $due = clair_next_expense_due($due, $expense);
            $guard += 1;
        }

        $expenseEnd = $expense['endDate']
            ? clair_parse_iso_date((string) $expense['endDate'])
            : null;

        while ($due < $end && $guard < 20000) {
            if ($expenseEnd === null || $due <= $expenseEnd) {
                $key = clair_month_key($due);
                if (array_key_exists($key, $indexes)) {
                    $index = $indexes[$key];
                    $forecast[$index]['totalCents'] += (int) $expense['amountCents'];
                    $forecast[$index]['occurrences'] += 1;
                    $category = (string) ($expense['category'] ?? '');
                    if (!isset($forecast[$index]['categoryTotals'][$category])) {
                        $forecast[$index]['categoryTotals'][$category] = 0;
                    }
                    $forecast[$index]['categoryTotals'][$category] +=
                        (int) $expense['amountCents'];
                }
            }
            $due = clair_next_expense_due($due, $expense);
            $guard += 1;
        }
    }

    return $forecast;
}

/** @param array<int, array<string, mixed>> $expenses */
function clair_horizon_total_cents(
    array $expenses,
    int $months,
    ?DateTimeImmutable $from = null
): int {
    return array_reduce(
        clair_build_forecast($expenses, $months, $from),
        static function (int $sum, array $month): int {
            return $sum + (int) $month['totalCents'];
        },
        0
    );
}

/** @param array<int, array<string, mixed>> $expenses
 *  @return array<int, array<string, mixed>>
 */
function clair_due_within_days(
    array $expenses,
    int $days,
    ?DateTimeImmutable $from = null
): array {
    $from = $from ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $fromDay = clair_parse_iso_date($from->format('Y-m-d'));
    $end = $fromDay->modify('+' . $days . ' days');
    $items = [];

    foreach ($expenses as $expense) {
        if (empty($expense['active'])) {
            continue;
        }
        $due = clair_parse_iso_date((string) $expense['nextDueDate']);
        $guard = 0;
        while ($due < $fromDay && $guard < 10000) {
            $due = clair_next_expense_due($due, $expense);
            $guard += 1;
        }
        $expenseEnd = $expense['endDate']
            ? clair_parse_iso_date((string) $expense['endDate'])
            : null;
        if ($due <= $end && ($expenseEnd === null || $due <= $expenseEnd)) {
            $items[] = ['expense' => $expense, 'due' => $due];
        }
    }

    usort($items, static function (array $left, array $right): int {
        return $left['due'] <=> $right['due'];
    });
    return $items;
}

<?php

declare(strict_types=1);

/** @return array<int, string> */
function clair_user_roles(): array
{
    return ['admin', 'member', 'viewer'];
}

function clair_utf8_length(string $value): int
{
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? strlen($value) : $count;
}

function clair_valid_iso_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $value,
        new DateTimeZone('UTC')
    );
    return $date !== false && $date->format('Y-m-d') === $value;
}

/** @param mixed $value */
function clair_validate_username($value): string
{
    if (!is_string($value)) {
        throw new InvalidArgumentException(clair_t('error_username_invalid'));
    }

    $username = strtolower(trim($value));
    if (
        strlen($username) < 3 ||
        strlen($username) > 40 ||
        preg_match('/^[a-z0-9][a-z0-9._-]*$/', $username) !== 1
    ) {
        throw new InvalidArgumentException(clair_t('error_username_rules'));
    }

    return $username;
}

/** @param mixed $value */
function clair_validate_display_name($value): string
{
    if (!is_string($value)) {
        throw new InvalidArgumentException(clair_t('error_display_name_invalid'));
    }

    $displayName = trim($value);
    $length = clair_utf8_length($displayName);
    if ($length < 1 || $length > 80) {
        throw new InvalidArgumentException(clair_t('error_display_name_rules'));
    }

    return $displayName;
}

/** @param mixed $value */
function clair_validate_password($value, bool $required = true): ?string
{
    if (!$required && ($value === null || $value === '')) {
        return null;
    }
    if (!is_string($value)) {
        throw new InvalidArgumentException(clair_t('error_password_invalid'));
    }

    $length = strlen($value);
    if ($length < 12 || $length > 256) {
        throw new InvalidArgumentException(clair_t('error_password_rules'));
    }

    return $value;
}

/** @param mixed $value
 *  @return array<string, string>
 */
function clair_validate_initial_admin($value): array
{
    if (!is_array($value)) {
        throw new InvalidArgumentException(clair_t('error_data_invalid'));
    }

    $password = clair_validate_password($value['password'] ?? null);
    $confirmation = $value['passwordConfirmation'] ?? null;
    if (!is_string($confirmation) || !hash_equals($password, $confirmation)) {
        throw new InvalidArgumentException(clair_t('error_password_match'));
    }

    return [
        'username' => clair_validate_username($value['username'] ?? null),
        'displayName' => clair_validate_display_name(
            $value['displayName'] ?? null
        ),
        'password' => $password,
    ];
}

/** @param mixed $value
 *  @return array<string, mixed>
 */
function clair_validate_user_account($value, bool $creating): array
{
    if (!is_array($value)) {
        throw new InvalidArgumentException(clair_t('error_data_invalid'));
    }

    $role = is_string($value['role'] ?? null)
        ? (string) $value['role']
        : '';
    if (!in_array($role, clair_user_roles(), true)) {
        throw new InvalidArgumentException(clair_t('error_role'));
    }
    if (!array_key_exists('active', $value) || !is_bool($value['active'])) {
        throw new InvalidArgumentException(clair_t('error_account_state'));
    }

    $password = clair_validate_password(
        $value['password'] ?? null,
        $creating
    );
    if ($password !== null) {
        $confirmation = $value['passwordConfirmation'] ?? null;
        if (
            !is_string($confirmation) ||
            !hash_equals($password, $confirmation)
        ) {
            throw new InvalidArgumentException(clair_t('error_password_match'));
        }
    }

    return [
        'username' => clair_validate_username($value['username'] ?? null),
        'displayName' => clair_validate_display_name(
            $value['displayName'] ?? null
        ),
        'role' => $role,
        'active' => $value['active'],
        'password' => $password,
    ];
}

/** @param mixed $value
 *  @return array{name: string, color: string}
 */
function clair_validate_category($value): array
{
    if (!is_array($value)) {
        throw new InvalidArgumentException(clair_t('error_data_invalid'));
    }

    $name = is_string($value['name'] ?? null)
        ? trim($value['name'])
        : '';
    $color = is_string($value['color'] ?? null)
        ? strtoupper(trim($value['color']))
        : '';
    $nameLength = clair_utf8_length($name);

    if ($nameLength < 1 || $nameLength > 80) {
        throw new InvalidArgumentException(clair_t('error_category_name'));
    }
    if (preg_match('/^#[0-9A-F]{6}$/', $color) !== 1) {
        throw new InvalidArgumentException(clair_t('error_category_color'));
    }

    return ['name' => $name, 'color' => $color];
}

/** @param mixed $value
 *  @param array<int, string>|null $allowedCategories
 *  @return array<string, mixed>
 */
function clair_validate_expense($value, ?array $allowedCategories = null): array
{
    if (!is_array($value)) {
        throw new InvalidArgumentException(clair_t('error_data_invalid'));
    }

    $name = trim((string) ($value['name'] ?? ''));
    $category = trim((string) ($value['category'] ?? ''));
    $amountCents = $value['amountCents'] ?? null;
    $frequencyCount = $value['frequencyCount'] ?? null;
    $frequencyUnit = (string) ($value['frequencyUnit'] ?? '');
    $nextDueDate = (string) ($value['nextDueDate'] ?? '');
    $paymentDay = $value['paymentDay'] ?? null;
    $endDate = empty($value['endDate']) ? null : (string) $value['endDate'];
    $notes = trim((string) ($value['notes'] ?? ''));

    $nameLength = clair_utf8_length($name);
    if ($nameLength < 1 || $nameLength > 120) {
        throw new InvalidArgumentException(clair_t('error_expense_name'));
    }
    if (
        clair_utf8_length($category) < 1 ||
        clair_utf8_length($category) > 80 ||
        !in_array(
            $category,
            $allowedCategories ?? clair_categories(),
            true
        )
    ) {
        throw new InvalidArgumentException(clair_t('error_category'));
    }
    if (!is_int($amountCents) || $amountCents < 1) {
        throw new InvalidArgumentException(clair_t('error_amount'));
    }
    if (
        !is_int($frequencyCount) ||
        $frequencyCount < 1 ||
        $frequencyCount > 365
    ) {
        throw new InvalidArgumentException(clair_t('error_frequency'));
    }
    if (!in_array($frequencyUnit, ['day', 'week', 'month', 'year'], true)) {
        throw new InvalidArgumentException(clair_t('error_frequency_unit'));
    }
    if (!clair_valid_iso_date($nextDueDate)) {
        throw new InvalidArgumentException(clair_t('error_next_due'));
    }
    if (in_array($frequencyUnit, ['month', 'year'], true)) {
        if ($paymentDay === null) {
            $paymentDay = (int) substr($nextDueDate, 8, 2);
        }
        if (!is_int($paymentDay) || $paymentDay < 1 || $paymentDay > 31) {
            throw new InvalidArgumentException(clair_t('error_payment_day'));
        }
        $nextDueDate = clair_date_with_payment_day($nextDueDate, $paymentDay);
    } else {
        $paymentDay = null;
    }
    if (
        $endDate !== null &&
        (!clair_valid_iso_date($endDate) || $endDate < $nextDueDate)
    ) {
        throw new InvalidArgumentException(clair_t('error_end_date'));
    }
    if (clair_utf8_length($notes) > 1000) {
        throw new InvalidArgumentException(clair_t('error_notes'));
    }

    return [
        'name' => $name,
        'category' => $category,
        'amountCents' => $amountCents,
        'frequencyCount' => $frequencyCount,
        'frequencyUnit' => $frequencyUnit,
        'nextDueDate' => $nextDueDate,
        'paymentDay' => $paymentDay,
        'endDate' => $endDate,
        'active' => !array_key_exists('active', $value) || $value['active'] !== false,
        'notes' => $notes,
    ];
}

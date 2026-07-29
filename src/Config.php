<?php

declare(strict_types=1);

function clair_env(string $name, ?string $default = null): ?string
{
    $value = getenv($name);
    return $value === false || $value === '' ? $default : $value;
}

function clair_env_bool(string $name, bool $default = false): bool
{
    $value = clair_env($name);
    if ($value === null) {
        return $default;
    }

    return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
}

function clair_data_directory(): string
{
    return clair_env('DATA_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data');
}

function clair_is_development(): bool
{
    return clair_env_bool('DEV_NO_AUTH');
}

function clair_secure_cookie(): bool
{
    return clair_env_bool('APP_SECURE_COOKIE');
}

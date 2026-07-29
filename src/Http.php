<?php

declare(strict_types=1);

function clair_security_headers(): void
{
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header(
        "Content-Security-Policy: default-src 'self'; img-src 'self' data:; " .
        "style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; " .
        "font-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; " .
        "form-action 'self'"
    );
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
}

function clair_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** @param mixed $data */
function clair_json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

/** @return mixed */
function clair_request_json()
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        throw new InvalidArgumentException(clair_t('error_data_invalid'));
    }

    try {
        return json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new InvalidArgumentException(clair_t('error_json_invalid'));
    }
}

function clair_request_host(): string
{
    if (clair_env_bool('APP_TRUST_PROXY') && !empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
        return strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_HOST'])[0]));
    }
    return strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
}

function clair_is_same_origin(): bool
{
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin === '') {
        return true;
    }
    $parts = parse_url($origin);
    if (!is_array($parts) || empty($parts['host'])) {
        return false;
    }
    $originHost = strtolower((string) $parts['host']);
    if (isset($parts['port'])) {
        $originHost .= ':' . (int) $parts['port'];
    }
    return hash_equals(clair_request_host(), $originHost);
}

function clair_require_same_origin(): void
{
    if (!clair_is_same_origin()) {
        clair_json_response(['error' => clair_t('error_origin')], 403);
    }
}

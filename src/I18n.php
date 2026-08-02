<?php

declare(strict_types=1);

const CLAIR_DEFAULT_LANGUAGE = 'fr';
const CLAIR_LANGUAGE_COOKIE = 'clair_language';

/** @return array<string, array<string, string>> */
function clair_language_catalog(): array
{
    static $catalog = null;
    if (is_array($catalog)) {
        return $catalog;
    }

    $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Lang.ini';
    $parsed = parse_ini_file($path, true, INI_SCANNER_RAW);
    if (!is_array($parsed) || !isset($parsed[CLAIR_DEFAULT_LANGUAGE])) {
        throw new RuntimeException('Lang.ini est absent ou invalide.');
    }

    $catalog = [];
    foreach ($parsed as $code => $translations) {
        if (
            !is_string($code) ||
            preg_match('/^[a-z]{2,8}$/', $code) !== 1 ||
            !is_array($translations)
        ) {
            continue;
        }
        $catalog[$code] = array_map(
            static function ($value): string {
                return is_string($value) ? $value : (string) $value;
            },
            $translations
        );
    }

    if (!isset($catalog[CLAIR_DEFAULT_LANGUAGE])) {
        throw new RuntimeException('La langue française manque dans Lang.ini.');
    }
    return $catalog;
}

/** @return array<string, array{name: string, flag: string, htmlLang: string, locale: string}> */
function clair_supported_languages(): array
{
    $languages = [];
    foreach (clair_language_catalog() as $code => $translations) {
        $languages[$code] = [
            'name' => $translations['language_name'] ?? strtoupper($code),
            'flag' => $translations['language_flag'] ?? '🌐',
            'htmlLang' => $translations['html_lang'] ?? $code,
            'locale' => $translations['locale'] ?? $code,
        ];
    }
    return $languages;
}

function clair_language_code(): string
{
    $requested = strtolower(trim((string) ($_COOKIE[CLAIR_LANGUAGE_COOKIE] ?? '')));
    return isset(clair_language_catalog()[$requested])
        ? $requested
        : CLAIR_DEFAULT_LANGUAGE;
}

function clair_html_language(?string $language = null): string
{
    $code = $language ?? clair_language_code();
    $languages = clair_supported_languages();
    return $languages[$code]['htmlLang']
        ?? $languages[CLAIR_DEFAULT_LANGUAGE]['htmlLang'];
}

function clair_language_locale(?string $language = null): string
{
    $code = $language ?? clair_language_code();
    $languages = clair_supported_languages();
    return $languages[$code]['locale']
        ?? $languages[CLAIR_DEFAULT_LANGUAGE]['locale'];
}

/** @param array<string, scalar> $replacements */
function clair_t(
    string $key,
    array $replacements = [],
    ?string $language = null
): string {
    $catalog = clair_language_catalog();
    $code = $language ?? clair_language_code();
    $translation = $catalog[$code][$key]
        ?? $catalog[CLAIR_DEFAULT_LANGUAGE][$key]
        ?? $key;

    foreach ($replacements as $name => $value) {
        $translation = str_replace(
            ':' . $name,
            (string) $value,
            $translation
        );
    }
    return $translation;
}

function clair_category_translation_key(string $category): ?string
{
    $keys = [
        'Banque' => 'category_bank',
        'Streaming' => 'category_streaming',
        'Web & cloud' => 'category_web_cloud',
        'Télécom' => 'category_telecom',
        'Énergie' => 'category_energy',
        'Assurance' => 'category_insurance',
        'Maison' => 'category_home',
        'Appartement' => 'category_apartment',
        'Transport' => 'category_transport',
        'Santé' => 'category_health',
        'Mutuelle' => 'category_mutual',
        'Enfants' => 'category_children',
        'Sport' => 'category_sport',
        'Loisirs' => 'category_leisure',
        'Indépendant complémentaire' => 'category_side_business',
        'Autre' => 'category_other',
    ];
    return $keys[$category] ?? null;
}

function clair_category_label(string $category): string
{
    $key = clair_category_translation_key($category);
    return $key !== null ? clair_t($key) : $category;
}

function clair_i18n_state_json(): string
{
    $state = [
        'current' => clair_language_code(),
        'languages' => clair_supported_languages(),
        'catalogs' => clair_language_catalog(),
    ];
    $json = json_encode(
        $state,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE
    );
    return is_string($json) ? $json : '{}';
}

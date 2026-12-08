<?php
/**
 * Gestion des langues (français, anglais, arabe).
 * La langue choisie est gardée dans la session.
 */

// Langues disponibles : code => nom affiché.
function available_languages()
{
    return [
        'fr' => 'Français',
        'en' => 'English',
        'ar' => 'العربية',
    ];
}

// Langue actuellement utilisée (français par défaut).
function current_lang()
{
    $lang = $_SESSION['lang'] ?? 'fr';
    return array_key_exists($lang, available_languages()) ? $lang : 'fr';
}

// Sens d'écriture de la langue courante.
function lang_dir()
{
    return current_lang() === 'ar' ? 'rtl' : 'ltr';
}

// Change la langue si le code est valide.
function set_lang($code)
{
    if (array_key_exists($code, available_languages())) {
        $_SESSION['lang'] = $code;
    }
}

// Toutes les traductions d'une langue.
function translations($lang = null)
{
    $lang = $lang ?? current_lang();
    $all = require __DIR__ . '/../config/translations.php';

    return $all[$lang] ?? $all['fr'];
}

/**
 * Traduit une clé. Exemple : t('nav.home')
 * Les paramètres s'écrivent :name dans la traduction et sont remplacés ici.
 */
function t($key, $params = [])
{
    $translations = translations();

    $text = $translations[$key] ?? $key;

    foreach ($params as $name => $value) {
        $text = str_replace(':' . $name, (string) $value, $text);
    }

    return $text;
}

// URL qui garde la page actuelle et change seulement la langue.
function lang_url($code)
{
    $params = $_GET;
    $params['lang'] = $code;

    return BASE_URL . '/index.php?' . http_build_query($params);
}

// Petites traductions envoyées au JavaScript de validation.
function js_translations()
{
    return [
        'required' => t('js.required'),
        'min'      => t('js.min', ['min' => ':min']),
        'max'      => t('js.max', ['max' => ':max']),
        'phone'    => t('js.phone'),
        'email'    => t('js.email'),
        'match'    => t('js.match'),
        'int'      => t('js.int', ['min' => ':min', 'max' => ':max']),
        'prefix'   => t('js.prefix'),
        'invalid'  => t('js.invalid'),
    ];
}

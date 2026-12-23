<?php

/**
 * Tiny translation system: no framework, just 3 PHP arrays (lang/en.php,
 * lang/fr.php, lang/ar.php) and a global t() function to read from them.
 *
 * Usage: Translator::init() once at the top of a page (header.php /
 * header-back.php already do this), then call t('some_key') anywhere.
 * The chosen language is remembered in a cookie so it persists between pages.
 */
class Translator
{
    private static string $lang = 'en';
    private static array $strings = [];
    private const ALLOWED = ['en', 'fr', 'ar'];

    public static function init(): void
    {
        // a nav link like "pets.php?lang=fr" was clicked: remember it, then
        // reload the same page WITHOUT "?lang=..." in the address bar
        if (isset($_GET['lang']) && in_array($_GET['lang'], self::ALLOWED, true)) {
            setcookie('mb_lang', $_GET['lang'], time() + 60 * 60 * 24 * 365, '/');
            $query = $_GET;
            unset($query['lang']);
            $qs = http_build_query($query);
            $path = strtok($_SERVER['REQUEST_URI'], '?');
            header('Location: ' . $path . ($qs !== '' ? '?' . $qs : ''));
            exit;
        }

        $lang = $_COOKIE['mb_lang'] ?? 'en';
        self::$lang = in_array($lang, self::ALLOWED, true) ? $lang : 'en';

        $enFile = __DIR__ . '/../lang/en.php';
        self::$strings = is_file($enFile) ? require $enFile : [];

        if (self::$lang !== 'en') {
            $file = __DIR__ . '/../lang/' . self::$lang . '.php';
            if (is_file($file)) {
                // merge on top of English, so any key not yet translated still shows something
                self::$strings = array_merge(self::$strings, require $file);
            }
        }
    }

    public static function lang(): string
    {
        return self::$lang;
    }

    public static function dir(): string
    {
        return self::$lang === 'ar' ? 'rtl' : 'ltr';
    }

    public static function get(string $key): string
    {
        return self::$strings[$key] ?? $key;
    }
}

if (!function_exists('t')) {
    function t(string $key): string
    {
        return htmlspecialchars(Translator::get($key), ENT_QUOTES, 'UTF-8');
    }

    /** same as t(), but does NOT escape - only for strings that already contain safe HTML */
    function traw(string $key): string
    {
        return Translator::get($key);
    }
}

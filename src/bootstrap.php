<?php
declare(strict_types=1);

define('MM_ROOT', dirname(__DIR__));
define('MM_VERSION', '0.2.0');

$cfgFile = MM_ROOT . '/config/config.php';
$GLOBALS['MM_CONFIG'] = require (is_file($cfgFile) ? $cfgFile : MM_ROOT . '/config/config.sample.php');

require MM_ROOT . '/src/helpers.php';
require MM_ROOT . '/src/Database.php';
require MM_ROOT . '/src/Mailer.php';
require MM_ROOT . '/src/Router.php';
require MM_ROOT . '/src/Ai.php';
require MM_ROOT . '/src/notify.php';
require MM_ROOT . '/src/Inbox.php';

date_default_timezone_set((string)config('site.timezone', 'Europe/Rome'));
mb_internal_encoding('UTF-8');

if (config('site.debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

if (PHP_SAPI !== 'cli') {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('mmsess');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path() ?: '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
}

Database::connect(config('db'));

// Ricorda l'indirizzo pubblico del sito per i link nelle email inviate da bin/cron.php
// (solo durante le visite di un amministratore, per non fidarsi di intestazioni Host arbitrarie)
if (PHP_SAPI !== 'cli' && (string)config('site.base_url', '') === '' && is_role('admin')
    && setting('base_url_seen') !== base_url()) {
    set_setting('base_url_seen', base_url());
}

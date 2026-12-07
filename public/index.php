<?php
declare(strict_types=1);

// Controllo dei requisiti: messaggio chiaro invece di una pagina bianca
$mmMissing = [];
if (PHP_VERSION_ID < 80100) {
    $mmMissing[] = 'PHP 8.1 o successivo (ora: ' . PHP_VERSION . ')';
}
foreach (['pdo', 'gd', 'mbstring'] as $mmExt) {
    if (!extension_loaded($mmExt)) {
        $mmMissing[] = "estensione PHP \"$mmExt\"";
    }
}
if (!extension_loaded('pdo_sqlite') && !extension_loaded('pdo_mysql')) {
    $mmMissing[] = 'estensione PHP "pdo_sqlite" oppure "pdo_mysql"';
}
foreach (['/data', '/public/uploads'] as $mmDir) {
    if (!is_writable(dirname(__DIR__) . $mmDir)) {
        $mmMissing[] = "permesso di scrittura sulla cartella $mmDir";
    }
}
if ($mmMissing) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Requisiti mancanti</title>'
        . '<body style="font-family:system-ui;max-width:640px;margin:3rem auto;padding:0 1rem">'
        . '<h1>MioMunicipio: requisiti mancanti</h1><p>Per funzionare la piattaforma ha bisogno di:</p><ul><li>'
        . implode('</li><li>', array_map('htmlspecialchars', $mmMissing))
        . '</li></ul><p>Puoi sistemarli dal pannello dell\'hosting (sezione PHP e gestione file).</p>';
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';

$router = new Router();
foreach (['pages', 'auth', 'reports', 'proposals', 'foia', 'data', 'admin', 'cron'] as $mod) {
    require MM_ROOT . '/src/routes/' . $mod . '.php';
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$bp = base_path();
if ($bp !== '' && strpos($path, $bp) === 0) {
    $path = substr($path, strlen($bp));
}
if (strpos($path, '/index.php') === 0) {
    $path = substr($path, 10);
}
// Primo avvio: se non esiste ancora un amministratore, porta alla configurazione
if ((int)Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin'") === 0
    && !in_array(rtrim($path, '/'), ['/configurazione'], true)) {
    redirect('configurazione');
}

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', rawurldecode($path));
} catch (Throwable $e) {
    log_event('ERRORE: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if (config('site.debug')) {
        echo '<pre>' . e((string)$e) . '</pre>';
    } else {
        view('error', ['title' => 'Errore', 'message' => 'Si è verificato un errore imprevisto. Riprova tra poco.']);
    }
}

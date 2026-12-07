<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$router = new Router();
foreach (['pages', 'auth', 'reports', 'proposals', 'foia', 'data', 'admin'] as $mod) {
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

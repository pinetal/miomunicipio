<?php
// Attività periodiche di MioMunicipio (risposte FOIA via email, promemoria).
// Esempio di pianificazione ogni 15 minuti:  */15 * * * * php /percorso/miomunicipio/bin/cron.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit("Solo da riga di comando\n");
}
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require dirname(__DIR__) . '/src/bootstrap.php';
$router = new Router();
require MM_ROOT . '/src/routes/foia.php';
require MM_ROOT . '/src/routes/cron.php';
echo json_encode(run_cron(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";

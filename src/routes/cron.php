<?php
declare(strict_types=1);

/**
 * Attività periodiche: lettura delle risposte FOIA e promemoria delle scadenze.
 * Da eseguire ogni 15-30 minuti con "php bin/cron.php" oppure via web con
 * https://sito/cron?key=CHIAVE (se in configurazione c'è 'cron_key').
 */

function run_cron(): array
{
    $out = [];
    try {
        $out['inbox'] = Inbox::process();
    } catch (Throwable $e) {
        log_event('Cron: ' . $e->getMessage());
        $out['inbox'] = ['error' => $e->getMessage()];
    }

    // Promemoria: richieste FOIA senza risposta oltre i 30 giorni
    $limit = date('Y-m-d', time() - 30 * 86400);
    $n = 0;
    foreach (Database::all("SELECT * FROM foia WHERE status = 'inviata' AND reminded = 0 AND sent_at < ?", [$limit]) as $f) {
        notify_user((int)$f['user_id'], 'Termine scaduto: puoi chiedere il riesame',
            "sono passati 30 giorni dall'invio della richiesta \"{$f['subject']}\" a {$f['ente']} e non risulta una risposta.\n\n"
            . "Se l'ente non ha risposto, puoi chiedere il riesame al Responsabile per la trasparenza: la lettera è già pronta qui:\n"
            . abs_url('foia/' . $f['id']) . "\n\nSe invece hai ricevuto una risposta, registra l'esito nella stessa pagina.");
        Database::update('foia', ['reminded' => 1], 'id = ?', [$f['id']]);
        $n++;
    }
    $out['reminders'] = $n;
    set_setting('cron_last', now());
    return $out;
}

$router->get('/cron', function () {
    $key = (string)config('cron_key', '');
    if ($key === '' || !hash_equals($key, input('key'))) {
        not_found();
    }
    json_response(run_cron());
});

<?php
declare(strict_types=1);

/**
 * Accesso civico generalizzato (FOIA italiano, art. 5 c. 2 d.lgs. 33/2013).
 * La piattaforma prepara la richiesta; il cittadino la invia con la propria
 * email o PEC e ne registra l'esito nel registro pubblico.
 */

function foia_or_404(int $id, bool $ownerOnly = false): array
{
    $f = Database::one('SELECT f.*, c.name AS comune, c.email_foia, c.pec, c.url_trasparenza
        FROM foia f LEFT JOIN comuni c ON c.id = f.comune_id WHERE f.id = ?', [$id]);
    if (!$f) {
        not_found();
    }
    $mine = user() && (int)user()['id'] === (int)$f['user_id'];
    if ($ownerOnly && !$mine) {
        forbidden();
    }
    if (!$mine && !is_staff() && (!$f['is_public'] || $f['status'] === 'bozza')) {
        not_found();
    }
    $f['mine'] = $mine;
    return $f;
}

/** Data dell'ultima richiesta di riesame, se presente. */
function foia_riesame_date(int $id): ?string
{
    $d = Database::value("SELECT note FROM foia_updates WHERE foia_id = ? AND status = 'riesame' ORDER BY id DESC LIMIT 1", [$id]);
    return $d && preg_match('/^\d{4}-\d{2}-\d{2}/', $d) ? substr($d, 0, 10) : null;
}

/** Scadenza in corso: [data, descrizione] oppure null. */
function foia_deadline(array $f): ?array
{
    if ($f['status'] === 'inviata' && $f['sent_at']) {
        return [add_days($f['sent_at'], 30), "Termine per la risposta dell'ente (30 giorni)"];
    }
    if ($f['status'] === 'riesame' && ($d = foia_riesame_date((int)$f['id']))) {
        return [add_days($d, 20), 'Termine per la decisione sul riesame (20 giorni)'];
    }
    return null;
}

function foia_recipient(array $f): string
{
    return $f['comune_id'] ? 'Comune di ' . $f['comune'] : $f['ente'];
}

function foia_letter(array $f, array $u, string $type = 'richiesta'): string
{
    $ente = foia_recipient($f);
    $contact = $f['contact'] ?: $u['email'];
    $formati = [
        'elettronico' => 'in formato elettronico, preferibilmente aperto e rielaborabile (ad es. CSV, ODS, PDF testuale), all\'indirizzo sopra indicato',
        'copia' => 'in copia cartacea, previo rimborso del solo costo di riproduzione',
        'visione' => 'mediante presa visione presso gli uffici, in data e orario da concordare',
    ];
    if ($type === 'riesame') {
        $sent = $f['sent_at'] ? fmt_date($f['sent_at']) : '[data di invio]';
        $esito = match ($f['status']) {
            'respinta' => 'con provvedimento del ' . fmt_date($f['response_at']) . " l'amministrazione ha respinto la richiesta",
            'parziale' => 'con provvedimento del ' . fmt_date($f['response_at']) . " l'amministrazione ha accolto la richiesta solo in parte",
            default => "ad oggi, decorso il termine di trenta giorni previsto dall'art. 5, comma 6, del d.lgs. 33/2013, non è pervenuto alcun provvedimento espresso",
        };
        return "Al Responsabile della prevenzione della corruzione e della trasparenza\n$ente\n\n"
            . "OGGETTO: Richiesta di riesame ai sensi dell'art. 5, comma 7, del d.lgs. 14 marzo 2013, n. 33 – {$f['subject']}\n\n"
            . "Il/La sottoscritto/a {$u['name']}, recapito per le comunicazioni: $contact,\n\n"
            . "PREMESSO\n\n"
            . "- di aver presentato in data $sent a codesta amministrazione una richiesta di accesso civico generalizzato avente ad oggetto: {$f['subject']};\n"
            . "- che $esito;\n\n"
            . "CHIEDE\n\n"
            . "il riesame della richiesta ai sensi dell'art. 5, comma 7, del d.lgs. 33/2013, e che la S.V. si pronunci con provvedimento motivato entro il termine di venti giorni.\n\n"
            . "Si ricorda che il diniego, anche parziale, è ammesso solo nei casi e nei limiti stabiliti dall'art. 5-bis del d.lgs. 33/2013 e deve essere adeguatamente motivato; ove i documenti contengano dati personali di terzi, si chiede in subordine l'accesso parziale con l'oscuramento di tali dati (art. 5-bis, comma 4).\n\n"
            . "Si richiamano integralmente i dati e i documenti indicati nella richiesta originaria:\n\n{$f['body']}\n\n"
            . "Luogo e data ____________________\n\nFirma ____________________\n\n"
            . "Allegati: copia della richiesta originaria" . ($f['status'] !== 'inviata' && $f['status'] !== 'riesame' ? ' e del provvedimento ricevuto' : '')
            . "; copia del documento d'identità (non necessaria se l'istanza è inviata dalla propria PEC o firmata digitalmente).\n";
    }
    return "Spett.le $ente\nUfficio che detiene i dati / Ufficio Relazioni con il Pubblico\n\n"
        . "OGGETTO: Richiesta di accesso civico generalizzato ai sensi dell'art. 5, comma 2, del d.lgs. 14 marzo 2013, n. 33 – {$f['subject']}\n\n"
        . "Il/La sottoscritto/a {$u['name']}, recapito per le comunicazioni: $contact,\n\n"
        . "CHIEDE\n\n"
        . "ai sensi dell'art. 5, comma 2, del d.lgs. 33/2013, di accedere ai seguenti dati e documenti detenuti da codesta amministrazione:\n\n"
        . $f['body'] . "\n\n"
        . "e che gli stessi siano messi a disposizione " . ($formati[$f['format']] ?? $formati['elettronico']) . ".\n\n"
        . "Qualora i documenti contengano dati personali di terzi o altre informazioni sottratte all'accesso ai sensi dell'art. 5-bis, si chiede l'accesso parziale, con l'oscuramento delle sole parti non ostensibili (art. 5-bis, comma 4).\n\n"
        . "Il/La sottoscritto/a ricorda che:\n"
        . "- il procedimento deve concludersi con provvedimento espresso e motivato entro trenta giorni dalla presentazione dell'istanza (art. 5, comma 6);\n"
        . "- il rilascio di dati o documenti in formato elettronico è gratuito, salvo il rimborso del costo effettivamente sostenuto e documentato per la riproduzione su supporti materiali (art. 5, comma 4);\n"
        . "- la richiesta non richiede motivazione (art. 5, comma 3).\n\n"
        . "Luogo e data ____________________\n\nFirma ____________________\n\n"
        . "Allegato: copia del documento d'identità (non necessaria se la richiesta è inviata dalla propria PEC o firmata digitalmente).\n";
}

$router->get('/foia', function () {
    $where = "f.is_public = 1 AND f.status <> 'bozza'";
    $params = [];
    if ((int)input('comune') > 0) {
        $where .= ' AND f.comune_id = ?';
        $params[] = (int)input('comune');
    }
    $total = (int)Database::value("SELECT COUNT(*) FROM foia f WHERE $where", $params);
    $pg = paginate($total, 25);
    $items = Database::all("SELECT f.*, c.name AS comune FROM foia f LEFT JOIN comuni c ON c.id = f.comune_id
        WHERE $where ORDER BY COALESCE(f.sent_at, f.created_at) DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}", $params);
    view('foia/index', ['title' => 'Accesso civico (FOIA)', 'items' => $items, 'pg' => $pg, 'total' => $total, 'comuni' => comuni_active()]);
});

$router->get('/foia/nuova', function () {
    $u = require_verified();
    view('foia/new', ['title' => 'Nuova richiesta FOIA', 'comuni' => comuni_active(), 'u' => $u, 'ai' => Ai::enabled()]);
});

$router->post('/foia/assistente', function () {
    verify_post();
    require_verified();
    if (!Ai::enabled()) {
        json_response(['error' => 'Assistente non disponibile.'], 400);
    }
    $_SESSION['ai_calls'] = array_filter($_SESSION['ai_calls'] ?? [], fn($t) => $t > time() - 3600);
    if (count($_SESSION['ai_calls']) >= 10) {
        json_response(['error' => "Hai usato l'assistente troppe volte nell'ultima ora. Riprova più tardi."], 429);
    }
    $_SESSION['ai_calls'][] = time();
    $need = mb_substr(input('need'), 0, 3000);
    if (mb_strlen($need) < 15) {
        json_response(['error' => 'Descrivi un po\' meglio cosa vuoi sapere.'], 400);
    }
    $ente = input('ente') ?: 'Comune';
    $r = Ai::foiaDraft($ente, $need);
    if (!$r) {
        json_response(['error' => "L'assistente non ha risposto. Scrivi la richiesta a mano oppure riprova."], 502);
    }
    json_response($r);
});

$router->post('/foia/nuova', function () {
    verify_post();
    $u = require_verified();
    keep_old();
    $comune = (int)input('comune_id');
    $ente = input('ente');
    $errors = [];
    if ($comune > 0) {
        $c = Database::one('SELECT * FROM comuni WHERE id = ? AND active = 1', [$comune]);
        if (!$c) {
            $errors[] = "Scegli l'ente destinatario.";
        } else {
            $ente = 'Comune di ' . $c['name'];
        }
    } elseif (mb_strlen($ente) < 3) {
        $errors[] = "Scegli un Comune dall'elenco oppure scrivi il nome dell'ente destinatario.";
    }
    $subject = input('subject');
    $body = input('body');
    if (mb_strlen($subject) < 8 || mb_strlen($subject) > 200) {
        $errors[] = "L'oggetto deve avere tra 8 e 200 caratteri.";
    }
    if (mb_strlen($body) < 20) {
        $errors[] = 'Elenca con precisione i dati o i documenti che chiedi.';
    }
    $contact = input('contact') ?: $u['email'];
    if (!filter_var($contact, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Il recapito per la risposta deve essere un indirizzo email o PEC valido.";
    }
    $format = in_array(input('format'), ['elettronico', 'copia', 'visione'], true) ? input('format') : 'elettronico';
    if ($errors) {
        foreach ($errors as $er) {
            flash('error', $er);
        }
        redirect('foia/nuova');
    }
    $id = Database::insert('foia', [
        'user_id' => $u['id'], 'comune_id' => $comune ?: null, 'ente' => $ente, 'subject' => $subject,
        'body' => $body, 'contact' => $contact, 'format' => $format, 'status' => 'bozza',
        'is_public' => empty($_POST['private']) ? 1 : 0, 'created_at' => now(), 'updated_at' => now(),
    ]);
    clear_old();
    flash('success', 'Richiesta preparata. Ora inviala all\'ente e poi segna qui la data di invio.');
    redirect('foia/' . $id);
});

$router->get('/foia/{id}', function (int $id) {
    $f = foia_or_404($id);
    $u = user();
    view('foia/show', [
        'title' => $f['subject'], 'f' => $f,
        'letter' => $f['mine'] ? foia_letter($f, $u) : null,
        'riesame' => $f['mine'] && in_array($f['status'], ['inviata', 'respinta', 'parziale', 'riesame'], true) ? foia_letter($f, $u, 'riesame') : null,
        'updates' => Database::all('SELECT * FROM foia_updates WHERE foia_id = ? ORDER BY id', [$id]),
        'deadline' => foia_deadline($f),
    ]);
});

$router->get('/foia/{id}/lettera', function (int $id) {
    $f = foia_or_404($id, true);
    $type = input('tipo') === 'riesame' ? 'riesame' : 'richiesta';
    view('foia/print', ['title' => $f['subject'], 'text' => foia_letter($f, user(), $type)], '');
});

$router->post('/foia/{id}/inviata', function (int $id) {
    verify_post();
    $f = foia_or_404($id, true);
    $d = input('sent_at');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || $d > today()) {
        flash('error', 'Indica una data di invio valida (non nel futuro).');
        redirect('foia/' . $id);
    }
    Database::update('foia', ['status' => 'inviata', 'sent_at' => $d, 'updated_at' => now()], 'id = ?', [$id]);
    Database::insert('foia_updates', ['foia_id' => $id, 'status' => 'inviata',
        'note' => 'Richiesta inviata il ' . fmt_date($d) . (input('channel') ? ' tramite ' . input('channel') : '') . '.', 'created_at' => now()]);
    flash('success', 'Registrato. L\'ente ha 30 giorni per rispondere: ti ricorderemo la scadenza qui.');
    redirect('foia/' . $id);
});

$router->post('/foia/{id}/esito', function (int $id) {
    verify_post();
    $f = foia_or_404($id, true);
    $status = input('status');
    $allowed = $f['status'] === 'riesame' ? ['riesame_ok', 'riesame_no'] : ['accolta', 'parziale', 'respinta', 'ritirata'];
    if (!in_array($status, $allowed, true)) {
        flash('error', "Scegli l'esito.");
        redirect('foia/' . $id);
    }
    $d = input('response_at') ?: today();
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
        $d = today();
    }
    try {
        $file = save_document('file');
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
        redirect('foia/' . $id);
    }
    $data = ['status' => $status, 'response_at' => $d, 'updated_at' => now()];
    if (input('summary') !== '') {
        $data['response_summary'] = input('summary');
    }
    if ($file) {
        $data['response_file'] = $file;
    }
    Database::update('foia', $data, 'id = ?', [$id]);
    Database::insert('foia_updates', ['foia_id' => $id, 'status' => $status,
        'note' => 'Esito registrato: ' . foia_statuses()[$status][0] . ' (' . fmt_date($d) . ').', 'file' => $file, 'created_at' => now()]);
    flash('success', 'Esito registrato. Grazie: ora è consultabile da tutti nel registro.');
    redirect('foia/' . $id);
});

$router->post('/foia/{id}/riesame', function (int $id) {
    verify_post();
    $f = foia_or_404($id, true);
    $d = input('date');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || $d > today()) {
        flash('error', 'Indica la data di invio del riesame.');
        redirect('foia/' . $id);
    }
    Database::update('foia', ['status' => 'riesame', 'updated_at' => now()], 'id = ?', [$id]);
    // la nota inizia con la data: serve per calcolare il termine di 20 giorni
    Database::insert('foia_updates', ['foia_id' => $id, 'status' => 'riesame',
        'note' => $d . ' – Richiesta di riesame inviata al Responsabile per la trasparenza.', 'created_at' => now()]);
    flash('success', 'Riesame registrato. Il Responsabile per la trasparenza ha 20 giorni per decidere.');
    redirect('foia/' . $id);
});

$router->post('/foia/{id}/visibilita', function (int $id) {
    verify_post();
    $f = foia_or_404($id, true);
    Database::update('foia', ['is_public' => $f['is_public'] ? 0 : 1, 'updated_at' => now()], 'id = ?', [$id]);
    flash('success', $f['is_public'] ? 'La richiesta ora è privata.' : 'La richiesta ora è visibile nel registro pubblico.');
    redirect('foia/' . $id);
});

$router->post('/foia/{id}/elimina', function (int $id) {
    verify_post();
    $f = foia_or_404($id, true);
    if ($f['status'] !== 'bozza') {
        flash('error', 'Puoi eliminare solo le richieste non ancora inviate.');
        redirect('foia/' . $id);
    }
    Database::q('DELETE FROM foia WHERE id = ?', [$id]);
    flash('success', 'Bozza eliminata.');
    redirect('profilo');
});

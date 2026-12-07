<?php
declare(strict_types=1);

/** Segnalazioni di problemi sul territorio. */

function report_or_404(int $id): array
{
    $r = Database::one(
        'SELECT r.*, c.name AS comune, c.email_segnalazioni, c.pec, cat.name AS category, cat.icon,
                u.name AS user_name
         FROM reports r JOIN comuni c ON c.id = r.comune_id JOIN categories cat ON cat.id = r.category_id
         JOIN users u ON u.id = r.user_id WHERE r.id = ?', [$id]);
    if (!$r) {
        not_found();
    }
    $mine = user() && (int)user()['id'] === (int)$r['user_id'];
    if (in_array($r['status'], ['moderazione', 'respinta'], true) && !$mine && !is_staff()) {
        not_found();
    }
    return $r;
}

function report_public_where(): string
{
    return "r.status NOT IN ('moderazione','respinta')";
}

$router->get('/segnalazioni', function () {
    $where = [report_public_where()];
    $params = [];
    foreach (['comune' => 'r.comune_id', 'categoria' => 'r.category_id'] as $k => $col) {
        if ((int)input($k) > 0) {
            $where[] = "$col = ?";
            $params[] = (int)input($k);
        }
    }
    if (input('stato') !== '' && isset(report_statuses()[input('stato')])) {
        $where[] = 'r.status = ?';
        $params[] = input('stato');
    }
    $w = implode(' AND ', $where);
    $total = (int)Database::value("SELECT COUNT(*) FROM reports r WHERE $w", $params);
    $pg = paginate($total, 24);
    $reports = Database::all(
        "SELECT r.*, c.name AS comune, cat.name AS category, cat.icon,
            (SELECT COUNT(*) FROM supports s WHERE s.entity='report' AND s.entity_id=r.id) AS supports
         FROM reports r JOIN comuni c ON c.id = r.comune_id JOIN categories cat ON cat.id = r.category_id
         WHERE $w ORDER BY r.created_at DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}", $params);
    view('reports/index', [
        'title' => 'Segnalazioni', 'reports' => $reports, 'pg' => $pg, 'total' => $total,
        'comuni' => comuni_active(), 'categories' => categories_active(),
    ]);
});

$router->get('/segnalazioni/nuova', function () {
    require_verified();
    view('reports/new', ['title' => 'Nuova segnalazione', 'comuni' => comuni_active(), 'categories' => categories_active()]);
});

$router->post('/segnalazioni/nuova', function () {
    verify_post();
    $u = require_verified();
    keep_old();
    $errors = [];
    $comune = (int)input('comune_id');
    $cat = (int)input('category_id');
    $title = input('title');
    $desc = input('description');
    $lat = input('lat') !== '' ? (float)input('lat') : null;
    $lng = input('lng') !== '' ? (float)input('lng') : null;
    if (!Database::value('SELECT 1 FROM comuni WHERE id = ? AND active = 1', [$comune])) {
        $errors[] = 'Scegli il Comune.';
    }
    if (!Database::value('SELECT 1 FROM categories WHERE id = ? AND active = 1', [$cat])) {
        $errors[] = 'Scegli una categoria.';
    }
    if (mb_strlen($title) < 5 || mb_strlen($title) > 120) {
        $errors[] = 'Il titolo deve avere tra 5 e 120 caratteri.';
    }
    if (mb_strlen($desc) < 15) {
        $errors[] = 'Descrivi il problema con almeno qualche parola in più.';
    }
    if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180) {
        $errors[] = 'Indica il punto sulla mappa.';
    }
    if (empty($_POST['conferma'])) {
        $errors[] = 'Conferma di aver letto le regole sulla pubblicazione.';
    }
    $recent = (int)Database::value('SELECT COUNT(*) FROM reports WHERE user_id = ? AND created_at > ?',
        [$u['id'], date('Y-m-d H:i:s', time() - 86400)]);
    if ($recent >= (int)config('rules.reports_per_day', 10)) {
        $errors[] = 'Hai raggiunto il numero massimo di segnalazioni per oggi. Riprova domani.';
    }
    $photo = null;
    if (!$errors) {
        try {
            $photo = save_photo('photo');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
    if ($errors) {
        foreach ($errors as $er) {
            flash('error', $er);
        }
        redirect('segnalazioni/nuova');
    }
    $status = config('rules.moderate_reports', true) && !is_staff() ? 'moderazione' : 'pubblicata';
    $id = Database::insert('reports', [
        'user_id' => $u['id'], 'comune_id' => $comune, 'category_id' => $cat,
        'title' => $title, 'description' => $desc, 'lat' => $lat, 'lng' => $lng,
        'address' => mb_substr(input('address'), 0, 250) ?: null, 'photo' => $photo,
        'status' => $status, 'created_at' => now(), 'updated_at' => now(),
    ]);
    Database::insert('report_updates', ['report_id' => $id, 'user_id' => $u['id'], 'status' => $status,
        'note' => 'Segnalazione creata.', 'created_at' => now()]);
    clear_old();
    if ($status === 'moderazione') {
        notify_staff('Nuova segnalazione da verificare', "\"$title\"\n" . abs_url('admin/moderazione'));
        flash('success', 'Grazie! La segnalazione sarà pubblicata dopo una rapida verifica dei moderatori.');
    } else {
        flash('success', 'Segnalazione pubblicata.');
    }
    redirect('segnalazioni/' . $id);
});

$router->get('/segnalazioni/{id}', function (int $id) {
    $r = report_or_404($id);
    view('reports/show', [
        'title' => $r['title'], 'r' => $r,
        'updates' => Database::all('SELECT ru.*, u.name AS user_name, u.role AS user_role FROM report_updates ru LEFT JOIN users u ON u.id = ru.user_id WHERE ru.report_id = ? ORDER BY ru.created_at', [$id]),
        'comments' => comments_for('report', $id),
        'supports' => support_count('report', $id),
        'supported' => has_supported('report', $id),
        'mine' => user() && (int)user()['id'] === (int)$r['user_id'],
    ]);
});

$router->post('/segnalazioni/{id}/sostieni', function (int $id) {
    report_or_404($id);
    handle_support('report', $id, 'segnalazioni/' . $id);
});

$router->post('/segnalazioni/{id}/commenta', function (int $id) {
    report_or_404($id);
    handle_comment('report', $id, 'segnalazioni/' . $id);
});

$router->post('/segnalazioni/{id}/abuso', function (int $id) {
    report_or_404($id);
    handle_flag('report', $id, 'segnalazioni/' . $id);
});

/** Aggiornamento di stato: staff (tutti gli stati) o autore (solo "risolta"). */
$router->post('/segnalazioni/{id}/aggiorna', function (int $id) {
    verify_post();
    $u = require_verified();
    $r = report_or_404($id);
    $mine = (int)$u['id'] === (int)$r['user_id'];
    $status = input('status');
    $note = input('note');
    $official = !empty($_POST['official']) && is_staff();
    if (!is_staff()) {
        if (!$mine || $status !== 'risolta') {
            forbidden();
        }
    }
    if ($status !== '' && !isset(report_statuses()[$status])) {
        $status = '';
    }
    if ($status === '' && $note === '') {
        flash('error', 'Scegli un nuovo stato o scrivi una nota.');
        redirect('segnalazioni/' . $id);
    }
    $data = ['updated_at' => now()];
    if ($status !== '' && $status !== $r['status']) {
        $data['status'] = $status;
        if ($status === 'risolta') {
            $data['resolved_at'] = now();
        }
        if ($status === 'in_carico' && !$r['answered_at']) {
            $data['answered_at'] = now();
        }
    }
    if ($official && !$r['answered_at']) {
        $data['answered_at'] = now();
    }
    Database::update('reports', $data, 'id = ?', [$id]);
    Database::insert('report_updates', [
        'report_id' => $id, 'user_id' => $u['id'], 'status' => $data['status'] ?? null,
        'note' => $note ?: null, 'is_official' => $official ? 1 : 0, 'created_at' => now(),
    ]);
    if (!$mine) {
        $label = isset($data['status']) ? report_statuses()[$data['status']][0] : 'aggiornata';
        notify_user((int)$r['user_id'], 'La tua segnalazione è stata aggiornata',
            "la segnalazione \"{$r['title']}\" ora è: $label." . ($note ? "\n\nNota: $note" : '')
            . "\n\n" . abs_url('segnalazioni/' . $id));
    }
    flash('success', 'Segnalazione aggiornata.');
    redirect('segnalazioni/' . $id);
});

/** Inoltro della segnalazione all'indirizzo ufficiale del Comune (solo staff). */
$router->post('/segnalazioni/{id}/inoltra', function (int $id) {
    verify_post();
    $u = require_staff();
    $r = report_or_404($id);
    $to = $r['email_segnalazioni'] ?: $r['pec'];
    if (!$to) {
        flash('error', 'Questo Comune non ha un indirizzo email per le segnalazioni. Aggiungilo in Amministrazione → Comuni.');
        redirect('segnalazioni/' . $id);
    }
    $body = "Gentile Ufficio,\n\nvi inoltriamo una segnalazione inviata da un cittadino tramite "
        . config('site.name') . ", piattaforma civica indipendente.\n\n"
        . "Oggetto: {$r['title']}\nCategoria: {$r['category']}\n"
        . ($r['address'] ? "Indirizzo indicativo: {$r['address']}\n" : '')
        . ($r['lat'] ? "Coordinate: {$r['lat']}, {$r['lng']} (https://www.openstreetmap.org/?mlat={$r['lat']}&mlon={$r['lng']}#map=19/{$r['lat']}/{$r['lng']})\n" : '')
        . "Data della segnalazione: " . fmt_date($r['created_at'], true) . "\n\n"
        . "Descrizione:\n{$r['description']}\n\n"
        . ($r['photo'] ? "Foto: " . base_url() . '/uploads/' . $r['photo'] . "\n\n" : '')
        . "Scheda pubblica e aggiornamenti: " . abs_url('segnalazioni/' . $id) . "\n\n"
        . "Vi chiediamo cortesemente di comunicarci la presa in carico e la risoluzione rispondendo a questo messaggio: "
        . "pubblicheremo l'esito nella scheda della segnalazione.\n\nCordiali saluti,\n" . config('site.operator')
        . "\n" . config('site.name') . "\n";
    $ok = Mailer::send($to, 'Segnalazione cittadina n. ' . $id . ': ' . $r['title'], $body, (string)config('site.operator_email'));
    if (!$ok) {
        flash('error', "Invio non riuscito: controlla la configurazione email (vedi data/app.log).");
        redirect('segnalazioni/' . $id);
    }
    Database::update('reports', ['status' => 'inoltrata', 'forwarded_at' => now(), 'updated_at' => now()], 'id = ?', [$id]);
    Database::insert('report_updates', ['report_id' => $id, 'user_id' => $u['id'], 'status' => 'inoltrata',
        'note' => "Inoltrata via email all'indirizzo ufficiale del Comune di {$r['comune']}.", 'created_at' => now()]);
    notify_user((int)$r['user_id'], 'Segnalazione inoltrata al Comune',
        "la tua segnalazione \"{$r['title']}\" è stata inoltrata al Comune di {$r['comune']}.\n\n" . abs_url('segnalazioni/' . $id));
    flash('success', 'Segnalazione inoltrata al Comune.');
    redirect('segnalazioni/' . $id);
});

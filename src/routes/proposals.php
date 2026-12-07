<?php
declare(strict_types=1);

/** Proposte dei cittadini con raccolta di sostegni e consegna al Comune. */

function proposal_or_404(int $id): array
{
    $p = Database::one(
        'SELECT p.*, c.name AS comune, c.email_segnalazioni, c.pec, u.name AS user_name
         FROM proposals p JOIN comuni c ON c.id = p.comune_id JOIN users u ON u.id = p.user_id WHERE p.id = ?', [$id]);
    if (!$p) {
        not_found();
    }
    $mine = user() && (int)user()['id'] === (int)$p['user_id'];
    if (in_array($p['status'], ['moderazione', 'respinta'], true) && !$mine && !is_staff()) {
        not_found();
    }
    return $p;
}

$router->get('/proposte', function () {
    $where = ["p.status NOT IN ('moderazione','respinta')"];
    $params = [];
    if ((int)input('comune') > 0) {
        $where[] = 'p.comune_id = ?';
        $params[] = (int)input('comune');
    }
    if (input('stato') !== '' && isset(proposal_statuses()[input('stato')])) {
        $where[] = 'p.status = ?';
        $params[] = input('stato');
    }
    $w = implode(' AND ', $where);
    $order = input('ordina') === 'sostegni' ? 'supports DESC, p.created_at DESC' : 'p.created_at DESC';
    $total = (int)Database::value("SELECT COUNT(*) FROM proposals p WHERE $w", $params);
    $pg = paginate($total, 20);
    $items = Database::all(
        "SELECT p.*, c.name AS comune,
            (SELECT COUNT(*) FROM supports s WHERE s.entity='proposal' AND s.entity_id=p.id) AS supports,
            (SELECT COUNT(*) FROM comments m WHERE m.entity='proposal' AND m.entity_id=p.id AND m.hidden=0) AS ncomments
         FROM proposals p JOIN comuni c ON c.id = p.comune_id
         WHERE $w ORDER BY $order LIMIT {$pg['limit']} OFFSET {$pg['offset']}", $params);
    view('proposals/index', ['title' => 'Proposte', 'items' => $items, 'pg' => $pg, 'total' => $total, 'comuni' => comuni_active()]);
});

$router->get('/proposte/nuova', function () {
    require_verified();
    view('proposals/new', ['title' => 'Nuova proposta', 'comuni' => comuni_active()]);
});

$router->post('/proposte/nuova', function () {
    verify_post();
    $u = require_verified();
    keep_old();
    $comune = (int)input('comune_id');
    $title = input('title');
    $summary = input('summary');
    $body = input('body');
    $errors = [];
    if (!Database::value('SELECT 1 FROM comuni WHERE id = ? AND active = 1', [$comune])) {
        $errors[] = 'Scegli il Comune a cui è rivolta la proposta.';
    }
    if (mb_strlen($title) < 8 || mb_strlen($title) > 140) {
        $errors[] = 'Il titolo deve avere tra 8 e 140 caratteri.';
    }
    if (mb_strlen($summary) < 20 || mb_strlen($summary) > 400) {
        $errors[] = 'Il riassunto deve avere tra 20 e 400 caratteri.';
    }
    if (mb_strlen($body) < 100) {
        $errors[] = 'Descrivi la proposta in modo più completo (almeno 100 caratteri): problema, soluzione, costi e benefici.';
    }
    if ($errors) {
        foreach ($errors as $er) {
            flash('error', $er);
        }
        redirect('proposte/nuova');
    }
    $status = config('rules.moderate_proposals', true) && !is_staff() ? 'moderazione' : 'raccolta';
    $id = Database::insert('proposals', [
        'user_id' => $u['id'], 'comune_id' => $comune, 'title' => $title, 'summary' => $summary, 'body' => $body,
        'status' => $status, 'threshold' => (int)config('rules.proposal_threshold', 50),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    // il proponente sostiene automaticamente la propria proposta
    Database::insert('supports', ['entity' => 'proposal', 'entity_id' => $id, 'user_id' => $u['id'], 'created_at' => now()]);
    clear_old();
    if ($status === 'moderazione') {
        notify_staff('Nuova proposta da verificare', "\"$title\"\n" . abs_url('admin/moderazione'));
        flash('success', 'Proposta ricevuta: sarà pubblicata dopo la verifica dei moderatori.');
    } else {
        flash('success', 'Proposta pubblicata.');
    }
    redirect('proposte/' . $id);
});

$router->get('/proposte/{id}', function (int $id) {
    $p = proposal_or_404($id);
    view('proposals/show', [
        'title' => $p['title'], 'p' => $p,
        'comments' => comments_for('proposal', $id),
        'supports' => support_count('proposal', $id),
        'supported' => has_supported('proposal', $id),
        'mine' => user() && (int)user()['id'] === (int)$p['user_id'],
    ]);
});

$router->post('/proposte/{id}/sostieni', function (int $id) {
    $p = proposal_or_404($id);
    if ($p['status'] !== 'raccolta') {
        flash('info', 'La raccolta dei sostegni per questa proposta è chiusa.');
        redirect('proposte/' . $id);
    }
    $before = support_count('proposal', $id);
    // notifica lo staff quando si raggiunge la soglia
    if ($before + 1 === (int)$p['threshold'] && !has_supported('proposal', $id)) {
        notify_staff('Proposta pronta per la consegna',
            "La proposta \"{$p['title']}\" ha raggiunto {$p['threshold']} sostegni ed è pronta per essere consegnata al Comune.\n"
            . abs_url('proposte/' . $id));
    }
    handle_support('proposal', $id, 'proposte/' . $id);
});

$router->post('/proposte/{id}/commenta', function (int $id) {
    proposal_or_404($id);
    handle_comment('proposal', $id, 'proposte/' . $id);
});

$router->post('/proposte/{id}/abuso', function (int $id) {
    proposal_or_404($id);
    handle_flag('proposal', $id, 'proposte/' . $id);
});

/** Consegna formale al Comune (staff). */
$router->post('/proposte/{id}/consegna', function (int $id) {
    verify_post();
    require_staff();
    $p = proposal_or_404($id);
    $to = $p['pec'] ?: $p['email_segnalazioni'];
    if (!$to) {
        flash('error', 'Il Comune non ha un indirizzo email o PEC. Aggiungilo in Amministrazione → Comuni.');
        redirect('proposte/' . $id);
    }
    $n = support_count('proposal', $id);
    $body = "Al Sindaco e alla Giunta del Comune di {$p['comune']}\n\n"
        . "Oggetto: Proposta dei cittadini – {$p['title']}\n\n"
        . "Vi trasmettiamo la seguente proposta, pubblicata sulla piattaforma civica " . config('site.name')
        . " e sostenuta da $n cittadini registrati con indirizzo email verificato.\n\n"
        . "Sintesi:\n{$p['summary']}\n\nTesto completo:\n{$p['body']}\n\n"
        . "Scheda pubblica con sostegni e discussione: " . abs_url('proposte/' . $id) . "\n\n"
        . "Vi chiediamo cortesemente una risposta, che sarà pubblicata integralmente nella scheda della proposta.\n\n"
        . "Cordiali saluti,\n" . config('site.operator') . "\n" . config('site.name') . "\n";
    if (!Mailer::send($to, 'Proposta dei cittadini: ' . $p['title'], $body, (string)config('site.operator_email'))) {
        flash('error', 'Invio non riuscito: controlla la configurazione email.');
        redirect('proposte/' . $id);
    }
    Database::update('proposals', ['status' => 'consegnata', 'delivered_at' => now(), 'updated_at' => now()], 'id = ?', [$id]);
    notify_user((int)$p['user_id'], 'Proposta consegnata al Comune',
        "la tua proposta \"{$p['title']}\" è stata consegnata al Comune di {$p['comune']} con $n sostegni.\n\n" . abs_url('proposte/' . $id));
    flash('success', 'Proposta consegnata al Comune.');
    redirect('proposte/' . $id);
});

/** Registrazione della risposta del Comune o archiviazione (staff). */
$router->post('/proposte/{id}/risposta', function (int $id) {
    verify_post();
    require_staff();
    $p = proposal_or_404($id);
    $status = input('status');
    if (!in_array($status, ['risposta', 'archiviata', 'raccolta'], true)) {
        redirect('proposte/' . $id);
    }
    $data = ['status' => $status, 'updated_at' => now()];
    if ($status === 'risposta') {
        $data['response'] = input('response');
        $data['response_at'] = now();
    }
    Database::update('proposals', $data, 'id = ?', [$id]);
    notify_user((int)$p['user_id'], 'Aggiornamento sulla tua proposta',
        "la proposta \"{$p['title']}\" ora è: " . proposal_statuses()[$status][0] . ".\n\n" . abs_url('proposte/' . $id));
    flash('success', 'Proposta aggiornata.');
    redirect('proposte/' . $id);
});

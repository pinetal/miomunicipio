<?php
declare(strict_types=1);

/** Proposte dei cittadini con raccolta di sostegni e consegna al Comune. */

function proposal_or_404(int $id): array
{
    $p = Database::one(
        'SELECT p.*, c.name AS comune, c.email_segnalazioni, c.pec, c.statuto_rif, c.petizione_giorni, u.name AS user_name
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
    $c = Database::one('SELECT * FROM comuni WHERE id = ? AND active = 1', [$comune]);
    if (!$c) {
        $errors[] = 'Scegli il Comune a cui è rivolta la proposta.';
    }
    $kind = input('kind') === 'petizione' && $c && $c['statuto_rif'] ? 'petizione' : 'proposta';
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
        'status' => $status, 'kind' => $kind,
        'threshold' => $kind === 'petizione' && (int)$c['petizione_firme'] > 0
            ? (int)$c['petizione_firme'] : (int)config('rules.proposal_threshold', 50),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    // il proponente sostiene (e, se petizione, firma) la propria proposta
    Database::insert('supports', ['entity' => 'proposal', 'entity_id' => $id, 'user_id' => $u['id'],
        'signed_name' => $kind === 'petizione' ? 1 : 0, 'resident' => !empty($_POST['resident']) ? 1 : 0,
        'created_at' => now()]);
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
        'args' => arguments_for($id),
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
    $already = has_supported('proposal', $id);
    // notifica lo staff quando si raggiunge la soglia
    if ($before + 1 === (int)$p['threshold'] && !$already) {
        notify_staff('Proposta pronta per la consegna',
            "La " . ($p['kind'] === 'petizione' ? 'petizione' : 'proposta') . " \"{$p['title']}\" ha raggiunto {$p['threshold']} "
            . ($p['kind'] === 'petizione' ? 'firme' : 'sostegni') . " ed è pronta per essere consegnata al Comune.\n"
            . abs_url('proposte/' . $id));
    }
    if ($p['kind'] === 'petizione' && !$already) {
        verify_post();
        $u = require_verified();
        if (empty($_POST['firma'])) {
            flash('error', "Per firmare la petizione devi acconsentire all'inserimento del tuo nome nell'elenco consegnato al Comune.");
            redirect('proposte/' . $id . '#firma');
        }
        Database::insert('supports', ['entity' => 'proposal', 'entity_id' => $id, 'user_id' => $u['id'],
            'signed_name' => 1, 'resident' => !empty($_POST['resident']) ? 1 : 0, 'created_at' => now()]);
        flash('success', 'Grazie, la tua firma è stata registrata.');
        redirect('proposte/' . $id);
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
    if ($p['kind'] === 'petizione') {
        $body = petition_document($p);
        if (!Mailer::send($to, 'Petizione ai sensi dello Statuto comunale: ' . $p['title'], $body, (string)config('site.operator_email'))) {
            flash('error', 'Invio non riuscito: controlla la configurazione email.');
            redirect('proposte/' . $id);
        }
        $days = (int)($p['petizione_giorni'] ?: 0);
        Database::update('proposals', ['status' => 'consegnata', 'delivered_at' => now(), 'updated_at' => now(),
            'deadline_at' => $days ? add_days(today(), $days) : null], 'id = ?', [$id]);
        notify_user((int)$p['user_id'], 'Petizione consegnata al Comune',
            "la petizione \"{$p['title']}\" è stata consegnata al Comune di {$p['comune']} con $n firme."
            . ($days ? "\nSecondo lo Statuto il Comune deve rispondere entro il " . fmt_date(add_days(today(), $days)) . '.' : '')
            . "\n\n" . abs_url('proposte/' . $id));
        flash('success', 'Petizione consegnata al Comune.');
        redirect('proposte/' . $id);
    }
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

/* ---------- Argomenti a favore e contro ---------- */

function arguments_for(int $proposalId): array
{
    $uid = user()['id'] ?? 0;
    $rows = Database::all(
        "SELECT a.*, u.name AS user_name,
            (SELECT COUNT(*) FROM argument_votes v WHERE v.argument_id = a.id) AS votes,
            (SELECT COUNT(*) FROM argument_votes v WHERE v.argument_id = a.id AND v.user_id = ?) AS voted
         FROM arguments a JOIN users u ON u.id = a.user_id
         WHERE a.proposal_id = ?" . (is_staff() ? '' : ' AND a.hidden = 0') . "
         ORDER BY votes DESC, a.created_at", [$uid, $proposalId]);
    $out = ['pro' => [], 'contro' => []];
    foreach ($rows as $r) {
        $out[$r['side']][] = $r;
    }
    return $out;
}

$router->post('/proposte/{id}/argomenti', function (int $id) {
    verify_post();
    $u = require_verified();
    $p = proposal_or_404($id);
    if (in_array($p['status'], ['moderazione', 'respinta'], true)) {
        forbidden();
    }
    $side = input('side') === 'contro' ? 'contro' : 'pro';
    $body = input('body');
    if (mb_strlen($body) < 10 || mb_strlen($body) > 600) {
        flash('error', "L'argomento deve avere tra 10 e 600 caratteri.");
        redirect('proposte/' . $id . '#argomenti');
    }
    $recent = (int)Database::value('SELECT COUNT(*) FROM arguments WHERE proposal_id = ? AND user_id = ?', [$id, $u['id']]);
    if ($recent >= 5) {
        flash('error', 'Hai già inserito 5 argomenti su questa proposta: puoi votare quelli degli altri.');
        redirect('proposte/' . $id . '#argomenti');
    }
    Database::insert('arguments', ['proposal_id' => $id, 'user_id' => $u['id'], 'side' => $side,
        'body' => $body, 'created_at' => now()]);
    flash('success', 'Argomento aggiunto.');
    redirect('proposte/' . $id . '#argomenti');
});

$router->post('/argomenti/{id}/utile', function (int $id) {
    verify_post();
    $u = require_verified();
    $a = Database::one('SELECT * FROM arguments WHERE id = ? AND hidden = 0', [$id]);
    if (!$a) {
        not_found();
    }
    if (Database::value('SELECT 1 FROM argument_votes WHERE argument_id = ? AND user_id = ?', [$id, $u['id']])) {
        Database::q('DELETE FROM argument_votes WHERE argument_id = ? AND user_id = ?', [$id, $u['id']]);
    } elseif ((int)$a['user_id'] !== (int)$u['id']) {
        Database::insert('argument_votes', ['argument_id' => $id, 'user_id' => $u['id'], 'created_at' => now()]);
    }
    redirect('proposte/' . $a['proposal_id'] . '#arg-' . $id);
});

$router->post('/argomenti/{id}/abuso', function (int $id) {
    $a = Database::one('SELECT * FROM arguments WHERE id = ?', [$id]);
    if (!$a) {
        not_found();
    }
    handle_flag('argument', $id, 'proposte/' . $a['proposal_id']);
});

$router->post('/admin/argomenti/{id}', function (int $id) {
    verify_post();
    require_staff();
    $a = Database::one('SELECT * FROM arguments WHERE id = ?', [$id]);
    if (!$a) {
        not_found();
    }
    Database::update('arguments', ['hidden' => $a['hidden'] ? 0 : 1], 'id = ?', [$id]);
    flash('success', $a['hidden'] ? 'Argomento ripristinato.' : 'Argomento nascosto.');
    redirect('proposte/' . $a['proposal_id'] . '#argomenti');
});


/* ---------- Petizioni formali ---------- */

/** Firmatari di una petizione che hanno acconsentito all'inserimento del nome. */
function petition_signers(int $id): array
{
    return Database::all("SELECT u.name, s.resident, s.created_at FROM supports s JOIN users u ON u.id = s.user_id
        WHERE s.entity = 'proposal' AND s.entity_id = ? AND s.signed_name = 1 AND u.blocked = 0
        ORDER BY s.created_at", [$id]);
}

/** Testo formale della petizione con l'elenco dei firmatari. */
function petition_document(array $p): string
{
    $signers = petition_signers((int)$p['id']);
    $list = '';
    foreach ($signers as $i => $s) {
        $list .= sprintf("%3d. %s – firmato il %s%s\n", $i + 1, $s['name'], fmt_date($s['created_at']),
            $s['resident'] ? " – dichiara di risiedere nel Comune" : '');
    }
    return "Al Sindaco del Comune di {$p['comune']}\n\n"
        . "OGGETTO: Petizione ai sensi dell'{$p['statuto_rif']} – {$p['title']}\n\n"
        . "I sottoscritti cittadini, in numero di " . count($signers) . ", ai sensi dell'{$p['statuto_rif']} "
        . "e dell'art. 8 del d.lgs. 18 agosto 2000, n. 267, presentano la seguente petizione.\n\n"
        . "SINTESI\n{$p['summary']}\n\nTESTO\n{$p['body']}\n\n"
        . "Le firme sono state raccolte sulla piattaforma civica " . config('site.name') . " (" . base_url() . "), "
        . "da persone registrate con indirizzo email verificato che hanno acconsentito all'inserimento del proprio nome "
        . "in questo elenco. La residenza è dichiarata dal firmatario.\n\n"
        . "Si chiede che la petizione sia esaminata nei modi e nei termini previsti dallo Statuto e che la risposta "
        . "sia comunicata all'indirizzo da cui è stata inviata: sarà pubblicata integralmente nella scheda pubblica "
        . abs_url('proposte/' . $p['id']) . ".\n\n"
        . "ELENCO DEI FIRMATARI\n" . $list . "\n"
        . "Trasmessa da " . config('site.operator') . " per conto dei firmatari, il " . fmt_date(today()) . ".\n";
}

$router->get('/proposte/{id}/documento', function (int $id) {
    $p = proposal_or_404($id);
    $u = require_login();
    if (!is_staff() && (int)$u['id'] !== (int)$p['user_id']) {
        forbidden();
    }
    if ($p['kind'] !== 'petizione') {
        not_found();
    }
    view('foia/print', ['title' => $p['title'], 'text' => petition_document($p)], '');
});

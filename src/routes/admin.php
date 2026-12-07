<?php
declare(strict_types=1);

/** Moderazione (moderatori e amministratori) e gestione (solo amministratori). */

$router->post('/commenti/{id}/abuso', function (int $id) {
    $c = Database::one('SELECT * FROM comments WHERE id = ?', [$id]);
    if (!$c) {
        not_found();
    }
    $back = ($c['entity'] === 'report' ? 'segnalazioni/' : 'proposte/') . $c['entity_id'];
    handle_flag('comment', $id, $back);
});

$router->get('/admin', function () {
    require_staff();
    redirect('admin/moderazione');
});

$router->get('/admin/moderazione', function () {
    require_staff();
    view('admin/moderation', [
        'title' => 'Moderazione',
        'reports' => Database::all("SELECT r.*, c.name AS comune, cat.name AS category, u.name AS user_name, u.email AS user_email
            FROM reports r JOIN comuni c ON c.id = r.comune_id JOIN categories cat ON cat.id = r.category_id
            JOIN users u ON u.id = r.user_id WHERE r.status = 'moderazione' ORDER BY r.created_at"),
        'proposals' => Database::all("SELECT p.*, c.name AS comune, u.name AS user_name, u.email AS user_email
            FROM proposals p JOIN comuni c ON c.id = p.comune_id JOIN users u ON u.id = p.user_id
            WHERE p.status = 'moderazione' ORDER BY p.created_at"),
        'flags' => Database::all("SELECT f.*, u.name AS user_name FROM flags f LEFT JOIN users u ON u.id = f.user_id
            WHERE f.handled = 0 ORDER BY f.created_at"),
        'ready' => Database::all("SELECT p.*, c.name AS comune,
            (SELECT COUNT(*) FROM supports s WHERE s.entity='proposal' AND s.entity_id=p.id) AS supports
            FROM proposals p JOIN comuni c ON c.id = p.comune_id WHERE p.status = 'raccolta'"),
        'toForward' => Database::all("SELECT r.*, c.name AS comune FROM reports r JOIN comuni c ON c.id = r.comune_id
            WHERE r.status = 'pubblicata' ORDER BY r.created_at"),
    ]);
});

$router->post('/admin/modera', function () {
    verify_post();
    require_staff();
    $entity = input('entity');
    $id = (int)input('id');
    $approve = input('action') === 'approve';
    $note = input('note');
    if ($entity === 'report') {
        $r = Database::one('SELECT * FROM reports WHERE id = ?', [$id]);
        if (!$r) {
            not_found();
        }
        $status = $approve ? 'pubblicata' : 'respinta';
        Database::update('reports', ['status' => $status, 'updated_at' => now()], 'id = ?', [$id]);
        Database::insert('report_updates', ['report_id' => $id, 'user_id' => user()['id'], 'status' => $status,
            'note' => $approve ? 'Segnalazione verificata e pubblicata.' : ('Non pubblicata' . ($note ? ": $note" : '.')), 'created_at' => now()]);
        notify_user((int)$r['user_id'], $approve ? 'Segnalazione pubblicata' : 'Segnalazione non pubblicata',
            $approve ? "la tua segnalazione \"{$r['title']}\" è stata pubblicata.\n\n" . abs_url('segnalazioni/' . $id)
                : "la tua segnalazione \"{$r['title']}\" non è stata pubblicata perché non rispetta le regole della piattaforma."
                . ($note ? "\n\nMotivo: $note" : '') . "\n\nPuoi inviarne una nuova correggendo il problema.");
    } elseif ($entity === 'proposal') {
        $p = Database::one('SELECT * FROM proposals WHERE id = ?', [$id]);
        if (!$p) {
            not_found();
        }
        $status = $approve ? 'raccolta' : 'respinta';
        Database::update('proposals', ['status' => $status, 'updated_at' => now()], 'id = ?', [$id]);
        notify_user((int)$p['user_id'], $approve ? 'Proposta pubblicata' : 'Proposta non pubblicata',
            $approve ? "la tua proposta \"{$p['title']}\" è pubblicata e raccoglie sostegni.\n\n" . abs_url('proposte/' . $id)
                : "la tua proposta \"{$p['title']}\" non è stata pubblicata." . ($note ? "\n\nMotivo: $note" : ''));
    }
    flash('success', $approve ? 'Contenuto pubblicato.' : 'Contenuto respinto.');
    redirect('admin/moderazione');
});

$router->post('/admin/abusi/{id}', function (int $id) {
    verify_post();
    require_staff();
    $f = Database::one('SELECT * FROM flags WHERE id = ?', [$id]);
    if (!$f) {
        not_found();
    }
    if (input('action') === 'hide') {
        match ($f['entity']) {
            'comment' => Database::update('comments', ['hidden' => 1], 'id = ?', [$f['entity_id']]),
            'argument' => Database::update('arguments', ['hidden' => 1], 'id = ?', [$f['entity_id']]),
            'report' => Database::update('reports', ['status' => 'respinta', 'updated_at' => now()], 'id = ?', [$f['entity_id']]),
            'proposal' => Database::update('proposals', ['status' => 'respinta', 'updated_at' => now()], 'id = ?', [$f['entity_id']]),
            default => null,
        };
    }
    Database::update('flags', ['handled' => 1], 'entity = ? AND entity_id = ?', [$f['entity'], $f['entity_id']]);
    flash('success', input('action') === 'hide' ? 'Contenuto nascosto.' : 'Segnalazione archiviata.');
    redirect('admin/moderazione');
});

$router->post('/admin/commenti/{id}', function (int $id) {
    verify_post();
    require_staff();
    $c = Database::one('SELECT * FROM comments WHERE id = ?', [$id]);
    if (!$c) {
        not_found();
    }
    Database::update('comments', ['hidden' => $c['hidden'] ? 0 : 1], 'id = ?', [$id]);
    flash('success', $c['hidden'] ? 'Commento ripristinato.' : 'Commento nascosto.');
    redirect(($c['entity'] === 'report' ? 'segnalazioni/' : 'proposte/') . $c['entity_id'] . '#commenti');
});

/* ---------- Comuni ---------- */

$router->get('/admin/comuni', function () {
    require_admin();
    $edit = (int)input('modifica') ? Database::one('SELECT * FROM comuni WHERE id = ?', [(int)input('modifica')]) : null;
    view('admin/comuni', ['title' => 'Comuni', 'comuni' => Database::all('SELECT * FROM comuni ORDER BY active DESC, name'), 'edit' => $edit]);
});

$router->post('/admin/comuni', function () {
    verify_post();
    require_admin();
    $data = [
        'name' => input('name'),
        'provincia' => strtoupper(input('provincia')) ?: null,
        'email_segnalazioni' => input('email_segnalazioni') ?: null,
        'pec' => input('pec') ?: null,
        'email_foia' => input('email_foia') ?: null,
        'url_trasparenza' => input('url_trasparenza') ?: null,
        'statuto_rif' => mb_substr(input('statuto_rif'), 0, 200) ?: null,
        'petizione_firme' => input('petizione_firme') !== '' ? max(0, (int)input('petizione_firme')) : null,
        'petizione_giorni' => input('petizione_giorni') !== '' ? max(0, (int)input('petizione_giorni')) : null,
        'active' => empty($_POST['active']) ? 0 : 1,
    ];
    foreach (['email_segnalazioni', 'pec', 'email_foia'] as $k) {
        if ($data[$k] && !filter_var($data[$k], FILTER_VALIDATE_EMAIL)) {
            flash('error', "L'indirizzo \"{$data[$k]}\" non è valido.");
            redirect('admin/comuni', (int)input('id') ? ['modifica' => (int)input('id')] : []);
        }
    }
    if ($data['url_trasparenza'] && !preg_match('#^https?://#', $data['url_trasparenza'])) {
        $data['url_trasparenza'] = 'https://' . $data['url_trasparenza'];
    }
    if (mb_strlen($data['name']) < 2) {
        flash('error', 'Inserisci il nome del Comune.');
        redirect('admin/comuni');
    }
    if ((int)input('id')) {
        Database::update('comuni', $data, 'id = ?', [(int)input('id')]);
        flash('success', 'Comune aggiornato.');
    } else {
        Database::insert('comuni', $data);
        flash('success', 'Comune aggiunto.');
    }
    redirect('admin/comuni');
});

/**
 * Importazione CSV (separatore ; oppure ,) con intestazione:
 * nome;provincia;email_segnalazioni;pec;email_foia;url_trasparenza
 */
$router->post('/admin/comuni/importa', function () {
    verify_post();
    require_admin();
    if (empty($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
        flash('error', 'Carica un file CSV.');
        redirect('admin/comuni');
    }
    $raw = (string)file_get_contents($_FILES['csv']['tmp_name']);
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    $lines = preg_split('/\r\n|\n|\r/', trim($raw));
    $sep = substr_count($lines[0] ?? '', ';') >= substr_count($lines[0] ?? '', ',') ? ';' : ',';
    $head = array_map(fn($h) => strtolower(trim($h)), str_getcsv(array_shift($lines) ?? '', $sep));
    $map = ['nome' => 'name', 'name' => 'name', 'comune' => 'name', 'provincia' => 'provincia',
        'email_segnalazioni' => 'email_segnalazioni', 'email' => 'email_segnalazioni', 'pec' => 'pec',
        'email_foia' => 'email_foia', 'url_trasparenza' => 'url_trasparenza', 'statuto_rif' => 'statuto_rif',
        'petizione_firme' => 'petizione_firme', 'petizione_giorni' => 'petizione_giorni'];
    $added = $updated = 0;
    foreach ($lines as $line) {
        if (trim($line) === '') {
            continue;
        }
        $vals = str_getcsv($line, $sep);
        $row = [];
        foreach ($head as $i => $h) {
            if (isset($map[$h])) {
                $v = trim($vals[$i] ?? '');
                $row[$map[$h]] = $v === '' ? null : $v;
            }
        }
        if (empty($row['name'])) {
            continue;
        }
        foreach (['email_segnalazioni', 'pec', 'email_foia'] as $k) {
            if (!empty($row[$k]) && !filter_var($row[$k], FILTER_VALIDATE_EMAIL)) {
                $row[$k] = null;
            }
        }
        foreach (['petizione_firme', 'petizione_giorni'] as $k) {
            if (isset($row[$k])) {
                $row[$k] = max(0, (int)$row[$k]);
            }
        }
        if (isset($row['provincia'])) {
            $row['provincia'] = strtoupper((string)$row['provincia']);
        }
        $ex = Database::value('SELECT id FROM comuni WHERE LOWER(name) = LOWER(?)', [$row['name']]);
        if ($ex) {
            Database::update('comuni', $row, 'id = ?', [$ex]);
            $updated++;
        } else {
            Database::insert('comuni', $row);
            $added++;
        }
    }
    flash('success', "Importazione completata: $added Comuni aggiunti, $updated aggiornati.");
    redirect('admin/comuni');
});

/* ---------- Categorie ---------- */

$router->get('/admin/categorie', function () {
    require_admin();
    view('admin/categories', ['title' => 'Categorie', 'categories' => Database::all('SELECT * FROM categories ORDER BY position, name')]);
});

$router->post('/admin/categorie', function () {
    verify_post();
    require_admin();
    $data = ['name' => input('name'), 'icon' => mb_substr(input('icon'), 0, 8) ?: null,
        'position' => (int)input('position'), 'active' => empty($_POST['active']) ? 0 : 1];
    if (mb_strlen($data['name']) < 2) {
        flash('error', 'Inserisci il nome della categoria.');
    } elseif ((int)input('id')) {
        Database::update('categories', $data, 'id = ?', [(int)input('id')]);
        flash('success', 'Categoria aggiornata.');
    } else {
        Database::insert('categories', $data);
        flash('success', 'Categoria aggiunta.');
    }
    redirect('admin/categorie');
});

/* ---------- Utenti ---------- */

$router->get('/admin/utenti', function () {
    require_admin();
    $q = input('q');
    $params = [];
    $where = '1 = 1';
    if ($q !== '') {
        $where = '(email LIKE ? OR name LIKE ?)';
        $params = ["%$q%", "%$q%"];
    }
    $total = (int)Database::value("SELECT COUNT(*) FROM users WHERE $where", $params);
    $pg = paginate($total, 50);
    view('admin/users', ['title' => 'Utenti', 'pg' => $pg, 'q' => $q,
        'users' => Database::all("SELECT * FROM users WHERE $where ORDER BY created_at DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}", $params)]);
});

$router->post('/admin/utenti/{id}', function (int $id) {
    verify_post();
    $me = require_admin();
    if ($id === (int)$me['id']) {
        flash('error', 'Non puoi modificare il tuo stesso ruolo o sospenderti.');
        redirect('admin/utenti');
    }
    $role = in_array(input('role'), ['citizen', 'moderator', 'admin'], true) ? input('role') : 'citizen';
    Database::update('users', ['role' => $role, 'blocked' => empty($_POST['blocked']) ? 0 : 1], 'id = ?', [$id]);
    flash('success', 'Utente aggiornato.');
    redirect('admin/utenti');
});

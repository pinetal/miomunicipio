<?php
declare(strict_types=1);

/** Registrazione, accesso, conferma email, recupero password, profilo, primo avvio. */

function send_verification(array $u): void
{
    $token = bin2hex(random_bytes(24));
    Database::update('users', ['verify_token' => $token], 'id = ?', [$u['id']]);
    notify_user((int)$u['id'], 'Conferma il tuo indirizzo email',
        "per completare l'iscrizione apri questo link:\n\n" . abs_url('conferma?t=' . $token)
        . "\n\nSe non ti sei registrato tu, ignora questo messaggio.");
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
}

$router->get('/configurazione', function () {
    if ((int)Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin'") > 0) {
        redirect('');
    }
    view('auth/setup', ['title' => 'Configurazione iniziale']);
});

$router->post('/configurazione', function () {
    verify_post();
    if ((int)Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin'") > 0) {
        redirect('');
    }
    $key = (string)config('site.setup_key', '');
    if ($key !== '' && !hash_equals($key, input('setup_key'))) {
        keep_old();
        flash('error', 'Chiave di installazione non corretta. La trovi in config/config.php, alla voce setup_key.');
        redirect('configurazione');
    }
    $name = input('name');
    $email = mb_strtolower(input('email'));
    $pw = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 10) {
        keep_old();
        flash('error', 'Inserisci nome, un indirizzo email valido e una password di almeno 10 caratteri.');
        redirect('configurazione');
    }
    $id = Database::insert('users', [
        'email' => $email, 'name' => $name, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT),
        'role' => 'admin', 'verified_at' => now(), 'created_at' => now(),
    ]);
    if ($c = input('comune')) {
        Database::insert('comuni', ['name' => $c, 'provincia' => strtoupper(input('provincia')) ?: null]);
    }
    clear_old();
    login_user(['id' => $id]);
    flash('success', 'Piattaforma pronta. Ora aggiungi i Comuni con i loro indirizzi email e PEC.');
    redirect('admin/comuni');
});

$router->get('/registrati', function () {
    if (user()) {
        redirect('');
    }
    view('auth/register', ['title' => 'Registrati']);
});

$router->post('/registrati', function () {
    verify_post();
    $name = input('name');
    $email = mb_strtolower(input('email'));
    $pw = $_POST['password'] ?? '';
    $errors = [];
    if (mb_strlen($name) < 3) {
        $errors[] = 'Inserisci nome e cognome.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'indirizzo email non è valido.";
    }
    if (strlen($pw) < 8) {
        $errors[] = 'La password deve avere almeno 8 caratteri.';
    }
    if (empty($_POST['privacy'])) {
        $errors[] = "Per registrarti devi accettare l'informativa sulla privacy e le regole.";
    }
    if (!$errors && Database::value('SELECT 1 FROM users WHERE email = ?', [$email])) {
        $errors[] = 'Esiste già un account con questa email. Prova ad accedere o a recuperare la password.';
    }
    if ($errors) {
        keep_old();
        foreach ($errors as $er) {
            flash('error', $er);
        }
        redirect('registrati');
    }
    $id = Database::insert('users', [
        'email' => $email, 'name' => $name, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT),
        'role' => 'citizen', 'created_at' => now(),
    ]);
    clear_old();
    send_verification(['id' => $id]);
    login_user(['id' => $id]);
    flash('success', 'Account creato. Ti abbiamo inviato un\'email: apri il link per confermare il tuo indirizzo.');
    redirect('profilo');
});

$router->get('/conferma', function () {
    $t = input('t');
    $u = $t !== '' ? Database::one('SELECT * FROM users WHERE verify_token = ?', [$t]) : null;
    if (!$u) {
        flash('error', 'Link di conferma non valido o già usato.');
        redirect('');
    }
    Database::update('users', ['verified_at' => now(), 'verify_token' => null], 'id = ?', [$u['id']]);
    login_user($u);
    flash('success', 'Email confermata: ora puoi partecipare.');
    redirect('');
});

$router->get('/accedi', function () {
    if (user()) {
        redirect('');
    }
    view('auth/login', ['title' => 'Accedi']);
});

$router->post('/accedi', function () {
    verify_post();
    $email = mb_strtolower(input('email'));
    $u = Database::one('SELECT * FROM users WHERE email = ?', [$email]);
    // rallenta i tentativi ripetuti
    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
    if ($_SESSION['login_attempts'] > 5) {
        sleep(min(5, $_SESSION['login_attempts'] - 5));
    }
    if (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        keep_old();
        flash('error', 'Email o password non corretti.');
        redirect('accedi');
    }
    if ($u['blocked']) {
        flash('error', 'Questo account è stato sospeso. Scrivi al gestore della piattaforma per chiarimenti.');
        redirect('accedi');
    }
    unset($_SESSION['login_attempts']);
    clear_old();
    login_user($u);
    $to = $_SESSION['after_login'] ?? null;
    unset($_SESSION['after_login']);
    if ($to && strpos($to, '/') === 0 && strpos($to, '//') !== 0) {
        header('Location: ' . $to);
        exit;
    }
    redirect('');
});

$router->post('/esci', function () {
    verify_post();
    $_SESSION = [];
    session_destroy();
    redirect('');
});

$router->get('/password-dimenticata', function () {
    view('auth/forgot', ['title' => 'Recupera la password']);
});

$router->post('/password-dimenticata', function () {
    verify_post();
    $u = Database::one('SELECT * FROM users WHERE email = ?', [mb_strtolower(input('email'))]);
    if ($u) {
        $t = bin2hex(random_bytes(24));
        Database::update('users', ['reset_token' => hash('sha256', $t), 'reset_expires' => date('Y-m-d H:i:s', time() + 3600)], 'id = ?', [$u['id']]);
        notify_user((int)$u['id'], 'Reimposta la password',
            "per scegliere una nuova password apri questo link (valido per un'ora):\n\n" . abs_url('reimposta?t=' . $t)
            . "\n\nSe non l'hai chiesto tu, ignora questo messaggio.");
    }
    flash('info', "Se l'indirizzo è registrato, riceverai un'email con le istruzioni.");
    redirect('accedi');
});

$router->get('/reimposta', function () {
    $t = input('t');
    $u = Database::one('SELECT id FROM users WHERE reset_token = ? AND reset_expires > ?', [hash('sha256', $t), now()]);
    if (!$u) {
        flash('error', 'Link scaduto o non valido. Richiedine uno nuovo.');
        redirect('password-dimenticata');
    }
    view('auth/reset', ['title' => 'Nuova password', 'token' => $t]);
});

$router->post('/reimposta', function () {
    verify_post();
    $t = input('t');
    $u = Database::one('SELECT * FROM users WHERE reset_token = ? AND reset_expires > ?', [hash('sha256', $t), now()]);
    $pw = $_POST['password'] ?? '';
    if (!$u) {
        flash('error', 'Link scaduto o non valido.');
        redirect('password-dimenticata');
    }
    if (strlen($pw) < 8) {
        flash('error', 'La password deve avere almeno 8 caratteri.');
        redirect('reimposta', ['t' => $t]);
    }
    Database::update('users', [
        'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'reset_token' => null, 'reset_expires' => null,
        // chi riceve il link ha dimostrato di possedere l'email
        'verified_at' => $u['verified_at'] ?: now(),
    ], 'id = ?', [$u['id']]);
    login_user($u);
    flash('success', 'Password aggiornata.');
    redirect('');
});

$router->get('/profilo', function () {
    $u = require_login();
    view('auth/profile', [
        'title' => 'Il mio profilo',
        'u' => $u,
        'reports' => Database::all('SELECT r.*, c.name AS comune FROM reports r JOIN comuni c ON c.id = r.comune_id WHERE r.user_id = ? ORDER BY r.created_at DESC', [$u['id']]),
        'proposals' => Database::all('SELECT p.*, c.name AS comune FROM proposals p JOIN comuni c ON c.id = p.comune_id WHERE p.user_id = ? ORDER BY p.created_at DESC', [$u['id']]),
        'foias' => Database::all('SELECT * FROM foia WHERE user_id = ? ORDER BY created_at DESC', [$u['id']]),
    ]);
});

$router->post('/profilo', function () {
    verify_post();
    $u = require_login();
    $action = input('action');
    if ($action === 'resend') {
        send_verification($u);
        flash('success', 'Ti abbiamo inviato di nuovo il link di conferma.');
    } elseif ($action === 'name') {
        $name = input('name');
        if (mb_strlen($name) >= 3) {
            Database::update('users', ['name' => $name], 'id = ?', [$u['id']]);
            flash('success', 'Nome aggiornato.');
        }
    } elseif ($action === 'password') {
        if (!password_verify($_POST['current'] ?? '', $u['password_hash'])) {
            flash('error', 'La password attuale non è corretta.');
        } elseif (strlen($_POST['password'] ?? '') < 8) {
            flash('error', 'La nuova password deve avere almeno 8 caratteri.');
        } else {
            Database::update('users', ['password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
            flash('success', 'Password aggiornata.');
        }
    } elseif ($action === 'delete') {
        if (!password_verify($_POST['current'] ?? '', $u['password_hash'])) {
            flash('error', 'Password non corretta: account non eliminato.');
        } elseif ($u['role'] === 'admin' && (int)Database::value("SELECT COUNT(*) FROM users WHERE role='admin'") < 2) {
            flash('error', "Sei l'unico amministratore: nomina un altro amministratore prima di eliminare l'account.");
        } else {
            // Diritto all'oblio: i contenuti restano pubblici in forma anonima
            Database::update('users', [
                'email' => 'eliminato-' . $u['id'] . '@invalid', 'name' => 'Utente eliminato',
                'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                'blocked' => 1, 'verify_token' => null, 'reset_token' => null,
            ], 'id = ?', [$u['id']]);
            Database::q('UPDATE foia SET contact = NULL WHERE user_id = ?', [$u['id']]);
            $_SESSION = [];
            session_destroy();
            session_start();
            flash('success', 'Il tuo account è stato eliminato. I contenuti pubblicati restano visibili in forma anonima.');
            redirect('');
        }
    }
    redirect('profilo');
});

<?php
declare(strict_types=1);

/* ---------- Configurazione ---------- */

function config(string $key, $default = null)
{
    $v = $GLOBALS['MM_CONFIG'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) {
            return $default;
        }
        $v = $v[$part];
    }
    return $v;
}

function set_setting(string $key, ?string $value): void
{
    if (Database::value('SELECT 1 FROM settings WHERE k = ?', [$key])) {
        Database::q('UPDATE settings SET v = ? WHERE k = ?', [$value, $key]);
    } else {
        Database::q('INSERT INTO settings (k, v) VALUES (?, ?)', [$key, $value]);
    }
}

function setting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (Database::all('SELECT k, v FROM settings') as $r) {
            $cache[$r['k']] = $r['v'];
        }
    }
    return $cache[$key] ?? $default;
}

/* ---------- Output ---------- */

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Testo semplice con a capo → HTML sicuro. */
function nl2p(?string $s): string
{
    $s = trim((string)$s);
    if ($s === '') {
        return '';
    }
    $paras = preg_split("/\n\s*\n/", $s);
    return implode('', array_map(fn($p) => '<p>' . nl2br(e(trim($p))) . '</p>', $paras));
}

function base_url(): string
{
    $cfg = rtrim((string)config('site.base_url', ''), '/');
    if ($cfg !== '') {
        return $cfg;
    }
    if (PHP_SAPI === 'cli') {
        // da riga di comando usa l'indirizzo registrato durante l'ultima visita web
        return rtrim((string)setting('base_url_seen', 'http://localhost'), '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host . base_path();
}

/** Percorso in cui è installata la piattaforma (es. "" oppure "/miomunicipio"). */
function base_path(): string
{
    static $bp = null;
    if ($bp === null) {
        $cfg = (string)config('site.base_url', '');
        if ($cfg !== '') {
            $bp = rtrim((string)parse_url($cfg, PHP_URL_PATH), '/');
        } elseif (PHP_SAPI === 'cli') {
            $bp = rtrim((string)parse_url((string)setting('base_url_seen', ''), PHP_URL_PATH), '/');
        } else {
            $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
            $bp = rtrim(dirname($script), '/');
            if (substr($bp, -7) === '/public') {
                $bp = substr($bp, 0, -7);
            }
        }
    }
    return $bp;
}

function url(string $path = '', array $query = []): string
{
    $u = base_path() . '/' . ltrim($path, '/');
    if ($query) {
        $u .= '?' . http_build_query($query);
    }
    return $u;
}

function abs_url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = MM_ROOT . '/public/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : 0;
    return url('assets/' . $path) . '?v=' . $v;
}

function upload_url(?string $file): string
{
    return $file ? url('uploads/' . $file) : '';
}

function redirect(string $path, array $query = []): void
{
    header('Location: ' . url($path, $query));
    exit;
}

function view(string $template, array $data = [], string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require MM_ROOT . '/templates/' . $template . '.php';
    $content = ob_get_clean();
    if ($layout === '') {
        echo $content;
        return;
    }
    require MM_ROOT . '/templates/' . $layout . '.php';
}

function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require MM_ROOT . '/templates/partials/' . $name . '.php';
}

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function not_found(): void
{
    http_response_code(404);
    view('error', ['title' => 'Pagina non trovata', 'message' => 'La pagina che cerchi non esiste o è stata rimossa.']);
    exit;
}

function forbidden(): void
{
    http_response_code(403);
    view('error', ['title' => 'Accesso negato', 'message' => 'Non hai i permessi per vedere questa pagina.']);
    exit;
}

/* ---------- Messaggi flash ---------- */

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Form ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'
        // campo trappola per i bot: deve restare vuoto
        . '<div class="hp" aria-hidden="true"><label>Lascia vuoto<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
}

function verify_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Metodo non consentito');
    }
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        view('error', ['title' => 'Sessione scaduta', 'message' => 'Il modulo è scaduto. Torna indietro, ricarica la pagina e riprova.']);
        exit;
    }
    if (!empty($_POST['website'])) {
        http_response_code(400);
        exit('Richiesta non valida');
    }
}

function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function old(string $key, string $default = ''): string
{
    return $_SESSION['old'][$key] ?? $default;
}

function keep_old(): void
{
    $_SESSION['old'] = array_map(fn($v) => is_string($v) ? $v : '', $_POST);
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

/* ---------- Utenti ---------- */

function user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = Database::one('SELECT * FROM users WHERE id = ? AND blocked = 0', [$_SESSION['uid']]);
        }
    }
    return $u;
}

function is_role(string ...$roles): bool
{
    $u = user();
    return $u !== null && in_array($u['role'], $roles, true);
}

function is_staff(): bool
{
    return is_role('moderator', 'admin');
}

function require_login(): array
{
    $u = user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? url('');
        flash('info', 'Accedi o registrati per continuare.');
        redirect('accedi');
    }
    return $u;
}

function require_verified(): array
{
    $u = require_login();
    if (!$u['verified_at']) {
        flash('warning', 'Conferma il tuo indirizzo email per partecipare: ti abbiamo inviato un link. Puoi richiederlo di nuovo dal tuo profilo.');
        redirect('profilo');
    }
    return $u;
}

function require_staff(): array
{
    $u = require_login();
    if (!is_staff()) {
        forbidden();
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if (!is_role('admin')) {
        forbidden();
    }
    return $u;
}

/** Nome pubblico abbreviato per tutela della privacy: "Mario R." */
function public_name(?string $name): string
{
    if (trim((string)$name) === 'Utente eliminato') {
        return 'Utente eliminato';
    }
    $parts = preg_split('/\s+/', trim((string)$name));
    if (!$parts || $parts[0] === '') {
        return 'Utente';
    }
    $out = $parts[0];
    if (count($parts) > 1) {
        $out .= ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1)) . '.';
    }
    return $out;
}

/* ---------- Date ---------- */

function now(): string
{
    return date('Y-m-d H:i:s');
}

function today(): string
{
    return date('Y-m-d');
}

function fmt_date(?string $d, bool $time = false): string
{
    if (!$d) {
        return '—';
    }
    $ts = strtotime($d);
    $mesi = ['gen', 'feb', 'mar', 'apr', 'mag', 'giu', 'lug', 'ago', 'set', 'ott', 'nov', 'dic'];
    $s = date('j', $ts) . ' ' . $mesi[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
    if ($time) {
        $s .= ', ' . date('H:i', $ts);
    }
    return $s;
}

function days_since(?string $d): int
{
    if (!$d) {
        return 0;
    }
    return (int)floor((time() - strtotime($d)) / 86400);
}

function add_days(string $date, int $days): string
{
    return date('Y-m-d', strtotime($date . " +$days days"));
}

/* ---------- Stati ---------- */

function report_statuses(): array
{
    return [
        'moderazione' => ['In verifica', 'grey'],
        'pubblicata'  => ['Pubblicata', 'blue'],
        'inoltrata'   => ['Inoltrata al Comune', 'amber'],
        'in_carico'   => ['Presa in carico', 'purple'],
        'risolta'     => ['Risolta', 'green'],
        'respinta'    => ['Non pubblicata', 'red'],
    ];
}

function proposal_statuses(): array
{
    return [
        'moderazione' => ['In verifica', 'grey'],
        'raccolta'    => ['Raccolta sostegni', 'blue'],
        'consegnata'  => ['Consegnata al Comune', 'amber'],
        'risposta'    => ['Risposta ricevuta', 'green'],
        'archiviata'  => ['Archiviata', 'grey'],
        'respinta'    => ['Non pubblicata', 'red'],
    ];
}

function foia_statuses(): array
{
    return [
        'bozza'        => ['Bozza', 'grey'],
        'inviata'      => ['In attesa di risposta', 'amber'],
        'accolta'      => ['Accolta', 'green'],
        'parziale'     => ['Accolta in parte', 'purple'],
        'respinta'     => ['Respinta', 'red'],
        'riesame'      => ['Riesame richiesto', 'amber'],
        'riesame_ok'   => ['Accolta dopo riesame', 'green'],
        'riesame_no'   => ['Respinta dopo riesame', 'red'],
        'ritirata'     => ['Ritirata', 'grey'],
    ];
}

function badge(array $map, string $status): string
{
    [$label, $color] = $map[$status] ?? [$status, 'grey'];
    return '<span class="badge badge-' . e($color) . '">' . e($label) . '</span>';
}

/* ---------- Varie ---------- */

function comuni_active(): array
{
    return Database::all('SELECT * FROM comuni WHERE active = 1 ORDER BY name');
}

function categories_active(): array
{
    return Database::all('SELECT * FROM categories WHERE active = 1 ORDER BY position, name');
}

function support_count(string $entity, int $id): int
{
    return (int)Database::value('SELECT COUNT(*) FROM supports WHERE entity = ? AND entity_id = ?', [$entity, $id]);
}

function has_supported(string $entity, int $id): bool
{
    $u = user();
    return $u && (bool)Database::value('SELECT 1 FROM supports WHERE entity = ? AND entity_id = ? AND user_id = ?', [$entity, $id, $u['id']]);
}

function excerpt(string $s, int $len = 160): string
{
    $s = trim(preg_replace('/\s+/', ' ', $s));
    return mb_strlen($s) > $len ? mb_substr($s, 0, $len - 1) . '…' : $s;
}

function paginate(int $total, int $perPage = 20): array
{
    $page = max(1, (int)($_GET['pagina'] ?? 1));
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'limit' => $perPage];
}

function log_event(string $msg): void
{
    @file_put_contents(MM_ROOT . '/data/app.log', '[' . now() . "] $msg\n", FILE_APPEND);
}

/**
 * Salva una foto caricata: verifica il tipo, la ridimensiona e la ricodifica
 * (eliminando così i metadati EXIF, compresa la posizione GPS dello scatto).
 * Restituisce il nome del file oppure null se non è stato caricato nulla.
 */
/** Crea una cartella dei caricamenti impedendo l'elenco dei file. */
function upload_dir(string $sub): string
{
    $base = MM_ROOT . '/public/uploads';
    $dir = $base . '/' . $sub;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $d = $dir;
    while (strlen($d) > strlen($base)) {
        if (!is_file($d . '/index.html')) {
            @file_put_contents($d . '/index.html', '');
        }
        $d = dirname($d);
    }
    return $dir;
}

function save_photo(string $field): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Caricamento della foto non riuscito.');
    }
    if ($f['size'] > (int)config('upload_max_mb', 8) * 1024 * 1024) {
        throw new RuntimeException('La foto è troppo grande (massimo ' . (int)config('upload_max_mb', 8) . ' MB).');
    }
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpeg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('Formato non supportato: carica una foto JPG, PNG o WebP.');
    }
    $fn = 'imagecreatefrom' . $types[$info[2]];
    $src = @$fn($f['tmp_name']);
    if (!$src) {
        throw new RuntimeException('Impossibile leggere la foto.');
    }
    // Corregge l'orientamento delle foto da smartphone
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($f['tmp_name']);
        $rot = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 0] ?? 0;
        if ($rot) {
            $src = imagerotate($src, $rot, 0);
        }
    }
    $w = imagesx($src);
    $h = imagesy($src);
    $max = 1600;
    $scale = min(1, $max / max($w, $h));
    $nw = (int)round($w * $scale);
    $nh = (int)round($h * $scale);
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $sub = date('Y/m');
    upload_dir($sub);
    $name = $sub . '/' . bin2hex(random_bytes(12)) . '.jpg';
    imagejpeg($dst, MM_ROOT . '/public/uploads/' . $name, 82);
    imagedestroy($src);
    imagedestroy($dst);
    return $name;
}

/** Salva un documento (PDF o immagine) allegato a una risposta FOIA. */
function save_document(string $field): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Caricamento del documento non riuscito.');
    }
    if ($f['size'] > 20 * 1024 * 1024) {
        throw new RuntimeException('Il documento è troppo grande (massimo 20 MB).');
    }
    $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 5);
    if ($head === '%PDF-') {
        $sub = 'documenti/' . date('Y/m');
        upload_dir($sub);
        $name = $sub . '/' . bin2hex(random_bytes(12)) . '.pdf';
        move_uploaded_file($f['tmp_name'], MM_ROOT . '/public/uploads/' . $name);
        return $name;
    }
    return save_photo($field);
}

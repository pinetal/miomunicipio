<?php
declare(strict_types=1);

/** Home, pagine informative e cruscotto della trasparenza. */

function transparency_stats(): array
{
    $overdue = (int)config('rules.report_overdue_days', 30);
    $limit = date('Y-m-d H:i:s', time() - $overdue * 86400);
    $foiaLimit = date('Y-m-d', time() - 30 * 86400);
    $days = Database::daysBetween('forwarded_at', 'answered_at');
    $rows = [];
    foreach (Database::all('SELECT * FROM comuni WHERE active = 1 ORDER BY name') as $c) {
        $id = (int)$c['id'];
        $r = Database::one("SELECT
                SUM(CASE WHEN status NOT IN ('moderazione','respinta') THEN 1 ELSE 0 END) AS total,
                SUM(CASE WHEN forwarded_at IS NOT NULL THEN 1 ELSE 0 END) AS forwarded,
                SUM(CASE WHEN forwarded_at IS NOT NULL AND answered_at IS NOT NULL THEN 1 ELSE 0 END) AS answered,
                SUM(CASE WHEN status = 'risolta' THEN 1 ELSE 0 END) AS resolved,
                SUM(CASE WHEN status = 'inoltrata' AND answered_at IS NULL AND forwarded_at < ? THEN 1 ELSE 0 END) AS overdue,
                AVG(CASE WHEN forwarded_at IS NOT NULL AND answered_at IS NOT NULL THEN $days END) AS avg_days
            FROM reports WHERE comune_id = ?", [$limit, $id]);
        $f = Database::one("SELECT
                SUM(CASE WHEN status <> 'bozza' THEN 1 ELSE 0 END) AS total,
                SUM(CASE WHEN status IN ('accolta','riesame_ok') THEN 1 ELSE 0 END) AS ok,
                SUM(CASE WHEN status = 'parziale' THEN 1 ELSE 0 END) AS partial,
                SUM(CASE WHEN status IN ('respinta','riesame_no') THEN 1 ELSE 0 END) AS denied,
                SUM(CASE WHEN status = 'inviata' AND sent_at < ? THEN 1 ELSE 0 END) AS overdue
            FROM foia WHERE comune_id = ?", [$foiaLimit, $id]);
        $p = Database::one("SELECT
                SUM(CASE WHEN status IN ('consegnata','risposta') THEN 1 ELSE 0 END) AS delivered,
                SUM(CASE WHEN status = 'risposta' THEN 1 ELSE 0 END) AS answered,
                SUM(CASE WHEN status = 'consegnata' AND deadline_at IS NOT NULL AND deadline_at < ? THEN 1 ELSE 0 END) AS overdue
            FROM proposals WHERE comune_id = ?", [today(), $id]);
        $rows[] = ['comune' => $c] + [
            'r' => ['avg_days' => $r['avg_days'] === null ? null : (float)$r['avg_days']]
                + array_map(fn($v) => (int)$v, array_diff_key($r, ['avg_days' => 1])),
            'f' => array_map(fn($v) => (int)$v, $f),
            'p' => array_map(fn($v) => (int)$v, $p),
        ];
    }
    return $rows;
}

$router->get('/', function () {
    $pub = "r.status NOT IN ('moderazione','respinta')";
    view('home', [
        'title' => '',
        'stats' => [
            'reports' => (int)Database::value("SELECT COUNT(*) FROM reports r WHERE $pub"),
            'resolved' => (int)Database::value("SELECT COUNT(*) FROM reports WHERE status = 'risolta'"),
            'proposals' => (int)Database::value("SELECT COUNT(*) FROM proposals WHERE status NOT IN ('moderazione','respinta')"),
            'foia' => (int)Database::value("SELECT COUNT(*) FROM foia WHERE status <> 'bozza' AND is_public = 1"),
        ],
        'reports' => Database::all("SELECT r.*, c.name AS comune, cat.icon, cat.name AS category FROM reports r
            JOIN comuni c ON c.id = r.comune_id JOIN categories cat ON cat.id = r.category_id
            WHERE $pub ORDER BY r.created_at DESC LIMIT 6"),
        'proposals' => Database::all("SELECT p.*, c.name AS comune,
            (SELECT COUNT(*) FROM supports s WHERE s.entity='proposal' AND s.entity_id=p.id) AS supports
            FROM proposals p JOIN comuni c ON c.id = p.comune_id WHERE p.status = 'raccolta'
            ORDER BY supports DESC, p.created_at DESC LIMIT 3"),
    ]);
});

$router->get('/come-funziona', function () {
    view('pages/how', ['title' => 'Come funziona']);
});

$router->get('/regole', function () {
    view('pages/rules', ['title' => 'Regole di partecipazione']);
});

$router->get('/privacy', function () {
    view('pages/privacy', ['title' => 'Informativa sulla privacy']);
});

$router->get('/trasparenza', function () {
    view('pages/transparency', ['title' => 'Trasparenza dei Comuni', 'rows' => transparency_stats()]);
});

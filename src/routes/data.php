<?php
declare(strict_types=1);

/** Dati aperti: segnalazioni (GeoJSON, CSV), proposte e registro FOIA (CSV). Licenza CC BY 4.0. */

function csv_download(string $name, array $header, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Access-Control-Allow-Origin: *');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header, ';');
    foreach ($rows as $r) {
        fputcsv($out, array_values($r), ';');
    }
    fclose($out);
    exit;
}

function open_reports(): array
{
    return Database::all("SELECT r.id, c.name AS comune, cat.name AS categoria, r.title AS titolo,
            r.status AS stato, r.lat, r.lng, r.address AS indirizzo, r.created_at AS creata,
            r.forwarded_at AS inoltrata, r.answered_at AS risposta, r.resolved_at AS risolta
        FROM reports r JOIN comuni c ON c.id = r.comune_id JOIN categories cat ON cat.id = r.category_id
        WHERE r.status NOT IN ('moderazione','respinta') ORDER BY r.id");
}

$router->get('/dati', function () {
    view('pages/data', ['title' => 'Dati aperti']);
});

$router->get('/dati/segnalazioni.geojson', function () {
    $features = [];
    foreach (open_reports() as $r) {
        if ($r['lat'] === null) {
            continue;
        }
        $props = $r;
        unset($props['lat'], $props['lng']);
        $props['url'] = abs_url('segnalazioni/' . $r['id']);
        $features[] = ['type' => 'Feature', 'geometry' => ['type' => 'Point',
            'coordinates' => [(float)$r['lng'], (float)$r['lat']]], 'properties' => $props];
    }
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/geo+json; charset=utf-8');
    echo json_encode(['type' => 'FeatureCollection', 'license' => 'CC-BY-4.0', 'features' => $features],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
});

$router->get('/dati/segnalazioni.csv', function () {
    $rows = open_reports();
    csv_download('segnalazioni.csv', $rows ? array_keys($rows[0]) : ['id'], $rows);
});

$router->get('/dati/proposte.csv', function () {
    $rows = Database::all("SELECT p.id, c.name AS comune, p.title AS titolo, p.summary AS sintesi, p.status AS stato,
            (SELECT COUNT(*) FROM supports s WHERE s.entity='proposal' AND s.entity_id=p.id) AS sostegni,
            p.created_at AS creata, p.delivered_at AS consegnata, p.response_at AS risposta
        FROM proposals p JOIN comuni c ON c.id = p.comune_id
        WHERE p.status NOT IN ('moderazione','respinta') ORDER BY p.id");
    csv_download('proposte.csv', $rows ? array_keys($rows[0]) : ['id'], $rows);
});

$router->get('/dati/foia.csv', function () {
    $rows = Database::all("SELECT f.id, f.ente, f.subject AS oggetto, f.status AS esito, f.sent_at AS inviata,
            f.response_at AS risposta FROM foia f WHERE f.is_public = 1 AND f.status <> 'bozza' ORDER BY f.id");
    csv_download('registro-foia.csv', $rows ? array_keys($rows[0]) : ['id'], $rows);
});

/** Punti per la mappa (usato dalla pagina Segnalazioni e dalla home). */
$router->get('/api/mappa', function () {
    $where = "r.status NOT IN ('moderazione','respinta') AND r.lat IS NOT NULL";
    $params = [];
    if ((int)input('comune') > 0) {
        $where .= ' AND r.comune_id = ?';
        $params[] = (int)input('comune');
    }
    if ((int)input('categoria') > 0) {
        $where .= ' AND r.category_id = ?';
        $params[] = (int)input('categoria');
    }
    $rows = Database::all("SELECT r.id, r.title, r.status, r.lat, r.lng, cat.icon FROM reports r
        JOIN categories cat ON cat.id = r.category_id WHERE $where ORDER BY r.id DESC LIMIT 2000", $params);
    $st = report_statuses();
    json_response(array_map(fn($r) => [
        'id' => (int)$r['id'], 'title' => $r['title'], 'lat' => (float)$r['lat'], 'lng' => (float)$r['lng'],
        'icon' => $r['icon'], 'status' => $r['status'], 'status_label' => $st[$r['status']][0] ?? '',
        'color' => $st[$r['status']][1] ?? 'grey', 'url' => url('segnalazioni/' . $r['id']),
    ], $rows));
});

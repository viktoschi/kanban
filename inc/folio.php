<?php
declare(strict_types=1);

/** Folio-Wiki-Anbindung (REST mit Server-Token). Konfiguration in inc/local.php: folio_url, folio_token, folio_space. */

function folio_configured(): bool
{
    return FOLIO_URL !== '' && FOLIO_TOKEN !== '';
}

function folio_page_url(string $space, string $id): string
{
    return FOLIO_URL . '/s/' . rawurlencode($space) . '/p/' . rawurlencode($id);
}

/** GET auf die Folio-REST-API; gibt ['ok'=>true,'data'=>…] oder ['ok'=>false,'error'=>…] zurück. */
function folio_api_get(string $path, array $query = []): array
{
    if (!folio_configured()) {
        return ['ok' => false, 'error' => 'Folio ist nicht verbunden (folio_url und folio_token in inc/local.php eintragen).'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'curl ist auf dem Server nicht verfügbar.'];
    }
    $url = FOLIO_URL . $path . ($query ? '?' . http_build_query($query) : '');
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . FOLIO_TOKEN, 'Accept: application/json', 'User-Agent: Kanban/1'],
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if (!is_string($body) || $code < 200 || $code >= 300) {
        return ['ok' => false, 'error' => 'Folio antwortet nicht (HTTP ' . $code . ').'];
    }
    $data = json_decode($body, true);
    if (!is_array($data)) {
        return ['ok' => false, 'error' => 'Folio-Antwort ist unlesbar.'];
    }
    return ['ok' => true, 'data' => $data];
}

/** Folio-Bereich eines Projekts: eigener Eintrag (nur System-Admin) oder der gemeinsame aus inc/local.php. */
function folio_project_space(?array $project): string
{
    $space = trim((string)($project['folio_space'] ?? ''));
    return $space !== '' ? $space : FOLIO_SPACE;
}

/**
 * Seiten-Suche in einem Folio-Bereich; hits: [{id, space, path, title, snippet, url}].
 * Alle suchen mit demselben Server-Token, Folio kennt die Person also nicht. Deshalb nie ohne
 * Bereich suchen und Treffer aus anderen Bereichen verwerfen: Projektzugriff = Leserecht.
 */
function folio_search(string $query, string $space, int $limit = 15): array
{
    if ($space === '') {
        return ['ok' => false, 'error' => 'Für dieses Projekt ist noch kein Folio-Bereich eingetragen (Projekt-Einstellungen, nur System-Admin).'];
    }
    $params = ['q' => $query, 'space' => $space, 'limit' => max(1, min(100, $limit))];
    $res = folio_api_get('/api/search', $params);
    if (empty($res['ok'])) {
        return $res;
    }
    $hits = [];
    foreach (($res['data']['hits'] ?? []) as $hit) {
        if (!is_array($hit) || empty($hit['id'])) {
            continue;
        }
        if ((string)($hit['space'] ?? '') !== $space) {
            continue;
        }
        $hits[] = [
            'id' => (string)$hit['id'],
            'space' => $space,
            'path' => (string)($hit['path'] ?? ''),
            'title' => (string)($hit['title'] ?? ''),
            'snippet' => (string)($hit['snippet'] ?? ''),
            'url' => folio_page_url($space, (string)$hit['id']),
        ];
    }
    return ['ok' => true, 'hits' => $hits];
}

/** Mit einer Aufgabe verknüpfte Wiki-Seiten. */
function wiki_ticket_links(int $ticketId): array
{
    $st = db()->prepare('SELECT id, url, title, created_at FROM ticket_wiki_links WHERE ticket_id = ? ORDER BY id');
    $st->execute([$ticketId]);
    $out = [];
    foreach ($st->fetchAll() as $row) {
        $out[] = ['id' => (int)$row['id'], 'url' => (string)$row['url'], 'title' => (string)$row['title'], 'created_at' => $row['created_at']];
    }
    return $out;
}

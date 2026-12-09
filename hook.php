<?php
/**
 * Eingehender Webhook für Automatik-Regeln mit Auslöser „Webhook von außen“.
 *
 *   POST https://…/kanban/hook.php?rule=<ID>
 *   X-Hook-Token: <Schlüssel aus dem Regel-Editor>
 *   {"keys": ["ALLG-12"]}   oder   {"jql": "status = \"To Do\""}
 *
 * Die Regel läuft für jede genannte Aufgabe ihres Projekts (höchstens 100), ohne Person.
 */
declare(strict_types=1);

define('KANBAN_NO_SESSION', true);
$_SESSION = [];
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/jql.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/notify.php';
require __DIR__ . '/inc/security.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function hook_out(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    hook_out(405, ['ok' => false, 'error' => 'Nur POST.']);
}
$ip = login_client_ip();
$throttle = login_throttle_state('#hook', $ip);
if ($throttle['locked']) {
    hook_out(429, ['ok' => false, 'error' => 'Zu viele falsche Schlüssel.']);
}
$ruleId = (int)($_GET['rule'] ?? 0);
$token = (string)($_SERVER['HTTP_X_HOOK_TOKEN'] ?? '');
$st = db()->prepare('SELECT * FROM automation_rules WHERE id = ? AND enabled = 1');
$st->execute([$ruleId]);
$row = $st->fetch();
$trigger = $row ? (json_decode((string)$row['trigger_json'], true) ?: []) : [];
if (!$row || ($trigger['type'] ?? '') !== 'incoming' || !preg_match('/^[a-f0-9]{40}$/', $token)
    || !hash_equals((string)($trigger['token'] ?? ''), $token)) {
    login_throttle_record('#hook', $ip, false);
    hook_out(401, ['ok' => false, 'error' => 'Regel oder Schlüssel ungültig.']);
}
// höchstens 30 Aufrufe je Minute und Regel
$minute = intdiv(time(), 60);
$count = (int)$row['hook_window'] === $minute ? (int)$row['hook_count'] + 1 : 1;
if ($count > 30) {
    header('Retry-After: 60');
    hook_out(429, ['ok' => false, 'error' => 'Höchstens 30 Aufrufe pro Minute.']);
}
db()->prepare('UPDATE automation_rules SET hook_window = ?, hook_count = ? WHERE id = ?')->execute([$minute, $count, $ruleId]);

$raw = file_get_contents('php://input', false, null, 0, 65537);
$body = json_decode($raw === false ? '' : $raw, true);
if (!is_array($body) || strlen((string)$raw) > 65536) {
    hook_out(400, ['ok' => false, 'error' => 'JSON erwartet: {"keys": [...]} oder {"jql": "..."}']);
}
$projectId = (int)$row['project_id'];
$ids = [];
if (isset($body['keys']) && is_array($body['keys'])) {
    foreach (array_slice($body['keys'], 0, 100) as $key) {
        $parsed = ticket_parse_key((string)$key);
        if ($parsed !== null && (int)$parsed['project_id'] === $projectId) {
            $ids[] = (int)$parsed['id'];
        }
    }
} elseif (isset($body['jql']) && is_string($body['jql'])) {
    try {
        $ids = automation_jql_ids($body['jql'], $projectId, $row['created_by'] !== null ? (int)$row['created_by'] : null);
    } catch (Throwable $e) {
        hook_out(400, ['ok' => false, 'error' => 'JQL ungültig.']);
    }
}
if (!$ids) {
    hook_out(404, ['ok' => false, 'error' => 'Keine passende Aufgabe in diesem Projekt.']);
}
$rule = $row;
$rule['trigger'] = $trigger;
$rule['conditions'] = json_decode((string)$row['conditions_json'], true) ?: [];
$rule['actions'] = json_decode((string)$row['actions_json'], true) ?: [];
$results = automation_run_direct($rule, array_slice(array_values(array_unique($ids)), 0, 100), null);
hook_out(200, ['ok' => true, 'tickets' => count($results), 'results' => $results]);

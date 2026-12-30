<?php
declare(strict_types=1);

/**
 * Kleiner, sicherer Markdown-Renderer für Ticket-Beschreibungen.
 * Unterstützt Überschriften, Absätze, Listen, Tabellen, Code, Zitate,
 * Fett/Kursiv/Durchgestrichen und Links. Nackte Adressen und Aufgaben-Kürzel
 * wie WEB-9 werden von selbst anklickbar. Rohes HTML wird immer escaped.
 */

function markdown_escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * Aufgaben-Kürzel als Verweis mit Spaltenfarbe und Titel. Gibt null zurück, wenn es die
 * Aufgabe nicht gibt oder der angemeldete Benutzer ihr Projekt nicht sehen darf; dann
 * bleibt das Kürzel gewöhnlicher Text und verrät nichts.
 */
function markdown_ticket_ref(string $key): ?string
{
    static $cache = [];
    $user = current_user();
    if (!$user) {
        return null;
    }
    $cacheKey = (int)$user['id'] . ':' . $key;
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }
    $cache[$cacheKey] = null;
    $ticket = ticket_parse_key($key);
    if (!$ticket || !can_access_project($user, $ticket['project_id'])) {
        return null;
    }
    $st = db()->prepare('SELECT t.title, t.archived_at, b.name AS bucket_name, b.color AS bucket_color, b.is_done
        FROM tickets t JOIN buckets b ON b.id = t.bucket_id WHERE t.id = ? AND t.deleted_at IS NULL');
    $st->execute([$ticket['id']]);
    $row = $st->fetch();
    if (!$row) {
        return null;
    }
    $name = ticket_key($ticket['id'], $ticket['project_id']);
    $title = (string)$row['title'];
    $archived = !empty($row['archived_at']);
    $cache[$cacheKey] = '<a class="ticket-ref' . ((int)$row['is_done'] === 1 || $archived ? ' done' : '') . '" href="'
        . markdown_escape(ticket_url($ticket['id'], $ticket['project_id'])) . '" data-ticket-ref="' . $ticket['id']
        . '" data-project="' . $ticket['project_id'] . '" style="--c:' . markdown_escape((string)$row['bucket_color'])
        . '" title="' . markdown_escape($name . ' · ' . $title . ' · ' . ($archived ? 'archiviert' : $row['bucket_name']))
        . '"><i></i><b>' . markdown_escape($name) . '</b> <span>' . markdown_escape($title) . '</span></a>';
    return $cache[$cacheKey];
}

/** Nackte Adresse als kurzer Link. Adressen eigener Aufgaben werden zum Aufgaben-Verweis. */
function markdown_url_link(string $url): string
{
    $base = notify_app_url() . '/';
    if (strncasecmp($url, $base, strlen($base)) === 0
        && preg_match('/^[A-Za-z][A-Za-z0-9]{1,7}-\d{1,7}$/', substr($url, strlen($base))) === 1) {
        $ref = markdown_ticket_ref(strtoupper(substr($url, strlen($base))));
        if ($ref !== null) {
            return $ref;
        }
    }
    $label = rtrim(preg_replace('#^https?://(?:www\.)?#i', '', $url) ?? $url, '/');
    if (mb_strlen($label) > 60) {
        $label = mb_substr($label, 0, 58) . '…';
    }
    return '<a href="' . markdown_escape($url) . '" target="_blank" rel="noopener" title="' . markdown_escape($url) . '">'
        . markdown_escape($label) . '</a>';
}

function markdown_inline(string $text): string
{
    $text = markdown_escape(str_replace("\x1A", '', $text));

    // Fertiges HTML wartet hinter Platzhaltern, damit spätere Regeln es nicht mehr verändern
    $held = [];
    $hold = static function (string $html) use (&$held): string {
        $key = "\x1A" . count($held) . "\x1A";
        $held[$key] = strtr($html, $held);
        return $key;
    };
    $emphasis = static function (string $part): string {
        $part = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $part);
        $part = preg_replace('/(?<!\*)\*(?!\*)([^*\n]+?)(?<!\*)\*(?!\*)/', '<em>$1</em>', $part);
        return preg_replace('/~~(.+?)~~/s', '<del>$1</del>', $part);
    };

    $text = preg_replace_callback('/`([^`\n]+)`/', static function (array $m) use ($hold): string {
        return $hold('<code>' . $m[1] . '</code>');
    }, $text);

    // Bilder nur aus eigenen Anhängen (file.php?id=…), keine fremden Adressen
    $text = preg_replace_callback('/!\[([^\]\x1A]*)\]\((file\.php\?id=\d+)\)/', static function (array $m) use ($hold): string {
        return $hold('<a class="md-img-link" href="' . $m[2] . '" target="_blank" rel="noopener"><img class="md-img" src="' . $m[2] . '" alt="' . $m[1] . '" loading="lazy"></a>');
    }, $text);

    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s\x1A]+)\)/', static function (array $m) use ($hold, $emphasis): string {
        $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        if (!preg_match('#^(https?://|mailto:|/|\#|file\.php\?id=\d+$)#i', $url)) {
            return $m[1];
        }
        return $hold('<a href="' . markdown_escape($url) . '" target="_blank" rel="noopener">' . $emphasis($m[1]) . '</a>');
    }, $text);

    // Nackte Adressen: Satzzeichen und Anführungszeichen am Ende gehören nicht dazu
    $text = preg_replace_callback('~(?<![\w/@=-])https?://[^\s<>\x1A„“”‚‘’«»…]+~iu', static function (array $m) use ($hold): string {
        $url = $m[0];
        $rest = '';
        if (preg_match('/&(?:quot|lt|gt|#0?39);/', $url, $cut, PREG_OFFSET_CAPTURE) === 1) {
            $rest = substr($url, $cut[0][1]);
            $url = substr($url, 0, $cut[0][1]);
        }
        while (true) {
            $last = substr($url, -1);
            if (substr($url, -5) === '&amp;') {
                $length = 5;
            } elseif ($last !== '' && strpos('.,;:!?*~|', $last) !== false
                || $last === ')' && substr_count($url, '(') < substr_count($url, ')')
                || $last === ']' && substr_count($url, '[') < substr_count($url, ']')) {
                $length = 1;
            } else {
                break;
            }
            $rest = substr($url, -$length) . $rest;
            $url = substr($url, 0, -$length);
        }
        if (!preg_match('#^https?://[^/?\#]#i', $url)) {
            return $m[0];
        }
        return $hold(markdown_url_link(html_entity_decode($url, ENT_QUOTES, 'UTF-8'))) . $rest;
    }, $text) ?? $text;

    $text = preg_replace_callback('~(?<![\w/.\#@&-])[A-Z][A-Z0-9]{1,7}-[1-9]\d{0,6}(?![\w-])~u', static function (array $m) use ($hold): string {
        $ref = markdown_ticket_ref($m[0]);
        return $ref !== null ? $hold($ref) : $m[0];
    }, $text) ?? $text;

    return strtr($emphasis($text), $held);
}

function markdown_table_cells(string $line): array
{
    $line = trim($line);
    if ($line !== '' && $line[0] === '|') {
        $line = substr($line, 1);
    }
    if ($line !== '' && substr($line, -1) === '|') {
        $line = substr($line, 0, -1);
    }
    return array_map('trim', explode('|', $line));
}

function markdown_table_separator(string $line): bool
{
    if (strpos($line, '|') === false) {
        return false;
    }
    $cells = markdown_table_cells($line);
    if (!$cells) {
        return false;
    }
    foreach ($cells as $cell) {
        if (!preg_match('/^:?-{3,}:?$/', $cell)) {
            return false;
        }
    }
    return true;
}

function markdown_table_align(string $cell): string
{
    $left = substr($cell, 0, 1) === ':';
    $right = substr($cell, -1) === ':';
    if ($left && $right) {
        return 'center';
    }
    if ($right) {
        return 'right';
    }
    if ($left) {
        return 'left';
    }
    return '';
}

function markdown_is_block_start(array $lines, int $index): bool
{
    $line = $lines[$index] ?? '';
    if (preg_match('/^```/', $line)) {
        return true;
    }
    if (preg_match('/^(#{1,6})\s+/', $line)) {
        return true;
    }
    if (preg_match('/^\s*>\s?/', $line)) {
        return true;
    }
    if (preg_match('/^\s*(?:-{3,}|\*{3,}|_{3,})\s*$/', $line)) {
        return true;
    }
    if (preg_match('/^\s*[-*+]\s+/', $line)) {
        return true;
    }
    if (preg_match('/^\s*\d+[.)]\s+/', $line)) {
        return true;
    }
    if (strpos($line, '|') !== false && isset($lines[$index + 1]) && markdown_table_separator($lines[$index + 1])) {
        return true;
    }
    return false;
}

/** $depth: wie viele Zitate schon außen herum stehen; ab dem achten bleibt „>“ einfach Text */
function markdown_render(string $text, int $depth = 0): string
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $lines = explode("\n", $text);
    $count = count($lines);
    $html = [];
    $i = 0;

    while ($i < $count) {
        $line = $lines[$i];
        if (trim($line) === '') {
            $i++;
            continue;
        }

        if (preg_match('/^```\s*([A-Za-z0-9_+-]*)\s*$/', $line, $match)) {
            $language = $match[1];
            $i++;
            $code = [];
            while ($i < $count && !preg_match('/^```\s*$/', $lines[$i])) {
                $code[] = $lines[$i];
                $i++;
            }
            if ($i < $count) {
                $i++;
            }
            $class = $language !== '' ? ' class="language-' . markdown_escape($language) . '"' : '';
            $html[] = '<pre class="md-pre"><code' . $class . '>' . markdown_escape(implode("\n", $code)) . '</code></pre>';
            continue;
        }

        if (preg_match('/^(#{1,6})\s+(.+)$/', $line, $match)) {
            $level = strlen($match[1]);
            $html[] = '<h' . $level . '>' . markdown_inline($match[2]) . '</h' . $level . '>';
            $i++;
            continue;
        }

        if (preg_match('/^\s*(?:-{3,}|\*{3,}|_{3,})\s*$/', $line)) {
            $html[] = '<hr>';
            $i++;
            continue;
        }

        if ($depth < 8 && preg_match('/^\s*>/', $line)) {
            $quote = [];
            while ($i < $count && preg_match('/^\s*>\s?(.*)$/', $lines[$i], $quoteMatch)) {
                $quote[] = $quoteMatch[1];
                $i++;
            }
            $html[] = '<blockquote>' . markdown_render(implode("\n", $quote), $depth + 1) . '</blockquote>';
            continue;
        }

        if (strpos($line, '|') !== false && $i + 1 < $count && markdown_table_separator($lines[$i + 1])) {
            $header = markdown_table_cells($line);
            $aligns = array_map('markdown_table_align', markdown_table_cells($lines[$i + 1]));
            $i += 2;
            $rows = [];
            while ($i < $count && trim($lines[$i]) !== '' && strpos($lines[$i], '|') !== false) {
                $rows[] = markdown_table_cells($lines[$i]);
                $i++;
            }
            $headHtml = '';
            foreach ($header as $index => $cell) {
                $align = $aligns[$index] ?? '';
                $headHtml .= '<th' . ($align !== '' ? ' style="text-align:' . $align . '"' : '') . '>' . markdown_inline($cell) . '</th>';
            }
            $bodyHtml = '';
            foreach ($rows as $row) {
                $row = array_slice($row, 0, count($header));
                $bodyHtml .= '<tr>';
                foreach ($row as $index => $cell) {
                    $align = $aligns[$index] ?? '';
                    $bodyHtml .= '<td' . ($align !== '' ? ' style="text-align:' . $align . '"' : '') . '>' . markdown_inline($cell) . '</td>';
                }
                $missing = count($header) - count($row);
                $bodyHtml .= ($missing > 0 ? '<td colspan="' . $missing . '"></td>' : '') . '</tr>';
            }
            $html[] = '<div class="md-table"><table><thead><tr>' . $headHtml . '</tr></thead><tbody>' . $bodyHtml . '</tbody></table></div>';
            continue;
        }

        if (preg_match('/^\s*[-*+]\s+(.+)$/', $line, $match)) {
            $items = [];
            while ($i < $count && preg_match('/^\s*[-*+]\s+(.+)$/', $lines[$i], $itemMatch)) {
                $items[] = '<li>' . markdown_inline($itemMatch[1]) . '</li>';
                $i++;
            }
            $html[] = '<ul>' . implode('', $items) . '</ul>';
            continue;
        }

        if (preg_match('/^\s*\d+[.)]\s+(.+)$/', $line, $match)) {
            $items = [];
            while ($i < $count && preg_match('/^\s*\d+[.)]\s+(.+)$/', $lines[$i], $itemMatch)) {
                $items[] = '<li>' . markdown_inline($itemMatch[1]) . '</li>';
                $i++;
            }
            $html[] = '<ol>' . implode('', $items) . '</ol>';
            continue;
        }

        $paragraph = [];
        while ($i < $count && trim($lines[$i]) !== '' && !markdown_is_block_start($lines, $i)) {
            $paragraph[] = $lines[$i];
            $i++;
        }
        if ($paragraph) {
            $html[] = '<p>' . implode('<br>', array_map('markdown_inline', $paragraph)) . '</p>';
        } else {
            $html[] = '<p>' . markdown_inline($line) . '</p>';
            $i++;
        }
    }

    return implode("\n", $html);
}

/** Markdown zum Lesen in einer E-Mail: Dateien nur als Hinweis, bei Links steht die Adresse dahinter */
function markdown_mail(string $text): string
{
    $text = preg_replace('/!\[([^\]]*)\]\(file\.php\?id=\d+\)/', '[Bild: $1]', $text);
    $text = preg_replace('/\[([^\]]+)\]\(file\.php\?id=\d+\)/', '[Datei: $1]', $text);
    $text = preg_replace('/\[([^\]]+)\]\(([^)\s]+)\)/', '$1 ($2)', $text);
    return preg_replace('/\*\*(.+?)\*\*/', '$1', $text);
}

function markdown_plain(string $text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = preg_replace('/^```.*$/m', '', $text) ?? '';
    $text = preg_replace('/^\s*\|?[\s:|-]+\|?\s*$/m', '', $text) ?? '';
    $text = preg_replace('/^\s*#{1,6}\s+/m', '', $text) ?? '';
    $text = preg_replace('/^\s*>\s?/m', '', $text) ?? '';
    $text = preg_replace('/^\s*[-*+]\s+/m', '', $text) ?? '';
    $text = preg_replace('/^\s*\d+[.)]\s+/m', '', $text) ?? '';
    $text = str_replace('|', ' ', $text);
    $text = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $text) ?? '';
    $text = preg_replace('/[*_~`]+/', '', $text) ?? '';
    $text = strip_tags($text);
    $text = preg_replace('/\s+/u', ' ', $text) ?? '';
    return trim($text);
}

<?php
declare(strict_types=1);

/**
 * Kleiner, sicherer Markdown-Renderer für Ticket-Beschreibungen.
 * Unterstützt Überschriften, Absätze, Listen, Tabellen, Code, Zitate,
 * Fett/Kursiv/Durchgestrichen und Links. Rohes HTML wird immer escaped.
 */

function markdown_escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function markdown_inline(string $text): string
{
    $text = markdown_escape($text);

    $codeSpans = [];
    $text = preg_replace_callback('/`([^`\n]+)`/', function (array $m) use (&$codeSpans): string {
        $key = "\x1A" . count($codeSpans) . "\x1A";
        $codeSpans[$key] = '<code>' . $m[1] . '</code>';
        return $key;
    }, $text);

    // Bilder nur aus eigenen Anhängen (file.php?id=…), keine fremden Adressen
    $text = preg_replace_callback('/!\[([^\]]*)\]\((file\.php\?id=\d+)\)/', function (array $m): string {
        return '<a class="md-img-link" href="' . $m[2] . '" target="_blank" rel="noopener"><img class="md-img" src="' . $m[2] . '" alt="' . $m[1] . '" loading="lazy"></a>';
    }, $text);

    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function (array $m): string {
        $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        if (!preg_match('#^(https?://|mailto:|/|\#)#i', $url)) {
            return $m[1];
        }
        return '<a href="' . markdown_escape($url) . '" target="_blank" rel="noopener">' . $m[1] . '</a>';
    }, $text);

    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text);
    $text = preg_replace('/(?<!\*)\*(?!\*)([^*\n]+?)(?<!\*)\*(?!\*)/', '<em>$1</em>', $text);
    $text = preg_replace('/~~(.+?)~~/s', '<del>$1</del>', $text);

    if ($codeSpans) {
        $text = strtr($text, $codeSpans);
    }
    return $text;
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

function markdown_render(string $text): string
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

        if (preg_match('/^\s*>\s?(.*)$/', $line, $match)) {
            $quote = [];
            while ($i < $count && preg_match('/^\s*>\s?(.*)$/', $lines[$i], $quoteMatch)) {
                $quote[] = $quoteMatch[1];
                $i++;
            }
            $html[] = '<blockquote>' . markdown_render(implode("\n", $quote)) . '</blockquote>';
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
                $row = array_slice(array_pad($row, count($header), ''), 0, count($header));
                $bodyHtml .= '<tr>';
                foreach ($row as $index => $cell) {
                    $align = $aligns[$index] ?? '';
                    $bodyHtml .= '<td' . ($align !== '' ? ' style="text-align:' . $align . '"' : '') . '>' . markdown_inline($cell) . '</td>';
                }
                $bodyHtml .= '</tr>';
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

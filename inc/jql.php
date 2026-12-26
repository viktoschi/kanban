<?php
declare(strict_types=1);

/**
 * Kleine JQL-ähnliche Abfragesprache für die Suche.
 * Unterstützt Felder, Operatoren, AND/OR/NOT, Klammern, IN, IS EMPTY
 * und ORDER BY. Alle Werte werden als SQL-Parameter gebunden.
 */

function jql_like(string $value): string
{
    return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value) . '%';
}

function search_priority_case(): string
{
    return "CASE t.priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 WHEN 'low' THEN 4 ELSE 5 END";
}

function search_sort_keys(): array
{
    return array_merge(
        ['board', 'due', 'priority', 'score', 'created', 'updated', 'title', 'assignee', 'status', 'epic', 'id', 'type', 'checklist', 'comments', 'files', 'relations', 'repeat', 'requester'],
        array_keys(search_auto_ticket_columns())
    );
}

function search_sort_default_dir(string $sort): string
{
    return in_array($sort, ['created', 'updated', 'score', 'checklist', 'comments', 'files', 'relations'], true) ? 'desc' : 'asc';
}

function search_order(string $sort, string $dir = ''): array
{
    $dir = strtolower($dir);
    if ($dir !== 'asc' && $dir !== 'desc') {
        $dir = search_sort_default_dir($sort);
    }
    $sqlDir = strtoupper($dir);
    $tieDir = $sqlDir === 'DESC' ? 'DESC' : 'ASC';

    switch ($sort) {
        case 'due':
            return ['(t.due_date IS NULL OR t.due_date = \'\') ASC', 't.due_date ' . $sqlDir, 't.id ASC'];
        case 'repeat':
            return ["t.repeat_rule = '' ASC", 't.repeat_rule ' . $sqlDir, 't.id ASC'];
        case 'requester':
            return ["t.requester_name = '' ASC", 't.requester_name COLLATE DE ' . $sqlDir, 't.id ASC'];
        case 'priority':
            return [search_priority_case() . ' ' . $sqlDir, 't.id ASC'];
        case 'score':
            return ['(score_value IS NULL) ASC', 'score_value ' . $sqlDir, 't.id ASC'];
        case 'checklist':
            return ['checklist_done ' . $sqlDir, 'checklist_total ' . $sqlDir, 't.id ASC'];
        case 'comments':
            return ['comment_count ' . $sqlDir, 't.id ASC'];
        case 'files':
            return ['file_count ' . $sqlDir, 't.id ASC'];
        case 'relations':
            return ['relation_count ' . $sqlDir, 't.id ASC'];
        case 'created':
            return ['t.created_at ' . $sqlDir, 't.id ' . $tieDir];
        case 'updated':
            return ['t.updated_at ' . $sqlDir, 't.id ' . $tieDir];
        case 'title':
            return ['t.title COLLATE DE ' . $sqlDir, 't.id ASC'];
        case 'assignee':
            return ['u.display_name COLLATE DE ' . $sqlDir, 't.id ASC'];
        case 'status':
            return ['b.position ' . $sqlDir, 't.position ' . $sqlDir, 't.id ASC'];
        case 'epic':
            return ['ep.title COLLATE DE ' . $sqlDir, 't.id ASC'];
        case 'id':
            return ['t.id ' . $sqlDir];
        case 'type':
            return ['t.is_epic ' . $sqlDir, 't.issue_type ' . $sqlDir, 't.id ASC'];
        case 'board':
            return ['b.position ' . $sqlDir, 't.position ' . $sqlDir, 't.id ASC'];
        default:
            if (isset(search_auto_ticket_columns()[$sort])) {
                return ['t."' . str_replace('"', '""', $sort) . '" ' . $sqlDir, 't.id ASC'];
            }
            return ['b.position ' . $sqlDir, 't.position ' . $sqlDir, 't.id ASC'];
    }
}

function jql_quote(string $value): string
{
    return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
}

function search_filters_to_jql(array $filters, array $context): string
{
    $clauses = [];

    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $clauses[] = 'text ~ ' . jql_quote($q);
    }

    $assignee = (string)($filters['assignee'] ?? '');
    if ($assignee === 'none') {
        $clauses[] = 'assignee IS EMPTY';
    } elseif ($assignee !== '') {
        $name = null;
        foreach ($context['users'] as $user) {
            if ((int)$user['id'] === (int)$assignee) {
                $name = (string)$user['display_name'];
                break;
            }
        }
        $clauses[] = 'assignee = ' . ($name !== null ? jql_quote($name) : (string)(int)$assignee);
    }

    $bucket = (string)($filters['bucket'] ?? '');
    if ($bucket !== '') {
        $name = null;
        foreach ($context['buckets'] as $bucketRow) {
            if ((int)$bucketRow['id'] === (int)$bucket) {
                $name = (string)$bucketRow['name'];
                break;
            }
        }
        $clauses[] = 'status = ' . ($name !== null ? jql_quote($name) : (string)(int)$bucket);
    }

    $priority = (string)($filters['priority'] ?? '');
    if (in_array($priority, ['low', 'normal', 'high', 'urgent'], true)) {
        $clauses[] = 'priority = ' . $priority;
    }

    $label = (string)($filters['label'] ?? '');
    if ($label === 'none') {
        $clauses[] = 'label IS EMPTY';
    } elseif ($label !== '') {
        $name = null;
        foreach ($context['labels'] as $labelRow) {
            if ((int)$labelRow['id'] === (int)$label) {
                $name = (string)$labelRow['name'];
                break;
            }
        }
        $clauses[] = 'label = ' . ($name !== null ? jql_quote($name) : (string)(int)$label);
    }

    $epic = (string)($filters['epic'] ?? '');
    if ($epic === 'none') {
        $clauses[] = 'epic IS EMPTY';
    } elseif ($epic !== '') {
        $title = null;
        foreach ($context['epics'] as $epicRow) {
            if ((int)$epicRow['id'] === (int)$epic) {
                $title = (string)$epicRow['title'];
                break;
            }
        }
        $clauses[] = 'epic = ' . ($title !== null ? jql_quote($title) : (string)(int)$epic);
    }

    $type = (string)($filters['type'] ?? '');
    if (in_array($type, ['task', 'story', 'epic'], true)) {
        $clauses[] = 'type = ' . $type;
    }

    $due = (string)($filters['due'] ?? '');
    if ($due === 'overdue') {
        $clauses[] = 'due < today()';
        $doneName = null;
        foreach ($context['buckets'] as $bucketRow) {
            if (!empty($bucketRow['is_done'])) {
                $doneName = (string)$bucketRow['name'];
                break;
            }
        }
        if ($doneName !== null) {
            $clauses[] = 'status != ' . jql_quote($doneName);
        }
    } elseif ($due === 'today') {
        $clauses[] = 'due = today()';
    } elseif ($due === 'week') {
        $clauses[] = 'due >= today()';
        $clauses[] = 'due <= +7d';
    } elseif ($due === 'month') {
        $clauses[] = 'due >= today()';
        $clauses[] = 'due <= +30d';
    } elseif ($due === 'none') {
        $clauses[] = 'due IS EMPTY';
    }

    $order = '';
    $sort = (string)($filters['sort'] ?? 'board');
    $sortDir = strtolower((string)($filters['dir'] ?? ''));
    if ($sortDir !== 'asc' && $sortDir !== 'desc') {
        $sortDir = search_sort_default_dir($sort);
    }
    if ($sort !== 'board' && in_array($sort, search_sort_keys(), true)) {
        $order = 'ORDER BY ' . $sort . ' ' . strtoupper($sortDir);
    }

    $jql = implode(' AND ', $clauses);
    if ($order !== '') {
        $jql .= ($jql !== '' ? ' ' : '') . $order;
    }
    return $jql;
}

function search_build_filters(array $filters, array $context): array
{
    $where = [];
    $params = [];
    $today = date('Y-m-d');

    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $like = jql_like($q);
        $ftsQuery = fts_query($q);
        $where[] = "(t.title LIKE ? ESCAPE '\\' OR t.description LIKE ? ESCAPE '\\' OR t.summary LIKE ? ESCAPE '\\'"
            . ($ftsQuery !== null ? ' OR t.id IN (SELECT rowid FROM tickets_fts WHERE tickets_fts MATCH ?)' : '') . ')';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        if ($ftsQuery !== null) {
            $params[] = $ftsQuery;
        }
    }

    $assignee = (string)($filters['assignee'] ?? '');
    if ($assignee !== '') {
        if ($assignee === 'none') {
            $where[] = 't.assignee_id IS NULL';
        } else {
            $where[] = 't.assignee_id = ?';
            $params[] = (int)$assignee;
        }
    }

    $bucket = (string)($filters['bucket'] ?? '');
    if ($bucket !== '') {
        $where[] = 't.bucket_id = ?';
        $params[] = (int)$bucket;
    }

    $priority = (string)($filters['priority'] ?? '');
    if ($priority !== '') {
        $where[] = 't.priority = ?';
        $params[] = $priority;
    }

    $label = (string)($filters['label'] ?? '');
    if ($label === 'none') {
        $where[] = 'NOT EXISTS (SELECT 1 FROM ticket_labels tl WHERE tl.ticket_id = t.id)';
    } elseif ($label !== '') {
        $where[] = 'EXISTS (SELECT 1 FROM ticket_labels tl WHERE tl.ticket_id = t.id AND tl.label_id = ?)';
        $params[] = (int)$label;
    }

    $epic = (string)($filters['epic'] ?? '');
    if ($epic !== '') {
        if ($epic === 'none') {
            $where[] = 't.epic_id IS NULL';
        } else {
            $where[] = 't.epic_id = ?';
            $params[] = (int)$epic;
        }
    }

    $type = (string)($filters['type'] ?? '');
    if ($type === 'epic') {
        $where[] = 't.is_epic = 1';
    } elseif (in_array($type, ['task', 'story'], true)) {
        $where[] = "(t.is_epic = 0 AND t.issue_type = '" . $type . "')";
    }

    $due = (string)($filters['due'] ?? '');
    if ($due === 'overdue') {
        $where[] = "(t.due_date IS NOT NULL AND t.due_date != '' AND t.due_date < ? AND b.is_done = 0)";
        $params[] = $today;
    } elseif ($due === 'today') {
        $where[] = 't.due_date = ?';
        $params[] = $today;
    } elseif ($due === 'week') {
        $where[] = 't.due_date >= ? AND t.due_date <= ?';
        $params[] = $today;
        $params[] = date('Y-m-d', strtotime('+7 days'));
    } elseif ($due === 'month') {
        $where[] = 't.due_date >= ? AND t.due_date <= ?';
        $params[] = $today;
        $params[] = date('Y-m-d', strtotime('+30 days'));
    } elseif ($due === 'none') {
        $where[] = "(t.due_date IS NULL OR t.due_date = '')";
    }

    return [
        'where' => $where ? implode(' AND ', $where) : '1=1',
        'params' => $params,
        'order' => search_order((string)($filters['sort'] ?? 'board'), (string)($filters['dir'] ?? '')),
    ];
}

function jql_parse(string $query, array $context): array
{
    $parser = new JqlParser($query, $context);
    return $parser->parse();
}

final class JqlParser
{
    /** @var array<int, array{type: string, value: string}> */
    private array $tokens;
    private int $pos = 0;
    private array $context;
    private array $params = [];

    public function __construct(string $query, array $context)
    {
        $this->context = $context;
        $this->tokens = $this->tokenize(trim($query));
    }

    public function parse(): array
    {
        if (!$this->tokens) {
            return ['where' => '1=1', 'params' => [], 'order' => search_order('board')];
        }

        $first = $this->peek();
        $startsWithOrder = $first !== null && $first['type'] === 'word' && strtoupper($first['value']) === 'ORDER';
        $where = $startsWithOrder ? '1=1' : $this->parseOr();
        $order = $this->parseOrderBy();
        $rest = $this->peek();
        if ($rest !== null) {
            throw new InvalidArgumentException('Unerwartetes Zeichen: ' . $rest['value']);
        }
        if (!$order) {
            $order = search_order('board');
        }
        return ['where' => $where, 'params' => $this->params, 'order' => $order];
    }

    private function tokenize(string $query): array
    {
        $tokens = [];
        if ($query === '') {
            return $tokens;
        }
        $offset = 0;
        $length = strlen($query);
        $pattern = '/\G\s*(?:
            (?P<string>"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\')
          | (?P<op>!=|!~|<=|>=|=|~|<|>)
          | (?P<punct>[(),])
          | (?P<word>[^\s(),=!~<>]+)
        )/xA';

        while ($offset < $length) {
            if (!preg_match($pattern, $query, $m, 0, $offset)) {
                throw new InvalidArgumentException('Unerwartetes Zeichen: ' . substr($query, $offset, 20));
            }
            $offset += strlen($m[0]);
            if (($m['string'] ?? '') !== '') {
                $raw = substr($m['string'], 1, -1);
                $raw = preg_replace('/\\\\(["\'\\\\])/', '$1', $raw) ?? $raw;
                $tokens[] = ['type' => 'string', 'value' => $raw];
            } elseif (($m['op'] ?? '') !== '') {
                $tokens[] = ['type' => 'op', 'value' => $m['op']];
            } elseif (($m['punct'] ?? '') !== '') {
                $tokens[] = ['type' => 'punct', 'value' => $m['punct']];
            } else {
                $tokens[] = ['type' => 'word', 'value' => $m['word']];
            }
        }
        return $tokens;
    }

    private function peek(): ?array
    {
        return $this->tokens[$this->pos] ?? null;
    }

    private function next(): ?array
    {
        $token = $this->tokens[$this->pos] ?? null;
        if ($token !== null) {
            $this->pos++;
        }
        return $token;
    }

    private function matchKeyword(string $keyword): bool
    {
        $token = $this->peek();
        if ($token === null || $token['type'] !== 'word') {
            return false;
        }
        if (strtoupper($token['value']) !== strtoupper($keyword)) {
            return false;
        }
        $this->pos++;
        return true;
    }

    private function expectKeyword(string $keyword): void
    {
        if (!$this->matchKeyword($keyword)) {
            throw new InvalidArgumentException('Erwartet: ' . $keyword);
        }
    }

    private function matchPunct(string $char): bool
    {
        $token = $this->peek();
        if ($token === null || $token['type'] !== 'punct' || $token['value'] !== $char) {
            return false;
        }
        $this->pos++;
        return true;
    }

    private function expectPunct(string $char): void
    {
        if (!$this->matchPunct($char)) {
            throw new InvalidArgumentException('Erwartet: ' . $char);
        }
    }

    private function expectWord(string $what = 'Wert'): string
    {
        $token = $this->next();
        if ($token === null || $token['type'] !== 'word') {
            throw new InvalidArgumentException('Erwartet: ' . $what);
        }
        return $token['value'];
    }

    private function parseOr(): string
    {
        $left = $this->parseAnd();
        while ($this->matchKeyword('OR')) {
            $right = $this->parseAnd();
            $left = '(' . $left . ' OR ' . $right . ')';
        }
        return $left;
    }

    private function parseAnd(): string
    {
        $left = $this->parseUnary();
        while ($this->matchKeyword('AND')) {
            $right = $this->parseUnary();
            $left = '(' . $left . ' AND ' . $right . ')';
        }
        return $left;
    }

    private function parseUnary(): string
    {
        if ($this->matchKeyword('NOT')) {
            return 'NOT (' . $this->parseUnary() . ')';
        }
        return $this->parsePrimary();
    }

    private function parsePrimary(): string
    {
        if ($this->matchPunct('(')) {
            $expr = $this->parseOr();
            $this->expectPunct(')');
            return '(' . $expr . ')';
        }
        return $this->parseCondition();
    }

    private function parseCondition(): string
    {
        $fieldToken = $this->next();
        if ($fieldToken === null || $fieldToken['type'] !== 'word') {
            throw new InvalidArgumentException('Feld erwartet.');
        }
        $field = strtolower($fieldToken['value']);
        $spec = $this->fieldSpec($field);

        if ($this->matchKeyword('IS')) {
            $not = $this->matchKeyword('NOT');
            $this->expectKeyword('EMPTY');
            $empty = $this->emptyCondition($spec);
            return $not ? 'NOT (' . $empty . ')' : $empty;
        }

        if ($this->matchKeyword('NOT')) {
            $this->expectKeyword('IN');
            $values = $this->parseList();
            return 'NOT (' . $this->inCondition($spec, $values) . ')';
        }

        if ($this->matchKeyword('IN')) {
            $values = $this->parseList();
            return $this->inCondition($spec, $values);
        }

        $opToken = $this->next();
        if ($opToken === null || $opToken['type'] !== 'op') {
            throw new InvalidArgumentException('Operator erwartet.');
        }
        $op = strtolower($opToken['value']);
        $value = $this->parseValue();

        if ($op === '!=' || $op === '!~') {
            $inner = $this->condition($spec, $op === '!=' ? '=' : '~', $value);
            return 'NOT (' . $inner . ')';
        }
        return $this->condition($spec, $op, $value);
    }

    private function parseList(): array
    {
        $this->expectPunct('(');
        $values = [];
        if (!$this->matchPunct(')')) {
            do {
                $values[] = $this->parseValue();
            } while ($this->matchPunct(','));
            $this->expectPunct(')');
        }
        if (!$values) {
            throw new InvalidArgumentException('Liste ist leer.');
        }
        return $values;
    }

    private function parseValue(): array
    {
        $token = $this->next();
        if ($token === null) {
            throw new InvalidArgumentException('Wert erwartet.');
        }
        if ($token['type'] === 'string') {
            return ['type' => 'literal', 'value' => $token['value']];
        }
        if ($token['type'] !== 'word') {
            throw new InvalidArgumentException('Wert erwartet.');
        }

        if ($this->matchPunct('(')) {
            $this->expectPunct(')');
            $name = strtolower($token['value']);
            $allowed = ['currentuser', 'today', 'yesterday', 'tomorrow', 'now', 'startofweek', 'endofweek'];
            if (!in_array($name, $allowed, true)) {
                throw new InvalidArgumentException('Unbekannte Funktion: ' . $token['value']);
            }
            return ['type' => 'func', 'value' => $name];
        }

        return ['type' => 'literal', 'value' => $token['value']];
    }

    private function parseOrderBy(): array
    {
        if (!$this->matchKeyword('ORDER')) {
            return [];
        }
        $this->expectKeyword('BY');
        $orders = [];
        do {
            $field = strtolower($this->expectWord('Sortierfeld'));
            $dir = 'ASC';
            if ($this->matchKeyword('DESC')) {
                $dir = 'DESC';
            } elseif ($this->matchKeyword('ASC')) {
                $dir = 'ASC';
            }
            $orders[] = $this->orderExpression($field, $dir);
        } while ($this->matchPunct(','));

        if (!$orders) {
            throw new InvalidArgumentException('ORDER BY braucht ein Feld.');
        }
        $hasId = false;
        foreach ($orders as $order) {
            if (strpos($order, 't.id ') === 0) {
                $hasId = true;
            }
        }
        if (!$hasId) {
            $orders[] = 't.id ASC';
        }
        return $orders;
    }

    private function orderExpression(string $field, string $dir): string
    {
        switch ($field) {
            case 'id':
            case 'key':
                return 't.id ' . $dir;
            case 'title':
                return 't.title COLLATE DE ' . $dir;
            case 'status':
            case 'bucket':
                return 'b.position ' . $dir;
            case 'assignee':
                return 'u.display_name COLLATE DE ' . $dir;
            case 'priority':
                return search_priority_case() . ' ' . $dir;
            case 'score':
                return 'score_value ' . $dir;
            case 'checklist':
                return 'checklist_done ' . $dir;
            case 'comments':
                return 'comment_count ' . $dir;
            case 'files':
                return 'file_count ' . $dir;
            case 'relations':
                return 'relation_count ' . $dir;
            case 'due':
                return "(t.due_date IS NULL OR t.due_date = '') ASC, t.due_date " . $dir;
            case 'created':
                return 't.created_at ' . $dir;
            case 'updated':
                return 't.updated_at ' . $dir;
            case 'epic':
                return 'ep.title COLLATE DE ' . $dir;
            case 'type':
                return 't.is_epic ' . $dir . ', t.issue_type ' . $dir;
            case 'repeat':
                return "t.repeat_rule = '' ASC, t.repeat_rule " . $dir;
            case 'requester':
                return "t.requester_name = '' ASC, t.requester_name COLLATE DE " . $dir;
        }
        if (isset(search_auto_ticket_columns()[$field])) {
            return 't."' . str_replace('"', '""', $field) . '" ' . $dir;
        }
        throw new InvalidArgumentException('Unbekanntes Sortierfeld: ' . $field);
    }

    private function fieldSpec(string $field): array
    {
        $map = [
            'text' => ['kind' => 'text', 'columns' => ['t.title', 't.description', 't.summary'], 'fulltext' => true],
            'title' => ['kind' => 'text', 'columns' => ['t.title']],
            'summary' => ['kind' => 'text', 'columns' => ['t.summary']],
            'description' => ['kind' => 'text', 'columns' => ['t.description']],
            'requester' => ['kind' => 'text', 'columns' => ['t.requester_name', 't.requester_email']],
            'repeat' => ['kind' => 'text', 'columns' => ['t.repeat_rule']],
            'status' => ['kind' => 'bucket'],
            'bucket' => ['kind' => 'bucket'],
            'assignee' => ['kind' => 'user'],
            'priority' => ['kind' => 'priority'],
            'label' => ['kind' => 'label'],
            'labels' => ['kind' => 'label'],
            'epic' => ['kind' => 'epic'],
            'type' => ['kind' => 'type'],
            'issuetype' => ['kind' => 'type'],
            'due' => ['kind' => 'date', 'column' => 't.due_date'],
            'duedate' => ['kind' => 'date', 'column' => 't.due_date'],
            'created' => ['kind' => 'date', 'column' => 't.created_at'],
            'updated' => ['kind' => 'date', 'column' => 't.updated_at'],
            'id' => ['kind' => 'int', 'column' => 't.id'],
            'key' => ['kind' => 'int', 'column' => 't.id'],
        ];
        if (!isset($map[$field])) {
            throw new InvalidArgumentException('Unbekanntes Feld: ' . $field);
        }
        return $map[$field];
    }

    private function condition(array $spec, string $op, array $value): string
    {
        $val = $this->valueString($value);
        if (strcasecmp($val, 'EMPTY') === 0) {
            return $this->emptyCondition($spec);
        }

        switch ($spec['kind']) {
            case 'text':
                return $this->textCondition($spec, $op, $val);
            case 'bucket':
                return $this->bucketCondition($op, $val);
            case 'user':
                return $this->userCondition($op, $val);
            case 'priority':
                return $this->priorityCondition($op, $val);
            case 'label':
                return $this->labelCondition($op, $val);
            case 'epic':
                return $this->epicCondition($op, $val);
            case 'type':
                return $this->typeCondition($op, $val);
            case 'date':
                return $this->dateCondition($spec, $op, $val);
            case 'int':
                return $this->intCondition($spec, $op, $val);
        }
        throw new InvalidArgumentException('Feld kann nicht verglichen werden.');
    }

    private function textCondition(array $spec, string $op, string $value): string
    {
        $columns = $spec['columns'];
        if ($op === '~') {
            $like = jql_like($value);
            $parts = [];
            foreach ($columns as $column) {
                $parts[] = $column . " LIKE ? ESCAPE '\\'";
                $this->params[] = $like;
            }
            // Feld „text“: zusätzlich Volltext über Beschreibungen, Kommentare und Checklisten
            if (!empty($spec['fulltext'])) {
                $ftsQuery = fts_query($value);
                if ($ftsQuery !== null) {
                    $parts[] = 't.id IN (SELECT rowid FROM tickets_fts WHERE tickets_fts MATCH ?)';
                    $this->params[] = $ftsQuery;
                }
            }
            return '(' . implode(' OR ', $parts) . ')';
        }
        if ($op === '=') {
            $parts = [];
            foreach ($columns as $column) {
                $parts[] = $column . ' = ? COLLATE NOCASE';
                $this->params[] = $value;
            }
            return '(' . implode(' OR ', $parts) . ')';
        }
        if (in_array($op, ['<', '<=', '>', '>='], true) && count($columns) === 1) {
            $this->params[] = $value;
            return $columns[0] . ' ' . $op . ' ? COLLATE NOCASE';
        }
        throw new InvalidArgumentException('Operator für Text nicht erlaubt: ' . $op);
    }

    private function bucketCondition(string $op, string $value): string
    {
        $id = $this->findBucket($value);
        if ($op === '=') {
            $this->params[] = $id;
            return 't.bucket_id = ?';
        }
        throw new InvalidArgumentException('Operator für Status nicht erlaubt: ' . $op);
    }

    private function userCondition(string $op, string $value): string
    {
        if ($op === '~') {
            $ids = $this->userIdsLike($value);
            if (!$ids) {
                return '1=0';
            }
            $this->params = array_merge($this->params, $ids);
            return 't.assignee_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        }
        $id = $this->findUser($value);
        if ($op !== '=') {
            throw new InvalidArgumentException('Operator für Bearbeiter nicht erlaubt: ' . $op);
        }
        if ($id === null) {
            return 't.assignee_id IS NULL';
        }
        $this->params[] = $id;
        return 't.assignee_id = ?';
    }

    private function priorityCondition(string $op, string $value): string
    {
        $priority = $this->findPriority($value);
        if ($op !== '=') {
            throw new InvalidArgumentException('Operator für Priorität nicht erlaubt: ' . $op);
        }
        $this->params[] = $priority;
        return 't.priority = ?';
    }

    private function labelCondition(string $op, string $value): string
    {
        if ($op === '~') {
            $ids = $this->labelIdsLike($value);
            if (!$ids) {
                return '1=0';
            }
            $this->params = array_merge($this->params, $ids);
            return 'EXISTS (SELECT 1 FROM ticket_labels tl WHERE tl.ticket_id = t.id AND tl.label_id IN ('
                . implode(',', array_fill(0, count($ids), '?')) . '))';
        }
        if ($op !== '=') {
            throw new InvalidArgumentException('Operator für Label nicht erlaubt: ' . $op);
        }
        $id = $this->findLabel($value);
        $this->params[] = $id;
        return 'EXISTS (SELECT 1 FROM ticket_labels tl WHERE tl.ticket_id = t.id AND tl.label_id = ?)';
    }

    private function epicCondition(string $op, string $value): string
    {
        if ($op === '~') {
            $this->params[] = jql_like($value);
            return 'EXISTS (SELECT 1 FROM tickets ep2 WHERE ep2.id = t.epic_id AND ep2.title LIKE ? ESCAPE \'\\\')';
        }
        if ($op !== '=') {
            throw new InvalidArgumentException('Operator für Epic nicht erlaubt: ' . $op);
        }
        $id = $this->findEpic($value);
        if ($id === null) {
            return 't.epic_id IS NULL';
        }
        $this->params[] = $id;
        return 't.epic_id = ?';
    }

    private function typeCondition(string $op, string $value): string
    {
        $type = $this->findType($value);
        if ($op !== '=') {
            throw new InvalidArgumentException('Operator für Typ nicht erlaubt: ' . $op);
        }
        return $type;
    }

    private function dateCondition(array $spec, string $op, string $value): string
    {
        $column = (string)$spec['column'];
        $normalized = $this->normalizeDate($value);
        if ($column === 't.due_date') {
            $normalized = substr($normalized, 0, 10);
        }
        $isDateTime = strpos($normalized, ' ') !== false;
        $expression = $isDateTime ? $column : 'date(' . $column . ')';
        if ($op === '=') {
            $this->params[] = $normalized;
            return $expression . ' = ?';
        }
        if (in_array($op, ['<', '<=', '>', '>='], true)) {
            $this->params[] = $normalized;
            return $expression . ' ' . $op . ' ?';
        }
        throw new InvalidArgumentException('Operator für Datum nicht erlaubt: ' . $op);
    }

    private function intCondition(array $spec, string $op, string $value): string
    {
        if (!preg_match('/^-?\d+$/', $value)) {
            throw new InvalidArgumentException('Zahl erwartet: ' . $value);
        }
        if (!in_array($op, ['=', '<', '<=', '>', '>='], true)) {
            throw new InvalidArgumentException('Operator für Zahl nicht erlaubt: ' . $op);
        }
        $this->params[] = (int)$value;
        return $spec['column'] . ' ' . $op . ' ?';
    }

    private function inCondition(array $spec, array $values): string
    {
        $strings = [];
        foreach ($values as $value) {
            $strings[] = $this->valueString($value);
        }

        switch ($spec['kind']) {
            case 'text':
                $parts = [];
                foreach ($strings as $value) {
                    $parts[] = $this->textCondition($spec, '=', $value);
                }
                return '(' . implode(' OR ', $parts) . ')';

            case 'bucket':
                $ids = [];
                foreach ($strings as $value) {
                    $ids[] = $this->findBucket($value);
                }
                $this->params = array_merge($this->params, $ids);
                return 't.bucket_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';

            case 'user':
                $ids = [];
                $hasNone = false;
                foreach ($strings as $value) {
                    $id = $this->findUser($value);
                    if ($id === null) {
                        $hasNone = true;
                    } else {
                        $ids[] = $id;
                    }
                }
                return $this->nullableIn('t.assignee_id', $ids, $hasNone);

            case 'priority':
                $items = [];
                foreach ($strings as $value) {
                    $items[] = $this->findPriority($value);
                }
                $this->params = array_merge($this->params, $items);
                return 't.priority IN (' . implode(',', array_fill(0, count($items), '?')) . ')';

            case 'label':
                $ids = [];
                $hasEmpty = false;
                foreach ($strings as $value) {
                    if (strcasecmp($value, 'EMPTY') === 0) {
                        $hasEmpty = true;
                    } else {
                        $ids[] = $this->findLabel($value);
                    }
                }
                $parts = [];
                if ($ids) {
                    $this->params = array_merge($this->params, $ids);
                    $parts[] = 'EXISTS (SELECT 1 FROM ticket_labels tl WHERE tl.ticket_id = t.id AND tl.label_id IN ('
                        . implode(',', array_fill(0, count($ids), '?')) . '))';
                }
                if ($hasEmpty) {
                    $parts[] = 'NOT EXISTS (SELECT 1 FROM ticket_labels tl WHERE tl.ticket_id = t.id)';
                }
                return $parts ? '(' . implode(' OR ', $parts) . ')' : '1=0';

            case 'epic':
                $ids = [];
                $hasNone = false;
                foreach ($strings as $value) {
                    $id = $this->findEpic($value);
                    if ($id === null) {
                        $hasNone = true;
                    } else {
                        $ids[] = $id;
                    }
                }
                return $this->nullableIn('t.epic_id', $ids, $hasNone);

            case 'type':
                $types = [];
                foreach ($strings as $value) {
                    $types[] = $this->findType($value);
                }
                return '(' . implode(' OR ', array_unique($types)) . ')';

            case 'date':
                $parts = [];
                foreach ($strings as $value) {
                    $parts[] = $this->dateCondition($spec, '=', $value);
                }
                return '(' . implode(' OR ', $parts) . ')';

            case 'int':
                $ids = [];
                foreach ($strings as $value) {
                    if (!preg_match('/^-?\d+$/', $value)) {
                        throw new InvalidArgumentException('Zahl erwartet: ' . $value);
                    }
                    $ids[] = (int)$value;
                }
                $this->params = array_merge($this->params, $ids);
                return $spec['column'] . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        }
        throw new InvalidArgumentException('Feld kann nicht in einer Liste verwendet werden.');
    }

    private function nullableIn(string $column, array $ids, bool $hasNone): string
    {
        $parts = [];
        if ($ids) {
            $this->params = array_merge($this->params, $ids);
            $parts[] = $column . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        }
        if ($hasNone) {
            $parts[] = $column . ' IS NULL';
        }
        return $parts ? '(' . implode(' OR ', $parts) . ')' : '1=0';
    }

    private function emptyCondition(array $spec): string
    {
        switch ($spec['kind']) {
            case 'text':
                $parts = [];
                foreach ($spec['columns'] as $column) {
                    $parts[] = '(' . $column . " IS NULL OR " . $column . " = '')";
                }
                return '(' . implode(' AND ', $parts) . ')';
            case 'user':
                return 't.assignee_id IS NULL';
            case 'epic':
                return 't.epic_id IS NULL';
            case 'label':
                return 'NOT EXISTS (SELECT 1 FROM ticket_labels tl WHERE tl.ticket_id = t.id)';
            case 'date':
                if (($spec['column'] ?? '') === 't.due_date') {
                    return "(t.due_date IS NULL OR t.due_date = '')";
                }
                return '1=0';
            case 'bucket':
            case 'priority':
            case 'type':
            case 'int':
                return '1=0';
        }
        throw new InvalidArgumentException('Dieses Feld kann nicht leer sein.');
    }

    private function valueString(array $value): string
    {
        if ($value['type'] === 'func') {
            switch ($value['value']) {
                case 'currentuser':
                    return (string)($this->context['current_user_id'] ?: throw new InvalidArgumentException('currentUser() geht nur, wenn eine angemeldete Person etwas auslöst.'));
                case 'today':
                    return date('Y-m-d');
                case 'yesterday':
                    return date('Y-m-d', strtotime('-1 day'));
                case 'tomorrow':
                    return date('Y-m-d', strtotime('+1 day'));
                case 'now':
                    return date('Y-m-d H:i:s');
                case 'startofweek':
                    return date('Y-m-d', strtotime('monday this week'));
                case 'endofweek':
                    return date('Y-m-d', strtotime('sunday this week'));
            }
        }
        return (string)$value['value'];
    }

    private function normalizeDate(string $value): string
    {
        $value = trim($value);
        $lower = strtolower($value);
        if ($lower === 'today') {
            return date('Y-m-d');
        }
        if ($lower === 'yesterday') {
            return date('Y-m-d', strtotime('-1 day'));
        }
        if ($lower === 'tomorrow') {
            return date('Y-m-d', strtotime('+1 day'));
        }
        if ($lower === 'now') {
            return date('Y-m-d H:i:s');
        }
        if (preg_match('/^([+-])(\d+)([dwm])$/', $lower, $m)) {
            $units = ['d' => 'day', 'w' => 'week', 'm' => 'month'];
            $stamp = strtotime($m[1] . $m[2] . ' ' . $units[$m[3]]);
            if ($stamp === false) {
                throw new InvalidArgumentException('Ungültiges Datum: ' . $value);
            }
            return date('Y-m-d', $stamp);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/', $value)) {
            $stamp = strtotime($value);
            if ($stamp === false) {
                throw new InvalidArgumentException('Ungültiges Datum: ' . $value);
            }
            return date('Y-m-d H:i:s', $stamp);
        }
        throw new InvalidArgumentException('Ungültiges Datum: ' . $value);
    }

    private function findUser(string $value): ?int
    {
        $needle = mb_strtolower(trim($value));
        if (in_array($needle, ['none', 'nobody', 'niemand', 'empty', ''], true)) {
            return null;
        }
        if (ctype_digit($needle)) {
            $id = (int)$needle;
            foreach ($this->context['users'] as $user) {
                if ((int)$user['id'] === $id) {
                    return $id;
                }
            }
            throw new InvalidArgumentException('Benutzer nicht gefunden: ' . $value);
        }
        foreach ($this->context['users'] as $user) {
            if (mb_strtolower((string)$user['username']) === $needle || mb_strtolower((string)$user['display_name']) === $needle) {
                return (int)$user['id'];
            }
        }
        throw new InvalidArgumentException('Benutzer nicht gefunden: ' . $value);
    }

    private function userIdsLike(string $value): array
    {
        $needle = mb_strtolower($value);
        $ids = [];
        foreach ($this->context['users'] as $user) {
            if (mb_strpos(mb_strtolower((string)$user['display_name']), $needle) !== false
                || mb_strpos(mb_strtolower((string)$user['username']), $needle) !== false) {
                $ids[] = (int)$user['id'];
            }
        }
        return $ids;
    }

    private function findBucket(string $value): int
    {
        $needle = mb_strtolower(trim($value));
        if (ctype_digit($needle)) {
            $id = (int)$needle;
            foreach ($this->context['buckets'] as $bucket) {
                if ((int)$bucket['id'] === $id) {
                    return $id;
                }
            }
        }
        foreach ($this->context['buckets'] as $bucket) {
            if (mb_strtolower((string)$bucket['name']) === $needle) {
                return (int)$bucket['id'];
            }
        }
        throw new InvalidArgumentException('Status nicht gefunden: ' . $value);
    }

    private function findPriority(string $value): string
    {
        $needle = mb_strtolower(trim($value));
        $map = [
            'low' => 'low', 'niedrig' => 'low',
            'normal' => 'normal', 'mittel' => 'normal',
            'high' => 'high', 'hoch' => 'high',
            'urgent' => 'urgent', 'dringend' => 'urgent', 'kritisch' => 'urgent',
        ];
        if (!isset($map[$needle])) {
            throw new InvalidArgumentException('Priorität nicht gefunden: ' . $value);
        }
        return $map[$needle];
    }

    private function findLabel(string $value): int
    {
        $needle = mb_strtolower(trim($value));
        if (ctype_digit($needle)) {
            $id = (int)$needle;
            foreach ($this->context['labels'] as $label) {
                if ((int)$label['id'] === $id) {
                    return $id;
                }
            }
        }
        foreach ($this->context['labels'] as $label) {
            if (mb_strtolower((string)$label['name']) === $needle) {
                return (int)$label['id'];
            }
        }
        throw new InvalidArgumentException('Label nicht gefunden: ' . $value);
    }

    private function labelIdsLike(string $value): array
    {
        $needle = mb_strtolower($value);
        $ids = [];
        foreach ($this->context['labels'] as $label) {
            if (mb_strpos(mb_strtolower((string)$label['name']), $needle) !== false) {
                $ids[] = (int)$label['id'];
            }
        }
        return $ids;
    }

    private function findEpic(string $value): ?int
    {
        $needle = mb_strtolower(trim($value));
        if (in_array($needle, ['none', 'empty', 'niemand', ''], true)) {
            return null;
        }
        if (ctype_digit($needle)) {
            $id = (int)$needle;
            foreach ($this->context['epics'] as $epic) {
                if ((int)$epic['id'] === $id) {
                    return $id;
                }
            }
        }
        foreach ($this->context['epics'] as $epic) {
            if (mb_strtolower((string)$epic['title']) === $needle) {
                return (int)$epic['id'];
            }
        }
        throw new InvalidArgumentException('Epic nicht gefunden: ' . $value);
    }

    /** Liefert die SQL-Bedingung für einen Typnamen (feste Werte, keine Nutzereingabe im SQL). */
    private function findType(string $value): string
    {
        $needle = mb_strtolower(trim($value));
        if (in_array($needle, ['epic', 'episch'], true)) {
            return 't.is_epic = 1';
        }
        if ($needle === 'ticket') {
            return 't.is_epic = 0';
        }
        $map = [
            'task' => 'task', 'aufgabe' => 'task',
            'story' => 'story', 'stories' => 'story',
        ];
        if (isset($map[$needle])) {
            return "(t.is_epic = 0 AND t.issue_type = '" . $map[$needle] . "')";
        }
        throw new InvalidArgumentException('Typ nicht gefunden: ' . $value . ' (erlaubt: task, story, epic)');
    }
}

'use strict';

(function () {
  const bootEl = document.getElementById('boot');
  if (!bootEl) return;

  const boot = JSON.parse(bootEl.textContent);
  const me = boot.me;
  const csrf = boot.csrf;
  const onMac = /Mac|iP/.test(navigator.platform);
  const palette = ['#6264a7', '#0f6cbd', '#107c10', '#d13438', '#ca5010', '#8764b8', '#038387', '#e3008c', '#605e5c', '#c19c00'];

  const ICON = {
    archive: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="5" rx="1.5"/><path d="M5 9v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9M10 13h4"/></svg>',
    copy: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/></svg>',
    dots: '<svg class="icon" viewBox="0 0 24 24" fill="currentColor" stroke="none"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg>',
    attach: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m20 11.5-8.2 8.2a5 5 0 0 1-7.1-7.1l8.6-8.6a3.4 3.4 0 0 1 4.8 4.8l-8.6 8.6a1.7 1.7 0 0 1-2.4-2.4l7.9-7.9"/></svg>',
    x: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6 6 18"/></svg>',
    trash: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M7 7l1 13h8l1-13"/></svg>',
    check: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m4 12 5 5L20 6"/></svg>',
    plus: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>',
    pen: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l4-1 11-11a2.1 2.1 0 0 0-3-3L5 16l-1 4Z"/><path d="M13.5 6.5l3 3"/></svg>',
    eye: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>',
    search: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20.5 20.5-4.5-4.5"/></svg>',
    link: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.5.5l2-2a5 5 0 0 0-7-7l-1.2 1.2"/><path d="M14 11a5 5 0 0 0-7.5-.5l-2 2a5 5 0 0 0 7 7l1.2-1.2"/></svg>',
    user: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4.5 20c1-3.7 4-5.8 7.5-5.8s6.5 2.1 7.5 5.8"/></svg>',
    calendar: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>',
    up: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M6 11l6-6 6 6"/></svg>',
    down: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M6 13l6 6 6-6"/></svg>',
    left: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>',
    right: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>',
    crown: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 8 4.5 4L12 5l4.5 7L21 8l-1.8 10H4.8L3 8Z"/></svg>',
    toTask: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="11" height="14" rx="2"/><path d="M14 4h6v6"/><path d="m20 4-9 9"/></svg>'
  };

  const $ = function (selector, root) { return (root || document).querySelector(selector); };
  const $$ = function (selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); };

  function esc(value) {
    return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
  }

  function base64Url(value) {
    const bytes = new TextEncoder().encode(String(value));
    let binary = '';
    for (let i = 0; i < bytes.length; i++) {
      binary += String.fromCharCode(bytes[i]);
    }
    return window.btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }

  function ticketNumber(id) {
    const numbers = boot.ticketNumbers || {};
    const number = numbers[id];
    return number ? Number(number) : Number(id);
  }

  function rememberTicketKey(id, key) {
    const match = String(key || '').match(/-(\d+)$/);
    if (!match) return;
    if (!boot.ticketNumbers) boot.ticketNumbers = {};
    boot.ticketNumbers[Number(id)] = Number(match[1]);
  }

  function ticketKey(id) {
    const code = boot.projectCode || '';
    const number = ticketNumber(id);
    return code ? code + '-' + number : '#' + number;
  }

  /* Adresse einer Seite im aktuellen Projekt */
  function projectUrl(view) {
    return 'index.php?view=' + view + '&project=' + encodeURIComponent(boot.projectCode);
  }

  function ticketShortPathForKey(key) {
    if (!key) return projectUrl('board');
    return (boot.basePath || '') + '/' + encodeURIComponent(key);
  }

  function ticketShortPath(id) {
    if (!boot.projectCode) return 'index.php?view=board&ticket=' + Number(id);
    return ticketShortPathForKey(ticketKey(id));
  }

  /* ---------- JQL-Autovervollständigung ---------- */

  const JQL_FIELDS = [
    ['text', 'text', 'Titel, Beschreibung, Zusammenfassung'],
    ['title', 'text', 'Nur Titel'],
    ['summary', 'text', 'Nur Zusammenfassung'],
    ['description', 'text', 'Nur Kurzbeschreibung'],
    ['status', 'bucket', 'Status / Spalte'],
    ['assignee', 'user', 'Bearbeiter'],
    ['priority', 'priority', 'Priorität'],
    ['label', 'label', 'Label'],
    ['epic', 'epic', 'Epic'],
    ['type', 'type', 'Typ: task, story, epic'],
    ['due', 'date', 'Fälligkeit'],
    ['repeat', 'text', 'Wiederholung, z. B. IS NOT EMPTY'],
    ['requester', 'text', 'Anfrage von (Name oder E-Mail)'],
    ['created', 'date', 'Erstellt am'],
    ['updated', 'date', 'Geändert am'],
    ['id', 'int', 'Aufgaben-Nummer']
  ];

  const JQL_FIELD_KIND = {
    text: 'text', title: 'text', summary: 'text', description: 'text',
    status: 'bucket', bucket: 'bucket',
    assignee: 'user', priority: 'priority',
    label: 'label', labels: 'label',
    epic: 'epic', type: 'type', issuetype: 'type',
    due: 'date', duedate: 'date', created: 'date', updated: 'date',
    repeat: 'text', requester: 'text', id: 'int', key: 'int'
  };

  const JQL_OPERATORS = {
    text: ['~', '!~', '=', '!=', '<', '<=', '>', '>=', 'IN', 'NOT IN', 'IS EMPTY', 'IS NOT EMPTY'],
    bucket: ['=', '!=', 'IN', 'NOT IN'],
    user: ['=', '!=', '~', '!~', 'IN', 'NOT IN', 'IS EMPTY'],
    priority: ['=', '!=', 'IN', 'NOT IN'],
    label: ['=', '!=', '~', '!~', 'IN', 'NOT IN', 'IS EMPTY'],
    epic: ['=', '!=', '~', '!~', 'IN', 'NOT IN', 'IS EMPTY'],
    type: ['=', '!=', 'IN', 'NOT IN'],
    date: ['=', '!=', '<', '<=', '>', '>=', 'IN', 'NOT IN'],
    int: ['=', '!=', '<', '<=', '>', '>=', 'IN', 'NOT IN']
  };

  const JQL_PRIORITIES = [
    ['urgent', 'Dringend'],
    ['high', 'Hoch'],
    ['normal', 'Normal'],
    ['low', 'Niedrig']
  ];

  function jqlQuote(value) {
    return '"' + String(value).replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"';
  }

  function jqlTokenize(text) {
    const tokens = [];
    const re = /\s*("(?:\\.|[^"\\])*"?|'(?:\\.|[^'\\])*'?|!=|!~|<=|>=|=|~|<|>|[(),]|[^\s(),=!~<>]+)/g;
    let match;
    while ((match = re.exec(text)) !== null) {
      const raw = match[1];
      const start = match.index + match[0].indexOf(raw);
      let type = 'word';
      if (raw.charAt(0) === '"' || raw.charAt(0) === "'") type = 'string';
      else if (/^(?:!=|!~|<=|>=|=|~|<|>)$/.test(raw)) type = 'op';
      else if (/^[(),]$/.test(raw)) type = 'punct';
      tokens.push({ type: type, value: raw, start: start, end: start + raw.length });
    }
    return tokens;
  }

  function jqlAnalyze(tokens) {
    let state = 'field';
    let field = '';
    let orderField = '';
    const stack = [];

    for (let i = 0; i < tokens.length; i++) {
      const token = tokens[i];
      const value = String(token.value).toLowerCase();
      const next = tokens[i + 1];

      if (state === 'field') {
        if (token.type === 'punct' && token.value === '(') { stack.push({ type: 'expr' }); continue; }
        if (token.type !== 'word') continue;
        if (value === 'not') continue;
        if (value === 'order') { state = 'orderBy'; continue; }
        field = value;
        state = 'operator';
        continue;
      }

      if (state === 'operator') {
        if (token.type === 'word' && value === 'is') { state = 'is'; continue; }
        if (token.type === 'word' && value === 'not') { state = 'notIn'; continue; }
        if (token.type === 'word' && value === 'in') { state = 'inParen'; continue; }
        if (token.type === 'op') { state = 'value'; continue; }
        continue;
      }

      if (state === 'value') {
        if (token.type === 'string') { state = 'after'; continue; }
        if (token.type === 'word') {
          if (next && next.type === 'punct' && next.value === '(') {
            stack.push({ type: 'func', ret: 'after' });
            state = 'func';
            i++;
            continue;
          }
          state = 'after';
        }
        continue;
      }

      if (state === 'func') {
        if (token.type === 'punct' && token.value === '(') { stack.push({ type: 'func', ret: 'after' }); continue; }
        if (token.type === 'punct' && token.value === ')') {
          const top = stack.pop();
          if (top && top.type === 'func') state = top.ret;
        }
        continue;
      }

      if (state === 'after') {
        if (token.type === 'word' && (value === 'and' || value === 'or')) { state = 'field'; field = ''; continue; }
        if (token.type === 'word' && value === 'order') { state = 'orderBy'; continue; }
        if (token.type === 'punct' && token.value === ')') {
          const top = stack.pop();
          if (top && top.type === 'expr') state = 'after';
        }
        continue;
      }

      if (state === 'is') {
        if (token.type === 'word' && value === 'not') { state = 'isNot'; continue; }
        if (token.type === 'word' && value === 'empty') { state = 'after'; continue; }
        continue;
      }

      if (state === 'isNot') {
        if (token.type === 'word' && value === 'empty') { state = 'after'; }
        continue;
      }

      if (state === 'notIn') {
        if (token.type === 'word' && value === 'in') { state = 'inParen'; }
        continue;
      }

      if (state === 'inParen') {
        if (token.type === 'punct' && token.value === '(') { stack.push({ type: 'in' }); state = 'listValue'; }
        continue;
      }

      if (state === 'listValue') {
        if (token.type === 'punct' && token.value === ')') { stack.pop(); state = 'after'; continue; }
        if (token.type === 'string') { state = 'listAfter'; continue; }
        if (token.type === 'word') {
          if (next && next.type === 'punct' && next.value === '(') {
            stack.push({ type: 'func', ret: 'listAfter' });
            state = 'func';
            i++;
            continue;
          }
          state = 'listAfter';
        }
        continue;
      }

      if (state === 'listAfter') {
        if (token.type === 'punct' && token.value === ',') { state = 'listValue'; continue; }
        if (token.type === 'punct' && token.value === ')') { stack.pop(); state = 'after'; }
        continue;
      }

      if (state === 'orderBy') {
        if (token.type === 'word' && value === 'by') { state = 'orderField'; }
        continue;
      }

      if (state === 'orderField') {
        if (token.type === 'word') { orderField = value; state = 'orderDir'; }
        continue;
      }

      if (state === 'orderDir') {
        if (token.type === 'word' && (value === 'asc' || value === 'desc')) { state = 'orderDone'; continue; }
        if (token.type === 'punct' && token.value === ',') { state = 'orderField'; }
        continue;
      }

      if (state === 'orderDone') {
        if (token.type === 'punct' && token.value === ',') { state = 'orderField'; }
      }
    }

    return { state: state, field: field, orderField: orderField };
  }

  function jqlSuggestion(insert, match, kind, hint, after, chain) {
    return {
      insert: insert,
      match: match === undefined ? insert : match,
      kind: kind,
      hint: hint || '',
      after: after === undefined ? ' ' : after,
      chain: chain === undefined ? true : !!chain
    };
  }

  function jqlValueItem(insert, match, kind, hint) {
    return jqlSuggestion(insert, match, kind, hint, ' ', false);
  }

  function jqlValuesFor(field) {
    const kind = JQL_FIELD_KIND[field] || '';
    const items = [];

    if (kind === 'bucket') {
      boot.buckets.forEach(function (bucket) {
        items.push(jqlValueItem(jqlQuote(bucket.name), bucket.name, 'Wert', 'Status'));
      });
    } else if (kind === 'user') {
      items.push(jqlValueItem('currentUser()', 'currentUser()', 'Funktion', 'Angemeldeter Benutzer'));
      boot.users.forEach(function (user) {
        items.push(jqlValueItem(jqlQuote(user.display_name), user.display_name, 'Wert', 'Bearbeiter'));
      });
      items.push(jqlValueItem('none', 'none', 'Wert', 'Niemand'));
    } else if (kind === 'priority') {
      JQL_PRIORITIES.forEach(function (priority) {
        items.push(jqlValueItem(priority[0], priority[0], 'Wert', priority[1]));
      });
    } else if (kind === 'label') {
      boot.labels.forEach(function (label) {
        items.push(jqlValueItem(jqlQuote(label.name), label.name, 'Wert', 'Label'));
      });
      items.push(jqlValueItem('EMPTY', 'EMPTY', 'Wert', 'Ohne Label'));
    } else if (kind === 'epic') {
      boot.epics.forEach(function (epic) {
        items.push(jqlValueItem(jqlQuote(epic.title), epic.title, 'Wert', 'Epic'));
      });
      items.push(jqlValueItem('none', 'none', 'Wert', 'Kein Epic'));
    } else if (kind === 'type') {
      items.push(jqlValueItem('task', 'task', 'Wert', 'Aufgabe'));
      items.push(jqlValueItem('story', 'story', 'Wert', 'Story'));
      items.push(jqlValueItem('epic', 'epic', 'Wert', 'Epic'));
    } else if (kind === 'date') {
      const today = new Date();
      const pad = function (n) { return String(n).padStart(2, '0'); };
      const iso = today.getFullYear() + '-' + pad(today.getMonth() + 1) + '-' + pad(today.getDate());
      [
        ['today()', 'Heute'],
        ['yesterday()', 'Gestern'],
        ['tomorrow()', 'Morgen'],
        ['now()', 'Jetzt'],
        ['startOfWeek()', 'Wochenanfang'],
        ['endOfWeek()', 'Wochenende'],
        [iso, 'Heutiges Datum'],
        ['+7d', 'In 7 Tagen'],
        ['+30d', 'In 30 Tagen'],
        ['-7d', 'Vor 7 Tagen'],
        ['-30d', 'Vor 30 Tagen'],
        ['+1m', 'In einem Monat'],
        ['-1m', 'Vor einem Monat']
      ].forEach(function (entry) {
        items.push(jqlValueItem(entry[0], entry[0], 'Wert', entry[1]));
      });
    }

    return items;
  }

  function jqlOperatorsFor(field) {
    const kind = JQL_FIELD_KIND[field] || '';
    const ops = (JQL_OPERATORS[kind] || []).slice();
    if (field === 'due' && ops.indexOf('IS EMPTY') === -1) {
      ops.push('IS EMPTY', 'IS NOT EMPTY');
    }
    return ops;
  }

  function jqlSortFieldItems() {
    const fields = (boot.jqlSortFields && boot.jqlSortFields.length)
      ? boot.jqlSortFields
      : JQL_FIELDS
        .filter(function (entry) { return ['text', 'summary', 'description'].indexOf(entry[0]) === -1; })
        .map(function (entry) { return { value: entry[0], label: entry[2] }; });
    return fields.map(function (entry) {
      return jqlSuggestion(entry.value, entry.value, 'Sortierfeld', entry.label);
    });
  }

  function jqlSuggestionsFor(state, field) {
    if (state === 'field') {
      const items = JQL_FIELDS.map(function (entry) {
        return jqlSuggestion(entry[0], entry[0], 'Feld', entry[2]);
      });
      items.push(jqlSuggestion('NOT', 'NOT', 'Schlüsselwort', 'Ausdruck negieren'));
      items.push(jqlSuggestion('ORDER BY', 'ORDER BY', 'Schlüsselwort', 'Sortierung'));
      return items;
    }
    if (state === 'operator') {
      return jqlOperatorsFor(field).map(function (op) {
        return jqlSuggestion(op, op, 'Operator', '', undefined, !/^IS\b/.test(op));
      });
    }
    if (state === 'value') {
      return jqlValuesFor(field);
    }
    if (state === 'after') {
      return [
        jqlSuggestion('AND', 'AND', 'Schlüsselwort', 'Weitere Bedingung'),
        jqlSuggestion('OR', 'OR', 'Schlüsselwort', 'Alternative'),
        jqlSuggestion('ORDER BY', 'ORDER BY', 'Schlüsselwort', 'Sortierung')
      ];
    }
    if (state === 'is') {
      return [
        jqlSuggestion('EMPTY', 'EMPTY', 'Wert', 'Ist leer', undefined, false),
        jqlSuggestion('NOT EMPTY', 'NOT EMPTY', 'Wert', 'Ist nicht leer', undefined, false)
      ];
    }
    if (state === 'isNot') {
      return [jqlSuggestion('EMPTY', 'EMPTY', 'Wert', 'Ist leer', undefined, false)];
    }
    if (state === 'notIn') {
      return [jqlSuggestion('IN', 'IN', 'Operator', 'Liste')];
    }
    if (state === 'inParen') {
      return [jqlSuggestion('(', '(', 'Zeichen', 'Liste öffnen', '')];
    }
    if (state === 'listValue') {
      return jqlValuesFor(field).concat([jqlSuggestion(')', ')', 'Zeichen', 'Liste schließen', undefined, false)]);
    }
    if (state === 'listAfter') {
      return [
        jqlSuggestion(',', ',', 'Zeichen', 'Weiterer Wert'),
        jqlSuggestion(')', ')', 'Zeichen', 'Liste schließen', undefined, false)
      ];
    }
    if (state === 'orderBy') {
      return [jqlSuggestion('BY', 'BY', 'Schlüsselwort', 'Sortierfeld folgt')];
    }
    if (state === 'orderField') {
      return jqlSortFieldItems();
    }
    if (state === 'orderDir') {
      return [
        jqlSuggestion('ASC', 'ASC', 'Richtung', 'Aufsteigend', undefined, false),
        jqlSuggestion('DESC', 'DESC', 'Richtung', 'Absteigend', undefined, false),
        jqlSuggestion(',', ',', 'Zeichen', 'Weiteres Sortierfeld')
      ];
    }
    if (state === 'orderDone') {
      return [jqlSuggestion(',', ',', 'Zeichen', 'Weiteres Sortierfeld')];
    }
    return [];
  }

  function jqlValueComplete(field, raw) {
    const kind = JQL_FIELD_KIND[field] || '';
    const value = String(raw).toLowerCase();
    if (kind === 'text') return true;
    if (kind === 'int') return /^-?\d+$/.test(value);
    if (kind === 'date') {
      return /^(today|yesterday|tomorrow|now|startofweek|endofweek)$/.test(value)
        || /^[+-]\d+[dwm]$/.test(value)
        || /^\d{4}-\d{2}-\d{2}([ t]\d{2}:\d{2}(:\d{2})?)?$/.test(value);
    }
    if (kind === 'priority') {
      return ['low', 'normal', 'high', 'urgent', 'niedrig', 'mittel', 'hoch', 'dringend', 'kritisch'].indexOf(value) !== -1;
    }
    if (kind === 'type') return ['task', 'aufgabe', 'story', 'epic', 'ticket'].indexOf(value) !== -1;
    if (kind === 'user') {
      return ['none', 'niemand', 'nobody', 'empty'].indexOf(value) !== -1
        || boot.users.some(function (user) {
          return String(user.display_name).toLowerCase() === value || String(user.username).toLowerCase() === value;
        });
    }
    if (kind === 'bucket') {
      return /^\d+$/.test(value) || boot.buckets.some(function (bucket) { return String(bucket.name).toLowerCase() === value; });
    }
    if (kind === 'label') {
      return value === 'empty' || /^\d+$/.test(value) || boot.labels.some(function (label) { return String(label.name).toLowerCase() === value; });
    }
    if (kind === 'epic') {
      return ['none', 'empty'].indexOf(value) !== -1 || /^\d+$/.test(value) || boot.epics.some(function (epic) { return String(epic.title).toLowerCase() === value; });
    }
    return false;
  }

  function jqlTokenComplete(token, analysis) {
    if (token.type === 'punct' || token.type === 'op') return true;
    if (token.type === 'string') {
      return token.value.length >= 2 && token.value.charAt(0) === token.value.charAt(token.value.length - 1);
    }
    const value = String(token.value).toLowerCase();
    if (analysis.state === 'field') {
      return Object.prototype.hasOwnProperty.call(JQL_FIELD_KIND, value) || value === 'not' || value === 'order';
    }
    if (analysis.state === 'operator') {
      return value === 'in' || value === 'is' || value === 'not';
    }
    if (analysis.state === 'value' || analysis.state === 'listValue') {
      return jqlValueComplete(analysis.field, token.value);
    }
    if (analysis.state === 'is') return value === 'empty' || value === 'not';
    if (analysis.state === 'isNot') return value === 'empty';
    if (analysis.state === 'notIn') return value === 'in';
    if (analysis.state === 'orderBy') return value === 'by';
    if (analysis.state === 'orderField') {
      return jqlSortFieldItems().some(function (item) { return String(item.match).toLowerCase() === value; });
    }
    if (analysis.state === 'orderDir') return value === 'asc' || value === 'desc';
    return false;
  }

  function attachJqlAutocomplete(textarea) {
    if (!textarea || textarea.dataset.jqlAc === '1') return;
    textarea.dataset.jqlAc = '1';

    const host = textarea.closest('dialog') || document.body;
    const list = document.createElement('div');
    list.className = 'jql-ac';
    list.setAttribute('role', 'listbox');
    list.hidden = true;
    host.appendChild(list);

    let suggestions = [];
    let activeIndex = 0;
    let replaceStart = 0;
    let replaceEnd = 0;

    function hide() {
      list.hidden = true;
      list.innerHTML = '';
      suggestions = [];
      activeIndex = 0;
    }

    function position() {
      if (list.hidden) return;
      const rect = textarea.getBoundingClientRect();
      if (rect.width === 0 && rect.height === 0) {
        hide();
        return;
      }
      const width = Math.min(Math.max(rect.width, 280), Math.max(window.innerWidth - 24, 280));
      list.style.width = width + 'px';

      const hostRect = host === document.body ? null : host.getBoundingClientRect();
      const spaceBelow = hostRect
        ? hostRect.bottom - rect.bottom - 64
        : window.innerHeight - rect.bottom;
      const spaceAbove = hostRect
        ? rect.top - hostRect.top - 8
        : rect.top - 8;
      const desired = Math.min(list.scrollHeight || 240, 240);
      const openUp = desired > spaceBelow && spaceAbove > spaceBelow;
      const available = Math.max(96, openUp ? spaceAbove : spaceBelow);
      list.style.maxHeight = Math.min(240, available) + 'px';
      const listHeight = Math.min(list.offsetHeight || desired, 240);

      let left;
      let top;
      if (hostRect) {
        left = rect.left - hostRect.left;
        top = openUp ? rect.top - hostRect.top - listHeight - 4 : rect.bottom - hostRect.top + 4;
      } else {
        left = rect.left + window.scrollX;
        top = (openUp ? rect.top - listHeight - 4 : rect.bottom + 4) + window.scrollY;
      }
      list.style.left = Math.max(0, left) + 'px';
      list.style.top = Math.max(0, top) + 'px';
    }

    function setActive(index) {
      if (!suggestions.length) return;
      activeIndex = (index + suggestions.length) % suggestions.length;
      Array.prototype.forEach.call(list.children, function (item, itemIndex) {
        item.classList.toggle('active', itemIndex === activeIndex);
      });
      const active = list.children[activeIndex];
      if (active) {
        const top = active.offsetTop;
        const bottom = top + active.offsetHeight;
        if (top < list.scrollTop) list.scrollTop = top;
        else if (bottom > list.scrollTop + list.clientHeight) list.scrollTop = bottom - list.clientHeight;
      }
    }

    function render() {
      list.innerHTML = '';
      suggestions.forEach(function (item, index) {
        const row = document.createElement('div');
        row.className = 'jql-ac-item' + (index === activeIndex ? ' active' : '');
        row.setAttribute('role', 'option');
        row.innerHTML = '<span class="jql-ac-main">' + esc(item.insert) + '</span>'
          + (item.hint ? '<span class="jql-ac-hint">' + esc(item.hint) + '</span>' : '')
          + '<span class="jql-ac-kind">' + esc(item.kind) + '</span>';
        row.addEventListener('mousedown', function (event) { event.preventDefault(); });
        row.addEventListener('click', function () { accept(index); });
        list.appendChild(row);
      });
      list.hidden = false;
      list.scrollTop = 0;
      position();
    }

    function prepare() {
      const caret = textarea.selectionStart;
      const text = textarea.value;
      const prefix = text.slice(0, caret);
      const tokens = jqlTokenize(prefix);

      let currentIndex = -1;
      for (let i = 0; i < tokens.length; i++) {
        if (caret >= tokens[i].start && caret <= tokens[i].end) {
          currentIndex = i;
          break;
        }
      }

      let current = currentIndex >= 0 ? tokens[currentIndex] : null;
      let contextTokens = currentIndex >= 0
        ? tokens.slice(0, currentIndex)
        : tokens.filter(function (token) { return token.end <= caret; });
      let start = current ? current.start : caret;
      let end = current ? current.end : caret;
      let typed = '';

      if (current) {
        if (current.type === 'string') {
          let contentEnd = caret - current.start;
          const closed = current.value.length >= 2 && current.value.charAt(0) === current.value.charAt(current.value.length - 1);
          if (closed && caret >= current.end) contentEnd = current.value.length - 1;
          typed = current.value.slice(1, Math.max(1, contentEnd));
        } else {
          typed = current.value.slice(0, Math.max(0, caret - current.start));
        }
      }

      let analysis = jqlAnalyze(contextTokens);

      if (current && currentIndex === tokens.length - 1 && current.end <= caret && jqlTokenComplete(current, analysis)) {
        contextTokens = tokens.slice(0, currentIndex + 1);
        analysis = jqlAnalyze(contextTokens);
        current = null;
        start = caret;
        end = caret;
        typed = '';
      }

      const needle = typed.toLowerCase().replace(/^["']/, '');
      const items = jqlSuggestionsFor(analysis.state, analysis.field).filter(function (item) {
        const hay = String(item.match || item.insert).toLowerCase();
        return needle === '' || hay.indexOf(needle) === 0;
      });

      return { items: items, start: start, end: end, state: analysis.state };
    }

    function update(force) {
      const prepared = prepare();
      const quietStates = ['after', 'listAfter', 'orderDone'];
      if (force !== true && quietStates.indexOf(prepared.state) !== -1) {
        hide();
        return;
      }
      suggestions = prepared.items.slice(0, 14);
      replaceStart = prepared.start;
      replaceEnd = prepared.end;
      activeIndex = 0;
      if (!suggestions.length) {
        hide();
        return;
      }
      render();
    }

    function accept(index) {
      const item = suggestions[index];
      if (!item) return;
      const insert = item.insert + item.after;
      const chain = item.chain;
      textarea.setRangeText(insert, replaceStart, replaceEnd, 'end');
      hide();
      if (chain) update();
    }

    textarea.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (list.hidden) update(true);
        else setActive(activeIndex + 1);
      } else if (event.key === 'ArrowUp') {
        if (!list.hidden) {
          event.preventDefault();
          setActive(activeIndex - 1);
        }
      } else if (event.key === 'Enter' || event.key === 'Tab') {
        if (!list.hidden && suggestions.length) {
          event.preventDefault();
          accept(activeIndex);
        }
      } else if (event.key === 'Escape') {
        if (!list.hidden) {
          event.preventDefault();
          hide();
        }
      } else if (event.key === ' ' && (event.ctrlKey || event.metaKey)) {
        event.preventDefault();
        update(true);
      }
    });

    textarea.addEventListener('input', update);
    textarea.addEventListener('click', update);
    textarea.addEventListener('focus', function () {
      window.setTimeout(update, 0);
    });
    textarea.addEventListener('blur', function () {
      window.setTimeout(hide, 150);
    });

    document.addEventListener('pointerdown', function (event) {
      if (!list.hidden && event.target !== textarea && !list.contains(event.target)) {
        hide();
      }
    }, true);

    if (host !== document.body) {
      host.addEventListener('close', hide);
    }

    document.addEventListener('scroll', function () {
      if (!list.hidden) position();
    }, true);
    window.addEventListener('resize', function () {
      if (!list.hidden) position();
    });
  }

  function initials(name) {
    const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    const out = parts.slice(0, 2).map(function (part) { return part.charAt(0); }).join('');
    return (out || '?').toUpperCase();
  }

  /* Kleines Bild mit Initialen; ohne Namen steht es für „niemand“ */
  function avatarHTML(name, color) {
    return name
      ? '<span class="avatar sm" style="--c:' + esc(color || '#8a8886') + '">' + esc(initials(name)) + '</span>'
      : '<span class="avatar sm empty">–</span>';
  }

  /* Vergleichen ohne Akzente und Großschreibung */
  function foldText(value) {
    return String(value).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  }

  function isoDay(date) {
    return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
  }

  function addDays(iso, days) {
    const date = new Date(iso + 'T12:00:00');
    date.setDate(date.getDate() + days);
    return isoDay(date);
  }

  function daysBetween(from, to) {
    return Math.round((new Date(to + 'T12:00:00') - new Date(from + 'T12:00:00')) / 86400000);
  }

  /* Datum in n Tagen ab heute als 2026-12-24 */
  function dayFromNow(days) {
    return addDays(isoDay(new Date()), days);
  }

  /* „Fr, 25.12.“, in anderen Jahren mit Jahreszahl */
  function dayLabel(iso) {
    const date = new Date(iso + 'T12:00:00');
    const parts = iso.split('-');
    return ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'][date.getDay()] + ', ' + parts[2] + '.' + parts[1] + '.' +
      (date.getFullYear() === new Date().getFullYear() ? '' : parts[0]);
  }

  function rangeLabel(from, to) {
    return dayLabel(from) + (to === from ? '' : ' – ' + dayLabel(to));
  }

  function daysToMonday() {
    return (8 - new Date().getDay()) % 7 || 7;
  }

  function fmtDateTime(value) {
    if (!value) return '';
    const date = new Date(String(value).replace(' ', 'T'));
    if (isNaN(date.getTime())) return String(value);
    const pad = function (n) { return String(n).padStart(2, '0'); };
    return pad(date.getDate()) + '.' + pad(date.getMonth() + 1) + '.' + date.getFullYear() + ', ' + pad(date.getHours()) + ':' + pad(date.getMinutes());
  }

  function scoreClassText(score) {
    if (score === null || score === undefined) return '';
    if (score >= 70) return 'score-high';
    if (score >= 40) return 'score-mid';
    return 'score-low';
  }

  function fmtRating(value) {
    if (value === null || value === undefined) return '–';
    return String(value).replace('.', ',');
  }

  /* Jede Abfrage nennt ihr Projekt: In einem anderen Tab kann längst ein anderes offen sein */
  function apiUrl(action, projectId) {
    const project = projectId || boot.project_id;
    return 'api.php?action=' + encodeURIComponent(action) + (project ? '&project=' + project : '');
  }

  async function api(action, data, projectId) {
    const res = await fetch(apiUrl(action, projectId), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify(data || {})
    });
    let out = null;
    try { out = await res.json(); } catch (e) { out = null; }
    if (!res.ok || !out || !out.ok) {
      const err = new Error((out && out.error) || 'Der Server hat nicht geantwortet.');
      err.code = out && out.code;
      err.data = out;
      throw err;
    }
    return out;
  }

  /* ---------------- Anderes Projekt, gleiche Seite ----------------
     Spalten, Personen, Labels … in boot gelten immer für ein Projekt. Wer eine Aufgabe aus einem anderen öffnet
     oder dort eine anlegt, holt sie sich mit enterProject und stellt danach den Stand davor wieder her. */

  function projectContext() {
    const context = {};
    ['project_id', 'projectCode', 'project_admin', 'users', 'buckets', 'labels', 'epics', 'ticketNumbers'].forEach(function (key) { context[key] = boot[key]; });
    return context;
  }

  /* null, wenn es das Projekt ist, das schon gilt */
  async function loadProject(id) {
    return Number(id) && Number(id) !== boot.project_id ? (await api('project.meta', {}, Number(id))).project : null;
  }

  async function enterProject(id) {
    Object.assign(boot, await loadProject(id));
  }

  /* action = { label, run } setzt einen Knopf in die Meldung, etwa „Rückgängig“ */
  function toast(text, type, action) { // „busy“ bleibt stehen, bis der Aufrufer sie wegnimmt
    const box = $('#toasts');
    if (!box) return null;
    const el = document.createElement('div');
    el.className = 'toast ' + (type || 'ok');
    el.textContent = text;
    let timer = 0;
    const hide = function () {
      window.clearTimeout(timer);
      el.classList.add('hide');
      window.setTimeout(function () { el.remove(); }, 260);
    };
    const wait = function () {
      window.clearTimeout(timer);
      if (type !== 'busy') timer = window.setTimeout(hide, action ? 8000 : 3600);
    };
    if (action) {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'toast-action';
      button.textContent = action.label;
      button.addEventListener('click', function () { hide(); action.run(); });
      el.appendChild(button);
    }
    el.addEventListener('pointerenter', function () { window.clearTimeout(timer); });
    el.addEventListener('pointerleave', wait);
    box.appendChild(el);
    if (modalOpen() && box.showPopover) {
      // Über das offene Fenster heben, sonst liegt die Meldung hinter dessen Schleier
      box.popover = 'manual';
      if (box.matches(':popover-open')) box.hidePopover();
      box.showPopover();
    }
    wait();
    return { hide: hide };
  }

  /* Zahlen in Seitenleiste, Handy-Leiste und Briefkasten */
  function setCounts(nav) {
    const counts = { today: nav.today, unread: nav.unread };
    Object.keys(nav.projects).forEach(function (id) { counts['project-' + id] = nav.projects[id]; });
    $$('[data-count]').forEach(function (el) {
      const count = counts[el.dataset.count];
      if (count === undefined) return;
      el.hidden = !count;
      el.textContent = count > 99 && !el.matches('.nav-count') ? '99+' : count;
    });
    $$('[data-notes-read]').forEach(function (button) { button.hidden = !nav.unread; });
  }

  function tasks(count) {
    return count + (Number(count) === 1 ? ' Aufgabe' : ' Aufgaben');
  }

  /* Meldung zeigen, nachdem die Seite neu geladen hat */
  function toastAfterReload(text, link) {
    try { sessionStorage.setItem('kanban-toast', JSON.stringify([text, link || ''])); } catch (e) { /* dann eben ohne */ }
  }

  /* „Öffnen“ in einer Meldung */
  function openLink(href) {
    return { label: 'Öffnen', run: function () { window.location.href = href; } };
  }
  try {
    const late = sessionStorage.getItem('kanban-toast');
    if (late) {
      sessionStorage.removeItem('kanban-toast');
      const [text, link] = JSON.parse(late);
      toast(text, 'ok', link ? openLink(link) : null);
    }
  } catch (e) { /* ohne Speicher keine Meldung */ }

  async function copyText(text, done) {
    let ok = false;
    try { await navigator.clipboard.writeText(text); ok = true; } catch (e) { ok = false; }
    if (!ok) {
      const area = document.createElement('textarea');
      area.className = 'sr-only';
      area.value = text;
      (document.querySelector('dialog[open]') || document.body).appendChild(area);
      area.select();
      try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
      area.remove();
    }
    if (ok) toast(done || 'Kopiert'); else window.prompt('Zum Kopieren Strg+C drücken', text);
  }

  /* Ein Fenster, das den Rest der Seite sperrt (die Aufgabenleiste zählt nicht) */
  function modalOpen() {
    return !!document.querySelector('dialog[open]:not(.is-panel)');
  }

  function askConfirm(title, text, label, tone) {
    return new Promise(function (resolve) {
      const dialog = $('#confirmDialog');
      if (!dialog) { resolve(window.confirm(text)); return; }
      $('#confirmTitle').textContent = title;
      $('#confirmText').textContent = text;
      const yes = $('#confirmYes');
      yes.className = 'btn ' + (tone === 'primary' ? 'primary' : 'danger');
      yes.textContent = label || 'Löschen';
      dialog.returnValue = '';
      const onClose = function () {
        dialog.removeEventListener('close', onClose);
        resolve(dialog.returnValue === 'yes');
      };
      dialog.addEventListener('close', onClose);
      dialog.showModal();
      window.setTimeout(function () { yes.focus(); }, 30);
    });
  }

  /* false, wenn die Spalte damit zu voll wird und die Person es lieber lässt */
  async function wipAllows(name, tasks, limit) {
    return !(limit > 0 && tasks > limit) || askConfirm(
      'WIP-Limit überschreiten?',
      'In „' + name + '“ sind dann ' + tasks + ' von ' + limit + ' Aufgaben. Trotzdem verschieben?',
      'Trotzdem verschieben'
    );
  }

  /* ---------------- Auswahlmenü an einem Knopf ----------------
     Einträge tragen data-pick; ein Feld data-pop-filter engt sie beim Tippen ein. Einträge mit aria-checked lassen sich
     einzeln anhaken, die Auswahl gilt, sobald das Menü zugeht.
     Nach dem Schließen geht es am Knopf weiter oder in dem Feld, das als back angegeben ist. */

  let popMenu = null;

  function closePop(refocus) {
    if (!popMenu) return;
    const menu = popMenu;
    const back = menu.back || menu.anchor;
    popMenu = null;
    menu.el.remove();
    menu.anchor.setAttribute('aria-expanded', 'false');
    if (refocus && back.isConnected) back.focus({ preventScroll: true });
    if (menu.changed) menu.pick($$('[aria-checked="true"]', menu.el).map(function (item) { return Number(item.dataset.pick); }));
    if (pagePending) refreshPageSoon();
  }

  function openPop(anchor, html, onPick, back) {
    const same = popMenu && popMenu.anchor === anchor;
    closePop(false);
    if (same) return;
    const el = document.createElement('div');
    el.className = 'pop-menu';
    el.innerHTML = html;
    (anchor.closest('dialog') || document.body).appendChild(el);
    popMenu = { el: el, anchor: anchor, pick: onPick, back: back };
    anchor.setAttribute('aria-expanded', 'true');
    const box = anchor.getBoundingClientRect();
    const below = box.bottom + 6;
    const top = below + el.offsetHeight > window.innerHeight - 8 ? box.top - el.offsetHeight - 6 : below;
    el.style.left = Math.max(8, Math.min(window.innerWidth - el.offsetWidth - 8, box.right - el.offsetWidth)) + 'px';
    el.style.top = Math.max(8, Math.min(window.innerHeight - el.offsetHeight - 8, top)) + 'px';
    const first = el.querySelector('[data-pop-filter]') || popItems()[0];
    if (first) first.focus({ preventScroll: true });
  }

  function popItems() {
    return popMenu ? $$('[data-pick]', popMenu.el).filter(function (item) { return !item.hidden && !item.disabled; }) : [];
  }

  function pickPop(value) {
    const pick = popMenu.pick;
    closePop(true);
    pick(value);
  }

  document.addEventListener('click', function (event) {
    const item = popMenu && event.target.closest('.pop-menu [data-pick]');
    if (item && item.hasAttribute('aria-checked')) {
      item.setAttribute('aria-checked', String(item.getAttribute('aria-checked') !== 'true'));
      popMenu.changed = true;
    } else if (item) {
      pickPop(item.dataset.pick);
    }
  });
  document.addEventListener('change', function (event) {
    // Beim Tippen eines Jahres entstehen Zwischenstände wie 0002
    if (popMenu && event.target.matches('.pop-menu [data-pick-date]') && event.target.value >= '2000') pickPop(event.target.value);
  });
  document.addEventListener('input', function (event) {
    if (!popMenu || !event.target.matches('[data-pop-filter]')) return;
    const query = foldText(event.target.value.trim());
    $$('[data-pick]', popMenu.el).forEach(function (item) { item.hidden = foldText(item.textContent).indexOf(query) === -1; });
  });
  document.addEventListener('keydown', function (event) {
    if (!popMenu) return;
    if (event.key === 'Escape') {
      event.preventDefault();
      closePop(true);
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      const items = popItems();
      if (!items.length || event.target.matches('[data-pick-date]')) return;
      const at = items.indexOf(document.activeElement);
      const next = items[event.key === 'ArrowDown' ? (at + 1) % items.length : (at <= 0 ? items.length : at) - 1];
      event.preventDefault();
      if (next) next.focus();
    } else if (event.key === 'Enter' && event.target.matches('[data-pop-filter]')) {
      event.preventDefault();
      if (popItems()[0]) popItems()[0].click();
    }
  });
  document.addEventListener('pointerdown', function (event) {
    if (popMenu && !popMenu.el.contains(event.target) && !popMenu.anchor.contains(event.target)) closePop(false);
  }, true);
  document.addEventListener('scroll', function (event) {
    // nur wenn der Knopf dazu mitrollt; beim Öffnen einer Aufgabe rollt daneben noch das Board
    if (popMenu && event.target.contains(popMenu.anchor)) closePop(false);
  }, true);
  window.addEventListener('resize', function () { closePop(false); });

  function renderSwatches(container, colorInput) {
    container.innerHTML = palette.map(function (color) {
      const selected = color.toLowerCase() === String(colorInput.value).toLowerCase() ? ' selected' : '';
      return '<button type="button" class="swatch' + selected + '" data-color="' + color + '" style="--c:' + color + '"></button>';
    }).join('');
    container.onclick = function (event) {
      const btn = event.target.closest('[data-color]');
      if (!btn) return;
      colorInput.value = btn.dataset.color;
      $$('.swatch', container).forEach(function (swatch) { swatch.classList.toggle('selected', swatch === btn); });
    };
    colorInput.oninput = function () {
      $$('.swatch', container).forEach(function (swatch) {
        swatch.classList.toggle('selected', swatch.dataset.color.toLowerCase() === String(colorInput.value).toLowerCase());
      });
    };
  }

  /* ---------------- Ticket-Dialog ---------------- */

  let dirtyTicket = false;     // geändert: Seiten, die nicht nachziehen, laden beim Schließen neu
  let ticketTab = 'comments';
  let currentTicketId = null;
  let ticketFiles = []; // Dateien der offenen Aufgabe, neueste zuerst
  let ticketRun = 0;           // nur die zuletzt angeklickte Aufgabe wird gezeigt
  let ticketFrom = null;       // Projekt der Seite, solange eine Aufgabe aus einem anderen offen ist
  let ticketListeners = new AbortController(); // gelten bis zur nächsten Anzeige
  let pageUrl = pageAddress(); // Adresse der Seite dahinter, am Board mit den aktuellen Filtern
  let liveTicketEventId = 0;
  let sketchFromCard = false;
  let sketchAllowClose = false;

  function checklistHTML(item) {
    let meta = '';
    if (item.done) {
      meta = item.done_by_name
        ? '✓ von ' + esc(item.done_by_name) + (item.done_at_label ? ' · ' + esc(item.done_at_label) : '')
        : '✓ erledigt';
    }
    return '<li class="cl-item' + (item.done ? ' done' : '') + '" data-id="' + item.id + '">' +
      '<div class="cl-main">' +
        '<label><input type="checkbox"' + (item.done ? ' checked' : '') + '><span class="cl-text">' + esc(item.text) + '</span></label>' +
        '<span class="cl-done-meta"' + (meta ? '' : ' hidden') + '>' + meta + '</span>' +
      '</div>' +
      '<button type="button" class="icon-btn cl-to-ticket" data-cl-to-ticket title="In eigene Aufgabe umwandeln" aria-label="In eigene Aufgabe umwandeln">' + ICON.toTask + '</button>' +
      '<button type="button" class="icon-btn" data-cl-delete title="Entfernen">' + ICON.x + '</button>' +
      '</li>';
  }

  const COMMENT_EMOJIS = ['👍', '❤️', '😄', '🎉', '😮', '😢', '🚀', '👀', '✅', '🔥'];

  function reactionsHTML(reactions, commentId) {
    const chips = (reactions || []).map(function (r) {
      return '<button type="button" class="react-chip' + (r.mine ? ' mine' : '') + '" data-react="' + commentId + '" data-emoji="' + esc(r.emoji) + '" title="' + (r.mine ? 'Reaktion entfernen' : 'Reagieren') + '">' + esc(r.emoji) + '<span>' + r.count + '</span></button>';
    }).join('');
    const picks = COMMENT_EMOJIS.map(function (e) {
      return '<button type="button" data-react-pick="' + commentId + '" data-emoji="' + esc(e) + '">' + esc(e) + '</button>';
    }).join('');
    return '<div class="comment-reactions">' + chips +
      '<button type="button" class="react-add" data-react-picker-toggle title="Reaktion hinzufügen" aria-label="Reaktion hinzufügen">☺+</button>' +
      '<span class="react-picker" data-react-picker hidden>' + picks + '</span></div>';
  }

  function updateCommentReactions(commentId, reactions) {
    const node = document.querySelector('#comments .comment[data-id="' + Number(commentId) + '"]');
    if (!node) return;
    const box = node.querySelector('.comment-reactions');
    if (box) box.outerHTML = reactionsHTML(reactions, commentId);
  }

  function commentHTML(comment, rootId) {
    if (comment.deleted) {
      return '<div class="comment comment-deleted" data-id="' + comment.id + '" data-root="' + comment.id + '"><p class="muted">Kommentar gelöscht</p></div>';
    }
    const canDelete = me && (comment.user_id === me.id || me.is_admin || boot.project_admin);
    const name = comment.display_name || 'Gelöschter Nutzer';
    const canEdit = me && comment.user_id === me.id && !comment.channel;
    const body = comment.html ? comment.html : '<p>' + esc(comment.text).replace(/\n/g, '<br>') + '</p>';
    const root = rootId || comment.id;
    const cls = 'comment' + (comment.parent_id ? ' reply' : '') + (comment.channel ? ' outside' : '');
    return '<div class="' + cls + '" data-id="' + comment.id + '" data-root="' + root + '">' +
      avatarHTML(name, comment.color) +
      '<div class="comment-body">' +
        '<div class="comment-head"><strong>' + esc(name) + '</strong>' +
          (comment.channel ? '<span class="comment-channel">' + esc(comment.channel_label) + '</span>' : '') + '<time>' + esc(comment.ago || '') + '</time>' +
          (comment.edited_at ? '<span class="comment-edited" title="Bearbeitet am ' + esc(fmtDateTime(comment.edited_at)) + '">bearbeitet</span>' : '') + '</div>' +
        '<div class="comment-text md">' + body + '</div>' +
        reactionsHTML(comment.reactions, comment.id) +
        formatBarHTML(true) + '<textarea class="comment-edit-area" hidden maxlength="5000"></textarea>' +
        '<div class="comment-edit-actions" hidden><button type="button" class="btn small ghost" data-comment-cancel>Abbrechen</button><button type="button" class="btn small primary" data-comment-save>Speichern</button></div>' +
        '<form class="comment-reply-form" data-reply-form hidden>' +
          formatBarHTML(true) + '<textarea name="text" rows="2" maxlength="5000" placeholder="Antworten … (@name erwähnt)" required></textarea>' +
          '<div class="comment-reply-actions"><button type="button" class="btn small ghost" data-reply-cancel>Abbrechen</button><button type="submit" class="btn small primary">Antworten</button></div>' +
        '</form>' +
      '</div>' +
      '<div class="comment-tools">' +
        '<button type="button" class="icon-btn" data-comment-reply title="Antworten" aria-label="Antworten">↩</button>' +
        (canEdit ? '<button type="button" class="icon-btn" data-comment-edit title="Kommentar bearbeiten">' + ICON.pen + '</button>' : '') +
        (canDelete ? '<button type="button" class="icon-btn" data-comment-delete title="Kommentar löschen">' + ICON.x + '</button>' : '') +
      '</div>' +
      '</div>';
  }

  function commentsTreeHTML(comments) {
    const roots = comments.filter(function (c) { return !c.parent_id; });
    const byParent = {};
    comments.forEach(function (c) {
      if (!c.parent_id) return;
      (byParent[c.parent_id] = byParent[c.parent_id] || []).push(c);
    });
    return roots.map(function (c) {
      const replies = byParent[c.id] || [];
      return '<div class="comment-thread">' + commentHTML(c) +
        '<div class="comment-replies"' + (replies.length ? '' : ' hidden') + '>' +
        replies.map(function (r) { return commentHTML(r, c.id); }).join('') + '</div></div>';
    }).join('');
  }

  function wikiLinkHTML(link) {
    return '<div class="wiki-link" data-wiki-link="' + link.id + '">' +
      '<a href="' + esc(link.url) + '" target="_blank" rel="noopener">' + esc(link.title || link.url) + '</a>' +
      '<button type="button" class="icon-btn" data-wiki-remove="' + link.id + '" title="Verknüpfung entfernen">' + ICON.x + '</button>' +
      '</div>';
  }

  function refreshChecklist() {
    const list = $('#checklist');
    const items = $$('.cl-item', list);
    const done = items.filter(function (li) { return $('input', li).checked; }).length;
    const bar = $('#clProgressBar');
    $('#clProgressText').textContent = done + '/' + items.length;
    bar.style.width = (items.length ? Math.round(done / items.length * 100) : 0) + '%';
    bar.parentNode.hidden = !items.length;

    // Erledigtes ist eingeklappt; frisch Abgehaktes bleibt stehen, bis die Aufgabe neu geöffnet wird
    const fold = $('#clFold');
    const open = fold.getAttribute('aria-expanded') === 'true';
    const old = $$('.cl-item.done:not(.fresh)', list).length;
    fold.hidden = old < 2;
    fold.textContent = open ? 'Erledigte Punkte ausblenden' : old + ' erledigte Punkte anzeigen';
    list.classList.toggle('hide-done', old > 1 && !open);
  }

  /* Aufgabe aus einer Adresse wie /WEB-9 oder ?ticket=9, nur im aktuellen Projekt */
  function ticketIdFromUrl(url) {
    const param = url.searchParams.get('ticket') || '';
    if (/^\d+$/.test(param)) return Number(param);
    const match = (param || url.pathname.replace(/\/$/, '')).match(/(?:^|\/)([A-Za-z][A-Za-z0-9]{1,7})-(\d+)$/);
    if (!match || match[1].toUpperCase() !== String(boot.projectCode || '').toUpperCase()) return 0;
    const numbers = boot.ticketNumbers || {};
    return Number(Object.keys(numbers).find(function (id) { return Number(numbers[id]) === Number(match[2]); }) || 0);
  }

  /* Adresse der Seite ohne die offene Aufgabe; Projektseiten nennen immer ihr Projekt */
  function pageAddress() {
    const url = new URL(window.location.href);
    if (/\/[A-Za-z][A-Za-z0-9]{1,7}-\d+\/?$/.test(url.pathname)) {
      return new URL(projectUrl('board'), url.origin + (boot.basePath || '') + '/').href;
    }
    ['ticket', 'lanes', 'note', 'new'].forEach(function (name) { url.searchParams.delete(name); });
    if ($('.tabs') && !url.searchParams.get('project')) url.searchParams.set('project', boot.projectCode);
    return url.href;
  }

  /* Am großen Bildschirm liegt eine Aufgabe als Leiste neben Board, „Mein Tag“ und Briefkasten, sonst als Fenster davor */
  const PANEL_SCREEN = '(min-width: 1100px)';
  const panelPage = !!$('#board, [data-panel-page]');

  function ticketAsPanel() {
    let view = '';
    try { view = localStorage.getItem('kanban-ticket-view'); } catch (e) { /* dann der Standard */ }
    return panelPage && view !== 'window' && window.matchMedia(PANEL_SCREEN).matches;
  }

  function showTicketDialog() {
    const dialog = $('#ticketDialog');
    const panel = ticketAsPanel();
    if (dialog.open && dialog.classList.contains('is-panel') === panel) return;
    if (dialog.open) dialog.close(); // gleich in der anderen Form wieder auf
    dialog.classList.toggle('is-panel', panel);
    if (panel) holdColumns(); else document.body.classList.remove('panel-open');
    if (panel) dialog.show(); else dialog.showModal();
  }

  /* Spalten behalten neben der Leiste ihre Breite, sonst rutscht das Board beim Öffnen */
  function holdColumns() {
    document.body.classList.remove('panel-open');
    const column = $('.column', boardEl);
    if (column) boardEl.style.setProperty('--col-width', column.getBoundingClientRect().width + 'px');
    document.body.classList.add('panel-open');
  }

  /* Karte oder Zeile der offenen Aufgabe hervorheben, am Board ↑ und ↓ passend schalten */
  function markOpenCard(id) {
    $$('[data-task], [data-note-ticket], tr[data-id]').forEach(function (row) {
      row.classList.toggle('is-open', Number(row.dataset.task || row.dataset.noteTicket || row.dataset.id) === id);
    });
    if (!boardEl) return;
    const cards = visibleCards(boardEl);
    const at = cards.findIndex(function (card) { return Number(card.dataset.id) === id; });
    $$('.card.is-open', boardEl).forEach(function (card) { card.classList.remove('is-open'); });
    if (at !== -1) cards[at].classList.add('is-open');
    $$('[data-ticket-step]').forEach(function (button) {
      button.disabled = at === -1 || !cards[at + Number(button.dataset.ticketStep)];
    });
  }

  function stepTicket(step) {
    const cards = visibleCards(boardEl);
    const next = cards[cards.findIndex(function (card) { return card.classList.contains('is-open'); }) + step];
    if (next) openTicket(next.dataset.id);
  }

  /* inside: aus einer offenen Aufgabe heraus, dann führt Zurück im Browser wieder zu ihr.
     projectId: Projekt der Aufgabe, wenn es ein anderes sein kann als das der Seite. */
  async function openTicket(id, inside, projectId) {
    const dialog = $('#ticketDialog');
    id = Number(id);
    if (!dialog || (dialog.open && id === currentTicketId) || !(await leaveTicket())) return;
    const run = ++ticketRun;
    markOpenCard(id); // sofort zeigen, die Aufgabe folgt
    try {
      const project = await loadProject(projectId);
      const data = await api('ticket.get', { id: id, seen: true }, Number(projectId));
      if (run !== ticketRun) return;
      if (project) {
        ticketFrom = ticketFrom || projectContext();
        Object.assign(boot, project);
      }
      const step = dialog.contains(document.activeElement) ? document.activeElement.dataset.ticketStep : '';
      rememberTicketKey(id, data.ticket.key);
      renderTicket(data);
      showTicketDialog();
      $$('.auto-height', dialog).forEach(growField);
      const shown = (window.history.state || {}).ticket || ticketIdFromUrl(new URL(window.location.href));
      if (shown !== id) window.history[shown && !inside ? 'replaceState' : 'pushState'](ticketState(id), '', ticketShortPath(id));
      markOpenCard(id);
      ticketSeen(id, data.nav);
      rememberTicket(data.ticket);
      if (dialog.classList.contains('is-panel') && $('.card.is-open', boardEl)) {
        $('.card.is-open', boardEl).scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
      }
      if (step) $('[data-ticket-step="' + step + '"]').focus();
    } catch (err) {
      if (run !== ticketRun) return;
      markOpenCard(currentTicketId);
      toast(err.message, 'error');
    }
  }

  function ticketState(id) {
    return { ticket: id, project: boot.project_id };
  }

  /* Fragt nach, wenn an der Beschreibung noch etwas ungespeichert ist */
  async function leaveTicket() {
    const area = $('#tSummary');
    if (!area || $('#summaryEditor').hidden || area.value === area.dataset.saved) return true;
    return askConfirm('Änderungen verwerfen?', 'Die Beschreibung von ' + ticketKey(currentTicketId) + ' ist noch nicht gespeichert.', 'Verwerfen');
  }

  async function closeTicket() {
    if (!(await leaveTicket())) return false;
    $('#ticketDialog').close();
    return true;
  }

  /* Nach jeder gespeicherten Änderung: Board und „Mein Tag“ ziehen gleich nach, andere Seiten beim Schließen */
  function ticketChanged() {
    dirtyTicket = true;
    if (boardEl) refreshBoardSoon(); else if (softPage) refreshPageSoon();
  }

  /* Neu laden, ohne Scrollstelle und angefangene Beschreibung zu verlieren */
  async function reloadTicket(id) {
    const data = await api('ticket.get', { id: id, seen: true });
    if (id !== currentTicketId) return;
    ticketSeen(id, data.nav);
    const text = $('#summaryEditor').hidden ? null : $('#tSummary').value;
    const top = $('#ticketBody .ticket-grid').scrollTop;
    renderTicket(data);
    if (text !== null) editSummary(text);
    $$('#ticketBody .auto-height').forEach(growField);
    $('#ticketBody .ticket-grid').scrollTop = top;
    markOpenCard(id);
  }

  /* Karte am Board gezogen oder geändert: die offene Aufgabe zeigt es auch, außer es tippt gerade jemand */
  function syncOpenTicket() {
    const card = $('.card.is-open', boardEl);
    const field = document.activeElement;
    if (!card || Number(card.dataset.id) !== currentTicketId) return;
    if (field && field.matches('#ticketBody textarea, #ticketBody input:not([type="checkbox"])')) return;
    const items = $$('#checklist .cl-item');
    const shown = [$('#tBucket').value, $('#tAssignee').value || 0, $('#tPriority').value, $('#tDue').value, items.length, items.filter(function (li) { return $('input', li).checked; }).length];
    const now = [card.dataset.bucket, card.dataset.who, card.dataset.prio, card.dataset.due, card.dataset.clTotal, card.dataset.clDone];
    if (shown.join('|') !== now.join('|')) reloadTicket(currentTicketId).catch(function () { /* nächstes Mal */ });
  }

  /* Beschreibung bearbeiten; text ist ein Stand, der ein Neuladen überlebt hat */
  function editSummary(text) {
    const area = $('#tSummary');
    area.dataset.saved = area.value;
    if (text !== undefined) area.value = text;
    $('#summaryEditor').hidden = false;
    $('#summaryPreview').hidden = true;
  }

  /* Textfeld wächst mit dem Inhalt, in Browsern ohne field-sizing von Hand */
  function growField(area) {
    if (CSS.supports('field-sizing', 'content')) return;
    area.style.height = 'auto';
    area.style.height = area.scrollHeight + 2 + 'px';
  }

  /* Angefangene Kommentare bleiben je Aufgabe stehen, bis sie gesendet sind oder der Tab zugeht */
  function commentDraft(id, text) {
    const key = 'kanban-draft-' + me.id + '-' + id;
    try {
      if (text === undefined) return sessionStorage.getItem(key) || '';
      if (text) sessionStorage.setItem(key, text); else sessionStorage.removeItem(key);
    } catch (e) { /* ohne Speicher kein Entwurf */ }
    return '';
  }

  function epicChildRowHTML(child) {
    const assignee = child.assignee_name
      ? '<span class="epic-assignee" title="' + esc(child.assignee_name) + '">' + avatarHTML(child.assignee_name, child.assignee_color) + '<span>' + esc(child.assignee_name) + '</span></span>'
      : '<span class="muted">—</span>';
    return '<tr data-epic-child="' + child.id + '">' +
      '<td class="epic-id">' + esc(child.key || ticketKey(child.id)) + '</td>' +
      '<td><a class="epic-child-link" href="' + esc(ticketShortPathForKey(child.key || ticketKey(child.id))) + '">' + esc(child.title) + '</a></td>' +
      '<td><span class="status-pill" style="--c:' + esc(child.bucket_color) + '">' + esc(child.bucket_name) + '</span></td>' +
      '<td>' + assignee + '</td>' +
      '<td><input type="date" class="epic-due" data-child-due="' + child.id + '" value="' + esc(child.due_date || '') + '"></td>' +
      '</tr>';
  }

  function epicPanelHTML(ticket, children, buckets) {
    const done = children.filter(function (child) { return Number(child.is_done) === 1; }).length;
    const percent = children.length ? Math.round(done / children.length * 100) : 0;
    const bucketOptions = buckets.map(function (bucket) {
      return '<option value="' + bucket.id + '">' + esc(bucket.name) + '</option>';
    }).join('');
    const rows = children.length
      ? '<div class="table-wrap"><table class="table epic-table"><thead><tr><th>ID</th><th>Aufgabe</th><th>Status</th><th>Bearbeiter</th><th>Frist</th></tr></thead><tbody>' + children.map(epicChildRowHTML).join('') + '</tbody></table></div>'
      : '<p class="muted">Noch keine Aufgaben in diesem Epic.</p>';
    return '<section class="panel epic-panel">' +
      '<header class="panel-head"><h3>' + ICON.crown + ' Aufgaben im Epic</h3><span id="epicStats">' + done + '/' + children.length + ' erledigt</span></header>' +
      '<div class="progress epic-panel-progress" title="' + done + '/' + children.length + ' erledigt"><span style="width:' + percent + '%"></span></div>' +
      '<div id="epicChildren">' + rows + '</div>' +
      '<form id="epicAddForm" class="inline-add epic-add-form">' +
        '<input name="title" maxlength="200" placeholder="Neue Aufgabe im Epic …" required>' +
        '<select name="bucket_id" title="Status">' + bucketOptions + '</select>' +
        '<button type="submit" class="btn small">Anlegen</button>' +
      '</form>' +
      '<div class="inline-add epic-existing">' +
        '<select id="epicExisting"><option value="">Vorhandene Aufgabe hinzufügen …</option></select>' +
        '<button type="button" class="btn small" id="epicAddExisting">Hinzufügen</button>' +
      '</div>' +
      '</section>';
  }

  function dependencyRowHTML(dep) {
    return '<li class="dep-row">' +
      '<a class="dep-link" href="' + esc(ticketShortPathForKey(dep.key || ticketKey(dep.ticket_id))) + '">' + esc(dep.key || ticketKey(dep.ticket_id)) + ' ' + esc(dep.title) + '</a>' +
      '<span class="status-pill" style="--c:' + esc(dep.bucket_color) + '">' + esc(dep.bucket_name) + '</span>' +
      '<button type="button" class="icon-btn" data-dep-remove="' + dep.id + '" title="Verknüpfung entfernen">' + ICON.x + '</button>' +
      '</li>';
  }

  function addDependencyRow(dep) {
    const pane = $('.deps-panel');
    if (!pane || !dep) return;
    const list = pane.querySelector('.dep-col .dep-list');
    if (!list) return;
    const empty = list.querySelector('.muted');
    if (empty) empty.remove();
    list.insertAdjacentHTML('beforeend', dependencyRowHTML(dep));
    const count = $('#depCount');
    if (count) count.textContent = String(Number(count.textContent || 0) + 1);
  }

  function dependenciesPaneHTML(ticket, deps, allTickets) {
    const waiting = deps.depends_on || [];
    const blocks = deps.blocks || [];
    const options = allTickets.filter(function (other) {
      return other.id !== ticket.id && !other.is_epic;
    }).map(function (other) {
      return '<option value="' + other.id + '">' + esc(other.key || ticketKey(other.id)) + ' ' + esc(other.title) + ' (' + esc(other.bucket_name) + ')</option>';
    }).join('');
    return '<div class="deps-grid">' +
        '<div class="dep-col"><h4 title="Diese Aufgabe ist blockiert, bis diese Aufgaben erledigt sind.">Wartet auf</h4><ul class="dep-list">' + (waiting.length ? waiting.map(dependencyRowHTML).join('') : '<li class="muted">Nichts – kann starten.</li>') + '</ul></div>' +
        '<div class="dep-col"><h4 title="Diese Aufgaben warten auf diese hier.">Wird gebraucht von</h4><ul class="dep-list">' + (blocks.length ? blocks.map(dependencyRowHTML).join('') : '<li class="muted">Noch von niemandem.</li>') + '</ul></div>' +
      '</div>' +
      (options
        ? '<form id="depAddForm" class="inline-add dep-add-form">' +
            '<select name="depends_on_id" aria-label="Aufgabe, auf die gewartet wird"><option value="">Wartet auf … (Aufgabe wählen)</option>' + options + '</select>' +
            '<button type="submit" class="btn small">Verknüpfen</button>' +
          '</form>'
        : '');
  }

  const NO_LABELS = '<span class="muted">Noch keine Labels – unter „Mehr“ › „Tags“ anlegen.</span>';

  function ticketLabelPickerHTML(allLabels, ticketLabels) {
    if (!allLabels.length) return NO_LABELS;
    return allLabels.map(function (label) {
      const selected = ticketLabels.some(function (current) { return current.id === label.id; });
      return '<button type="button" class="label-toggle' + (selected ? ' selected' : '') + '" data-label-toggle="' + label.id + '" style="--c:' + esc(label.color) + '">' + esc(label.name) + '</button>';
    }).join('');
  }

  function renderTicket(data) {
    const t = data.ticket;
    const body = $('#ticketBody');
    currentTicketId = t.id;
    ticketListeners.abort();
    ticketListeners = new AbortController();
    const signal = ticketListeners.signal;
    liveTicketEventId = (data.events && data.events.length) ? Number(data.events[0].id) : 0;
    const users = data.users;
    const buckets = data.buckets;
    const checklist = data.checklist;
    const comments = data.comments;
    const wikiLinks = data.wiki_links || [];
    const noWikiLinks = '<p class="muted">' + (data.folio ? 'Noch keine Wiki-Seite verknüpft.' : 'Noch keine Links zu Webseiten.') + '</p>';
    const isEpic = Number(t.is_epic) === 1;
    const issueType = t.issue_type || 'task';
    const typeLabel = t.type_label || (isEpic ? 'Epic' : 'Aufgabe');
    const ticketLabelList = data.labels || [];
    const allLabels = data.all_labels || [];
    const children = data.children || [];
    const deps = data.dependencies || { depends_on: [], blocks: [] };
    const epics = data.epics || [];
    const allTickets = data.all_tickets || [];
    const hasSummary = String(t.summary || '').trim() !== '';
    const summaryHtml = t.summary_html || '';

    const bucketOptions = buckets.map(function (b) {
      return '<option value="' + b.id + '"' + (b.id === t.bucket_id ? ' selected' : '') + '>' + esc(b.name) + '</option>';
    }).join('');
    const userOptions = '<option value="">Niemand</option>' + users.map(function (u) {
      return '<option value="' + u.id + '"' + (u.id === t.assignee_id ? ' selected' : '') + '>' + esc(u.display_name) + (u.is_active ? '' : ' (inaktiv)') + '</option>';
    }).join('');
    const prioOptions = [['low', 'Niedrig'], ['normal', 'Normal'], ['high', 'Hoch'], ['urgent', 'Dringend']].map(function (pair) {
      return '<option value="' + pair[0] + '"' + (t.priority === pair[0] ? ' selected' : '') + '>' + pair[1] + '</option>';
    }).join('');

    const rating = t.rating || { count: 0, impact: null, value: null, criticality: null, risk: null, score: null };
    const ratingScore = (rating.score === null || rating.score === undefined) ? '–' : String(rating.score);
    const ratingAverages = rating.count
      ? 'Impact ' + fmtRating(rating.impact) + ' · Nutzen ' + fmtRating(rating.value) + ' · Krit. ' + fmtRating(rating.criticality) + ' · Risiko ' + fmtRating(rating.risk)
      : 'Noch keine Bewertung';

    const typeOptions = [['task', 'Aufgabe'], ['story', 'Story']].map(function (pair) {
      return '<option value="' + pair[0] + '"' + (issueType === pair[0] ? ' selected' : '') + '>' + pair[1] + '</option>';
    }).join('');
    const epicOptions = '<option value="">Kein Epic</option>' + epics.map(function (epic) {
      return '<option value="' + epic.id + '"' + (t.epic_id === epic.id ? ' selected' : '') + '>' + esc(epic.title) + '</option>';
    }).join('');
    const currentBucket = buckets.find(function (b) { return b.id === t.bucket_id; }) || {};
    const depCount = (deps.depends_on || []).length + (deps.blocks || []).length;
    const tabBtn = function (key, label, countId, count) {
      return '<button type="button" class="tk-tab' + (ticketTab === key ? ' active' : '') + '" data-tk-tab="' + key + '" role="tab">' +
        label + '<span class="tk-tab-count" id="' + countId + '">' + count + '</span></button>';
    };
    const prop = function (label, control, extraClass) {
      return '<div class="tk-prop' + (extraClass ? ' ' + extraClass : '') + '"><span class="tk-prop-label">' + label + '</span><div class="tk-prop-value">' + control + '</div></div>';
    };
    const repeatProps = function () {
      const next = t.repeat_next; // schon weitergelaufen: Die Regel steht jetzt an der nächsten
      if (next) {
        return prop('Wiederholen', '<a class="tk-next" href="' + esc(ticketShortPathForKey(next.key)) + '" data-open="' + next.id + '" data-project="' + next.project_id + '"' +
          (next.due_date ? ' title="Fällig ' + dayLabel(next.due_date) + '"' : '') + '>Nächste: ' + esc(next.key) + '</a>');
      }
      const open = buckets.filter(function (bucket) { return !bucket.is_done; });
      return prop('Wiederholen', '<select id="tRepeat" class="tk-select" data-repeat="' + esc(t.repeat) + '">' + repeatOptionsHTML(t.repeat) + '</select>') +
        (t.repeat && open.length > 1 ? prop('Nächste in', '<select id="tRepeatBucket" class="tk-select" title="Ist diese Aufgabe erledigt, entsteht hier die nächste">' + open.map(function (bucket) {
          return '<option value="' + bucket.id + '"' + (bucket.id === t.repeat_bucket_id ? ' selected' : '') + '>' + esc(bucket.name) + '</option>';
        }).join('') + '</select>') : '');
    };

    body.innerHTML =
      '<header class="dlg-head tk-head">' +
        '<div class="dlg-crumb">' + (isEpic
          ? '<span class="crumb-epic">' + ICON.crown + ' Epic ' + esc(t.key || ticketKey(t.id)) + '</span>'
          : esc(typeLabel) + ' ' + esc(t.key || ticketKey(t.id))) + '</div>' +
        '<div class="tk-head-actions">' +
          (boardEl
            ? '<button type="button" class="icon-btn tk-step" data-ticket-step="-1" title="Vorherige Aufgabe">' + ICON.up + '</button>' +
              '<button type="button" class="icon-btn tk-step" data-ticket-step="1" title="Nächste Aufgabe">' + ICON.down + '</button>'
            : '') +
          '<button type="button" class="icon-btn tk-watch' + (t.watching ? ' active' : '') + '" id="watchTicket" data-watching="' + (t.watching ? '1' : '0') + '" title="' + (t.watching ? 'Beobachtet – Klick beendet die Benachrichtigungen' : 'Beobachten – per E-Mail benachrichtigen') + '">' + ICON.eye + '<span class="sr-only">' + (t.watching ? 'Beobachtet' : 'Beobachten') + '</span></button>' +
          '<button type="button" class="icon-btn" id="copyTicketLink" title="Link kopieren">' + ICON.link + '</button>' +
          '<div class="tk-more-wrap">' +
            '<button type="button" class="icon-btn" id="ticketMore" title="Weitere Aktionen" aria-haspopup="true" aria-expanded="false">' + ICON.dots + '</button>' +
            '<div class="tk-more-menu" id="ticketMoreMenu" hidden>' +
              (!t.archived_at && (data.manual_rules || []).length
                ? '<div class="tk-menu-label">Automatik ausführen</div>' + data.manual_rules.map(function (r) {
                    return '<button type="button" data-run-rule="' + r.id + '">⚡ ' + esc(r.name) + '</button>';
                  }).join('') + '<hr class="tk-menu-sep">'
                : '') +
              (panelPage && window.matchMedia(PANEL_SCREEN).matches
                ? '<button type="button" id="ticketView">' + (ticketAsPanel() ? 'Als Fenster anzeigen' : 'Als Leiste anzeigen') + '</button>'
                : '') +
              '<a href="' + projectUrl('poker') + '">Im Poker bewerten</a>' +
              '<button type="button" id="copyTicket">' + ICON.copy + 'Duplizieren</button>' +
              (t.archived_at
                ? '<button type="button" id="restoreTicket">' + ICON.archive + 'Aus dem Archiv holen</button>'
                : '<button type="button" id="archiveTicket">' + ICON.archive + 'Archivieren</button>') +
              (t.can_delete ? '<button type="button" class="danger-text" id="deleteTicket">' + ICON.trash + 'Löschen</button>' : '') +
            '</div>' +
          '</div>' +
          '<button type="button" class="icon-btn" data-close title="Schließen">' + ICON.x + '</button>' +
        '</div>' +
      '</header>' +
      '<div class="ticket-grid" tabindex="-1" autofocus>' +
        '<div class="ticket-main">' +
          (t.archived_at ? '<div class="tk-archived">' + ICON.archive + '<span>Archiviert am ' + esc(fmtDateTime(t.archived_at)) + ' – nicht auf dem Board.</span><button type="button" class="btn small" id="restoreTicketBanner">Zurückholen</button></div>' : '') +
          '<textarea id="tTitle" class="ticket-title auto-height" rows="1" maxlength="200" aria-label="Titel">' + esc(t.title) + '</textarea>' +
          '<textarea id="tDesc" class="tk-short auto-height" rows="1" maxlength="1000" placeholder="Kurz worum es geht …" aria-label="Kurzbeschreibung" title="Erscheint beim Zeigen auf die Karte im Board. Speichert sich beim Verlassen des Felds.">' + esc(t.description) + '</textarea>' +
          '<section class="tk-block">' +
            '<h3 class="tk-block-title">Beschreibung</h3>' +
            '<div class="desc-preview md tk-editable' + (hasSummary ? '' : ' is-empty') + '" id="summaryPreview" tabindex="0" role="button" title="Zum Bearbeiten klicken">' +
              (hasSummary ? summaryHtml : 'Beschreibung hinzufügen …') +
            '</div>' +
            '<div class="desc-editor" id="summaryEditor" hidden>' +
              formatBarHTML(true) + '<textarea id="tSummary" rows="7" placeholder="Ausführliche Beschreibung …">' + esc(t.summary) + '</textarea>' +
              '<div class="desc-actions"><span class="hint">Markdown · @name erwähnt</span>' +
                '<button type="button" class="btn small ghost" id="cancelSummary">Abbrechen</button>' +
                '<button type="button" class="btn small primary" id="saveSummary">Speichern</button></div>' +
            '</div>' +
          '</section>' +
          (isEpic ? epicPanelHTML(t, children, buckets) : '') +
          '<section class="tk-block tk-checklist">' +
            '<div class="tk-block-head"><h3 class="tk-block-title">Checkliste</h3><span class="tk-block-count" id="clProgressText"></span></div>' +
            '<div class="progress"><span id="clProgressBar"></span></div>' +
            '<button type="button" class="cl-fold" id="clFold" aria-expanded="false"></button>' +
            '<ul class="checklist" id="checklist">' + checklist.map(checklistHTML).join('') + '</ul>' +
            '<form id="clForm" class="tk-add">' +
              '<span class="tk-add-icon">' + ICON.plus + '</span>' +
              '<input name="text" maxlength="300" placeholder="Punkt hinzufügen und Enter drücken" required enterkeyhint="done">' +
              '<button type="submit" class="sr-only">Hinzufügen</button>' +
            '</form>' +
          '</section>' +
          '<section class="tk-block tk-sketches">' +
            '<div class="tk-block-head"><h3 class="tk-block-title">Zeichnungen</h3><span class="tk-block-count" id="sketchCount">0</span>' +
              '<button type="button" class="btn small ghost tk-block-action" id="newSketch">' + ICON.plus + ' Zeichnung</button></div>' +
            '<div class="sketches" id="sketches"><p class="muted">Lädt …</p></div>' +
          '</section>' +
          '<nav class="tk-tabs" role="tablist">' +
            tabBtn('comments', 'Kommentare', 'commentCount', comments.filter(function (c) { return !c.deleted; }).length) +
            tabBtn('files', 'Dateien', 'attachCount', (data.files || []).length) +
            tabBtn('links', 'Verknüpfungen', 'depCount', depCount) +
            tabBtn('wiki', data.folio ? 'Wiki' : 'Weblinks', 'wikiCount', wikiLinks.length) +
            tabBtn('history', 'Verlauf', 'eventCount', (data.events || []).length) +
          '</nav>' +
          '<div class="tk-pane" data-tk-pane="comments"' + (ticketTab === 'comments' ? '' : ' hidden') + '>' +
            '<div class="comments" id="comments">' + (comments.length ? commentsTreeHTML(comments) : '<p class="muted">Noch keine Kommentare.</p>') + '</div>' +
          '</div>' +
          '<div class="tk-pane" data-tk-pane="files"' + (ticketTab === 'files' ? '' : ' hidden') + '>' +
            '<div class="tk-pane-actions">' +
              '<label class="btn small ghost file-add">' + ICON.attach + ' Datei anhängen<input type="file" id="fileInput" multiple hidden></label>' +
            '</div>' +
            '<ul class="files" id="files"></ul>' +
            '<span id="fileCount" hidden>' + ((data.files || []).length) + '</span>' +
          '</div>' +
          '<div class="tk-pane deps-panel" data-tk-pane="links"' + (ticketTab === 'links' ? '' : ' hidden') + '>' +
            dependenciesPaneHTML(t, deps, allTickets) +
          '</div>' +
          '<div class="tk-pane" data-tk-pane="wiki"' + (ticketTab === 'wiki' ? '' : ' hidden') + '>' +
            '<div class="wiki-links" id="wikiLinks">' + (wikiLinks.length ? wikiLinks.map(wikiLinkHTML).join('') : noWikiLinks) + '</div>' +
            (data.folio_search
              ? '<form id="wikiSearchForm" class="wiki-search">' +
                '<input name="q" class="tk-select" type="search" maxlength="200" placeholder="In Folio suchen (Ticket-Schlüssel oder Begriff)" value="' + esc(t.key || ticketKey(t.id)) + '">' +
                '<button type="submit" class="btn small ghost">Suchen</button>' +
              '</form>' +
              '<div class="wiki-results" id="wikiResults"></div>'
              : data.folio ? '<p class="hint">Suchen geht erst, wenn für dieses Projekt ein Folio-Bereich eingetragen ist.</p>' : '') +
            '<form id="wikiManualForm" class="wiki-search">' +
              '<input name="url" class="tk-select" type="url" maxlength="500" placeholder="https://…" aria-label="Adresse" required>' +
              '<input name="title" class="tk-select" maxlength="200" placeholder="Titel (freiwillig)" aria-label="Titel">' +
              '<button type="submit" class="btn small ghost">Hinzufügen</button>' +
            '</form>' +
          '</div>' +
          '<div class="tk-pane" data-tk-pane="history"' + (ticketTab === 'history' ? '' : ' hidden') + '>' +
            '<ul class="events" id="events"></ul>' +
          '</div>' +
        '</div>' +
        '<aside class="ticket-side">' +
          '<div class="tk-props">' +
            (t.requester_name ? prop('Anfrage von', esc(t.requester_name) + (t.requester_email
              ? ' · <a href="mailto:' + encodeURIComponent(t.requester_email).replace(/%40/g, '@') + '?subject=' + encodeURIComponent('[' + t.key + '] ' + t.title) + '">' + esc(t.requester_email) + '</a>'
              : '') + (t.request ? ' · <a href="' + esc(t.request.url) + '" target="_blank" rel="noopener">Seite ansehen</a>' : ''), 'tk-prop-requester') : '') +
            prop('Status', '<select id="tBucket" class="tk-select tk-status" style="--c:' + esc(currentBucket.color || '#8a8886') + '">' + bucketOptions + '</select>') +
            prop('Bearbeiter', '<select id="tAssignee" class="tk-select">' + userOptions + '</select>') +
            prop('Priorität', '<select id="tPriority" class="tk-select">' + prioOptions + '</select>') +
            (!isEpic ? prop('Typ', '<select id="tType" class="tk-select">' + typeOptions + '</select>') : '') +
            (!isEpic ? prop('Epic', '<select id="tEpic" class="tk-select">' + epicOptions + '</select>') : '') +
            prop('Start', '<input type="date" id="tStart" class="tk-select" value="' + (t.start_date || '') + '">') +
            prop('Fällig', '<input type="date" id="tDue" class="tk-select" value="' + (t.due_date || '') + '">') +
            (!isEpic ? repeatProps() : '') +
            prop('Labels',
              '<div class="tk-labels" id="ticketLabelsWrap">' +
                '<div class="label-picker" id="ticketLabels">' + ticketLabelPickerHTML(allLabels, ticketLabelList) + '</div>' +
                (allLabels.length ? '<button type="button" class="tk-labels-toggle" id="labelsToggle" title="Labels auswählen">' + ICON.plus + '<span>Label</span></button>' : '') +
              '</div>', 'tk-prop-labels') +
          '</div>' +
          '<div class="tk-meta">' +
            '<div class="tk-score"><span class="score-badge ' + scoreClassText(rating.score) + '">' + ratingScore + '</span>' +
              '<span>Score' + (rating.count ? ' · ' + rating.count + ' Bewertung' + (rating.count === 1 ? '' : 'en') : '') + '</span></div>' +
            (rating.count ? '<div class="rating-avgs">' + esc(ratingAverages) + '</div>' : '') +
            '<div class="ticket-meta">Erstellt von ' + esc(t.creator_name || (t.requester_name ? t.requester_name + ' (Formular)' : '—')) + ' am ' + esc(fmtDateTime(t.created_at)) + '</div>' +
          '</div>' +
        '</aside>' +
      '</div>' +
      '<form id="commentForm" class="comment-add tk-foot">' +
        (t.request ? '<div class="channel-pick">' +
          '<button type="button" class="chip" data-channel="">Intern</button>' +
          '<button type="button" class="chip" data-channel="out">An ' + esc(t.requester_name) + '</button>' +
          '<span class="hint" aria-live="polite"></span></div>' : '') +
        formatBarHTML(true) + '<textarea name="text" class="auto-height" rows="1" maxlength="5000" placeholder="Kommentar schreiben …" aria-label="Kommentar schreiben" title="@name erwähnt jemanden, Strg+Enter sendet" required>' + esc(commentDraft(t.id)) + '</textarea>' +
        '<button type="submit" class="btn primary">Senden</button>' +
      '</form>';

    const change = async function (action, fields) {
      const result = await api(action, fields);
      ticketChanged();
      return result;
    };
    const save = async function (fields) {
      try {
        return await change('ticket.update', Object.assign({ id: t.id }, fields));
      } catch (err) {
        toast(err.message, 'error');
        return false;
      }
    };

    // Titel und Kurzbeschreibung: eine Zeile Text, speichert beim Verlassen oder mit Enter
    const oneLine = function (input, store) {
      input.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' || event.defaultPrevented) return;
        event.preventDefault();
        input.blur();
      });
      input.addEventListener('blur', function () { store(input.value.replace(/\s+/g, ' ').trim()); });
    };
    const titleField = $('#tTitle');
    oneLine(titleField, async function (value) {
      if (!value) {
        titleField.value = t.title; // ohne Titel geht es nicht
        growField(titleField);
      } else if (value !== t.title && await save({ title: value })) {
        t.title = value;
      }
    });
    oneLine($('#tDesc'), async function (value) {
      if (value === String(t.description || '').replace(/\s+/g, ' ').trim()) return;
      if (!(await save({ description: value }))) return;
      t.description = value;
      toast('Kurzbeschreibung gespeichert');
    });
    body.addEventListener('input', function (event) {
      if (event.target.classList.contains('auto-height')) growField(event.target);
      if (event.target.closest('#commentForm')) commentDraft(t.id, event.target.value);
    }, { signal: signal });
    body.addEventListener('keydown', function (event) {
      if (event.key !== 'Enter' || !(event.ctrlKey || event.metaKey) || event.target.tagName !== 'TEXTAREA') return;
      event.preventDefault();
      if (event.target.id === 'tSummary') $('#saveSummary').click();
      else if (event.target.form) event.target.form.requestSubmit();
    }, { signal: signal });

    // Beschreibung: Klick auf den Text öffnet den Editor
    const summaryPreview = $('#summaryPreview');
    const summaryEditor = $('#summaryEditor');
    const openSummaryEditor = function (event) {
      if (event && event.target.closest('a')) return; // Links in der Beschreibung normal öffnen
      editSummary();
      const area = $('#tSummary');
      area.focus();
      area.setSelectionRange(area.value.length, area.value.length);
    };
    summaryPreview.addEventListener('click', openSummaryEditor);
    summaryPreview.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        openSummaryEditor();
      }
    });
    $('#cancelSummary').addEventListener('click', function () {
      $('#tSummary').value = t.summary || '';
      summaryEditor.hidden = true;
      summaryPreview.hidden = false;
    });

    $('#saveSummary').addEventListener('click', async function () {
      const area = $('#tSummary');
      const value = area ? area.value : '';
      const result = await save({ summary: value });
      if (!result) return;
      t.summary = value;
      const hasText = String(value).trim() !== '';
      summaryPreview.innerHTML = hasText ? (result.summary_html || '') : 'Beschreibung hinzufügen …';
      summaryPreview.classList.toggle('is-empty', !hasText);
      summaryPreview.hidden = false;
      summaryEditor.hidden = true;
      toast('Beschreibung gespeichert');
    });

    // Bilder aus der Zwischenablage: als Datei anhängen und, wenn gerade ein Text offen ist, dort zeigen
    body.addEventListener('paste', async function (event) {
      const items = (event.clipboardData && event.clipboardData.items) ? Array.prototype.slice.call(event.clipboardData.items) : [];
      const imageItem = items.find(function (item) { return item.kind === 'file' && /^image\//.test(item.type); });
      if (!imageItem) return;
      const blob = imageItem.getAsFile();
      if (!blob) return;
      event.preventDefault();
      const target = event.target.closest('textarea');
      const now = new Date();
      const pad = function (n) { return String(n).padStart(2, '0'); };
      const ext = (blob.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
      const name = 'Bild-' + now.getFullYear() + pad(now.getMonth() + 1) + pad(now.getDate()) + '-' + pad(now.getHours()) + pad(now.getMinutes()) + pad(now.getSeconds()) + '.' + ext;
      attachFiles([new File([blob], name, { type: blob.type })], target && formatBarOf(target) ? target : null);
    }, { signal: signal });

    // Reiter
    const showTab = function (key) {
      ticketTab = key;
      $$('[data-tk-tab]').forEach(function (tab) { tab.classList.toggle('active', tab.dataset.tkTab === key); });
      $$('[data-tk-pane]').forEach(function (pane) { pane.hidden = pane.dataset.tkPane !== key; });
    };
    $$('[data-tk-tab]').forEach(function (tab) {
      tab.addEventListener('click', function () { showTab(tab.dataset.tkTab); });
    });

    // ⋯-Menü im Kopf
    const moreBtn = $('#ticketMore');
    const moreMenu = $('#ticketMoreMenu');
    if (moreBtn && moreMenu) {
      moreBtn.addEventListener('click', function () {
        moreMenu.hidden = !moreMenu.hidden;
        moreBtn.setAttribute('aria-expanded', moreMenu.hidden ? 'false' : 'true');
      });
      document.addEventListener('click', function (event) {
        if (moreMenu.hidden || event.target.closest('.tk-more-wrap')) return;
        moreMenu.hidden = true;
        moreBtn.setAttribute('aria-expanded', 'false');
      }, { signal: signal });
      const viewBtn = $('#ticketView');
      if (viewBtn) viewBtn.addEventListener('click', function () {
        try { localStorage.setItem('kanban-ticket-view', ticketAsPanel() ? 'window' : 'panel'); } catch (e) { /* gilt dann nicht länger */ }
        showTicketDialog();
        viewBtn.textContent = ticketAsPanel() ? 'Als Fenster anzeigen' : 'Als Leiste anzeigen';
        moreMenu.hidden = true;
      });
      $$('[data-run-rule]', moreMenu).forEach(function (btn) {
        btn.addEventListener('click', async function () {
          moreMenu.hidden = true;
          btn.disabled = true;
          try {
            const res = await change('automation.run', { rule_id: Number(btn.dataset.runRule), ticket_id: t.id });
            toast('Automatik: ' + (res.result || 'fertig'));
            await reloadTicket(t.id);
          } catch (err) {
            toast(err.message, 'error');
            btn.disabled = false;
          }
        });
      });
    }

    // Labels: nur gewählte zeigen, „+ Label“ klappt die Auswahl auf
    const labelsToggle = $('#labelsToggle');
    if (labelsToggle) {
      labelsToggle.addEventListener('click', function () {
        const wrap = $('#ticketLabelsWrap');
        const open = !wrap.classList.contains('open');
        wrap.classList.toggle('open', open);
        labelsToggle.querySelector('span').textContent = open ? 'Fertig' : 'Label';
      });
    }

    // Statusfarbe am Auswahlfeld nachführen
    const statusSelect = $('#tBucket');
    statusSelect.addEventListener('change', function () {
      const chosen = buckets.find(function (b) { return b.id === Number(statusSelect.value); });
      if (chosen) statusSelect.style.setProperty('--c', chosen.color || '#8a8886');
    });

    $('#tBucket').addEventListener('change', async function (event) {
      const targetId = Number(event.target.value);
      const targetBucket = buckets.find(function (b) { return b.id === targetId; });
      if (!isEpic && targetBucket && targetId !== Number(t.bucket_id) &&
        !(await wipAllows(targetBucket.name, Number(targetBucket.task_count || 0) + 1, Number(targetBucket.wip_limit)))) {
        event.target.value = String(t.bucket_id);
        return;
      }
      t.bucket_id = targetId;
      const result = await save({ bucket_id: targetId });
      if (!t.repeat && !t.repeat_next) return;
      if (repeatText(result)) toast(t.key + ' ist jetzt in „' + targetBucket.name + '“' + repeatText(result));
      await reloadTicket(t.id);
    });
    enhanceUserSelect($('#tAssignee'));
    $('#tAssignee').addEventListener('change', function (event) {
      save({ assignee_id: event.target.value ? Number(event.target.value) : null });
    });
    $('#tStart').addEventListener('change', function (event) { save({ start_date: event.target.value || null }); });
    $('#tDue').addEventListener('change', function (event) { save({ due_date: event.target.value || null }); });
    $('#tPriority').addEventListener('change', function (event) { save({ priority: event.target.value }); });
    const repeatSelect = $('#tRepeat');
    if (repeatSelect) {
      repeatSelect.addEventListener('change', async function () {
        const rule = repeatSelect.value;
        const result = await save({ repeat: rule });
        if (result) {
          toast(rule ? 'Wiederholung „' + repeatLabel(rule) + '“' + (repeatText(result) || '. Die nächste entsteht, sobald diese erledigt ist') : 'Wiederholt sich nicht mehr');
        }
        await reloadTicket(t.id);
      });
    }
    const repeatBucket = $('#tRepeatBucket');
    if (repeatBucket) repeatBucket.addEventListener('change', function () { save({ repeat_bucket_id: Number(repeatBucket.value) }); });
    const typeSelect = $('#tType');
    if (typeSelect) {
      typeSelect.addEventListener('change', async function () {
        const result = await save({ issue_type: typeSelect.value });
        if (result) toast('Typ geändert.');
      });
    }

    const epicSelect = $('#tEpic');
    if (epicSelect) {
      epicSelect.addEventListener('change', async function () {
        try {
          const result = await change('epic.assign', {
            ticket_id: t.id,
            epic_id: epicSelect.value ? Number(epicSelect.value) : null
          });
          t.epic_id = result.epic_id;
          toast(result.epic_id ? 'Epic zugeordnet.' : 'Epic-Zuordnung entfernt.');
        } catch (err) {
          toast(err.message, 'error');
          await reloadTicket(t.id);
        }
      });
    }

    const ticketLabelsBox = $('#ticketLabels');
    if (ticketLabelsBox) {
      ticketLabelsBox.addEventListener('click', async function (event) {
        const btn = event.target.closest('[data-label-toggle]');
        if (!btn) return;
        const wasSelected = btn.classList.contains('selected');
        btn.classList.toggle('selected');
        const ids = $$('.label-toggle.selected', ticketLabelsBox).map(function (el) {
          return Number(el.dataset.labelToggle);
        });
        try {
          await change('ticket.labels.set', { ticket_id: t.id, label_ids: ids });
        } catch (err) {
          btn.classList.toggle('selected', wasSelected);
          toast(err.message, 'error');
        }
      });
    }

    if (isEpic) {
      const addForm = $('#epicAddForm');
      if (addForm) {
        addForm.addEventListener('submit', async function (event) {
          event.preventDefault();
          const title = addForm.elements.title.value.trim();
          if (!title) return;
          const button = addForm.querySelector('button[type=submit]');
          button.disabled = true;
          try {
            const created = await change('ticket.create', {
              bucket_id: Number(addForm.elements.bucket_id.value),
              title: title,
              epic_id: t.id
            });
            rememberTicketKey(created.id, created.key);
            await reloadTicket(t.id);
          } catch (err) {
            button.disabled = false;
            toast(err.message, 'error');
          }
        });
      }

      const existingSelect = $('#epicExisting');
      if (existingSelect) {
        const candidates = allTickets.filter(function (other) {
          return other.id !== t.id && !other.is_epic && other.epic_id !== t.id;
        });
        existingSelect.innerHTML = '<option value="">Vorhandene Aufgabe hinzufügen …</option>' + candidates.map(function (other) {
          return '<option value="' + other.id + '">' + esc(other.key || ticketKey(other.id)) + ' ' + esc(other.title) + ' (' + esc(other.bucket_name) + ')</option>';
        }).join('');
      }

      const addExisting = $('#epicAddExisting');
      if (addExisting) {
        addExisting.addEventListener('click', async function () {
          const select = $('#epicExisting');
          if (!select || !select.value) return;
          addExisting.disabled = true;
          try {
            await change('epic.assign', { ticket_id: Number(select.value), epic_id: t.id });
            await reloadTicket(t.id);
          } catch (err) {
            addExisting.disabled = false;
            toast(err.message, 'error');
          }
        });
      }

      const childrenBox = $('#epicChildren');
      if (childrenBox) {
        childrenBox.addEventListener('change', async function (event) {
          const input = event.target.closest('[data-child-due]');
          if (!input) return;
          try {
            await change('ticket.update', { id: Number(input.dataset.childDue), due_date: input.value || null });
            toast('Frist gespeichert');
          } catch (err) {
            toast(err.message, 'error');
          }
        });
      }
    }

    const depForm = $('#depAddForm');
    if (depForm) {
      depForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        const select = depForm.elements.depends_on_id;
        if (!select.value) return;
        const button = depForm.querySelector('button[type=submit]');
        button.disabled = true;
        try {
          await change('dependency.add', { ticket_id: t.id, depends_on_id: Number(select.value) });
          await reloadTicket(t.id);
        } catch (err) {
          button.disabled = false;
          toast(err.message, 'error');
        }
      });
    }

    const depBox = document.querySelector('.deps-panel');
    if (depBox) {
      depBox.addEventListener('click', async function (event) {
        const btn = event.target.closest('[data-dep-remove]');
        if (!btn) return;
        btn.disabled = true;
        try {
          await change('dependency.remove', { id: Number(btn.dataset.depRemove) });
          await reloadTicket(t.id);
        } catch (err) {
          btn.disabled = false;
          toast(err.message, 'error');
        }
      });
    }

    function setWatchState(watching) {
      const button = $('#watchTicket');
      if (!button) return;
      button.dataset.watching = watching ? '1' : '0';
      button.classList.toggle('active', !!watching);
      button.title = watching ? 'Beobachtet – Klick beendet die Benachrichtigungen' : 'Beobachten – per E-Mail benachrichtigen';
      const label = button.querySelector('span');
      if (label) label.textContent = watching ? 'Beobachtet' : 'Beobachten';
    }

    const watchButton = $('#watchTicket');
    if (watchButton) {
      watchButton.addEventListener('click', async function () {
        const next = watchButton.dataset.watching !== '1';
        watchButton.disabled = true;
        try {
          const result = await api('ticket.watch', { id: t.id, watch: next });
          setWatchState(result.watching);
          toast(result.watching ? 'Du beobachtest diese Aufgabe.' : 'Beobachtung beendet.');
        } catch (err) {
          toast(err.message, 'error');
        } finally {
          watchButton.disabled = false;
        }
      });
    }

    const copyLink = $('#copyTicketLink');
    if (copyLink) {
      copyLink.addEventListener('click', async function () {
        const url = window.location.origin + ticketShortPathForKey(t.key || ticketKey(t.id));
        copyText(url, 'Aufgaben-Link kopiert');
      });
    }

    const checklistEl = $('#checklist');
    refreshChecklist();
    $('#clFold').addEventListener('click', function (event) {
      event.target.setAttribute('aria-expanded', event.target.getAttribute('aria-expanded') === 'true' ? 'false' : 'true');
      refreshChecklist();
    });
    checklistEl.addEventListener('change', async function (event) {
      const checkbox = event.target.closest('input[type=checkbox]');
      if (!checkbox) return;
      const item = checkbox.closest('.cl-item');
      if (!item) return;
      const wasDone = item.classList.contains('done');

      if (wasDone) {
        if (askSecondClick(item, checkbox)) return;
        checkbox.disabled = true;
        try {
          await change('checklist.toggle', { id: Number(item.dataset.id), done: 0 });
          item.classList.remove('done', 'fresh');
          const meta = item.querySelector('.cl-done-meta');
          if (meta) {
            meta.hidden = true;
            meta.textContent = '';
          }
          refreshChecklist();
        } catch (err) {
          checkbox.checked = true;
          toast(err.message, 'error');
        } finally {
          checkbox.disabled = false;
        }
        return;
      }

      checkbox.disabled = true;
      try {
        const result = await change('checklist.toggle', { id: Number(item.dataset.id), done: 1 });
        item.classList.add('done', 'fresh');
        const info = result.item || {};
        const meta = item.querySelector('.cl-done-meta');
        if (meta) {
          let text = '✓ von ' + (info.done_by_name || '—');
          if (info.done_at_label) text += ' · ' + info.done_at_label;
          meta.textContent = text;
          meta.hidden = false;
        }
        refreshChecklist();
      } catch (err) {
        checkbox.checked = false;
        toast(err.message, 'error');
      } finally {
        checkbox.disabled = false;
      }
    });
    checklistEl.addEventListener('click', async function (event) {
      const convertBtn = event.target.closest('[data-cl-to-ticket]');
      if (convertBtn) {
        const item = convertBtn.closest('.cl-item');
        const textEl = item.querySelector('.cl-text');
        const text = textEl ? textEl.textContent.trim() : '';
        if (!text) return;
        const parentKey = t.key || ticketKey(t.id);
        convertBtn.disabled = true;
        const ok = await askConfirm(
          'In Aufgabe umwandeln',
          '„' + text + '“ wird als eigene Aufgabe angelegt, mit ' + parentKey + ' verknüpft und aus der Checkliste entfernt.',
          'Anlegen',
          'primary'
        );
        if (!ok) {
          convertBtn.disabled = false;
          return;
        }
        try {
          const result = await change('checklist.to_ticket', { id: Number(item.dataset.id) });
          item.remove();
          refreshChecklist();
          addDependencyRow(result.dependency);
          toast('Aufgabe ' + result.ticket.key + ' angelegt, mit ' + parentKey + ' verknüpft und aus der Checkliste entfernt.');
        } catch (err) {
          convertBtn.disabled = false;
          toast(err.message, 'error');
        }
        return;
      }

      const btn = event.target.closest('[data-cl-delete]');
      if (!btn) return;
      const item = btn.closest('.cl-item');
      try {
        await change('checklist.delete', { id: Number(item.dataset.id) });
        item.remove();
        refreshChecklist();
      } catch (err) {
        toast(err.message, 'error');
      }
    });

    $('#clForm').addEventListener('submit', async function (event) {
      event.preventDefault();
      const input = event.target.elements.text;
      const value = input.value.trim();
      if (!value) return;
      try {
        const result = await change('checklist.add', { ticket_id: t.id, text: value });
        checklistEl.insertAdjacentHTML('beforeend', checklistHTML(result.item));
        input.value = '';
        refreshChecklist();
      } catch (err) {
        toast(err.message, 'error');
      }
    });

    const commentsEl = $('#comments');
    commentsEl.addEventListener('click', async function (event) {
      const reactBtn = event.target.closest('[data-react]');
      if (reactBtn) {
        try {
          const result = await api('comment.react', { id: Number(reactBtn.dataset.react), emoji: reactBtn.dataset.emoji });
          updateCommentReactions(result.comment_id, result.reactions);
        } catch (err) {
          toast(err.message, 'error');
        }
        return;
      }
      const pickBtn = event.target.closest('[data-react-pick]');
      if (pickBtn) {
        try {
          const result = await api('comment.react', { id: Number(pickBtn.dataset.reactPick), emoji: pickBtn.dataset.emoji });
          updateCommentReactions(result.comment_id, result.reactions);
        } catch (err) {
          toast(err.message, 'error');
        }
        return;
      }
      const pickerToggle = event.target.closest('[data-react-picker-toggle]');
      if (pickerToggle) {
        const picker = pickerToggle.parentNode.querySelector('[data-react-picker]');
        if (picker) picker.hidden = !picker.hidden;
        return;
      }
      const replyBtn = event.target.closest('[data-comment-reply]');
      if (replyBtn) {
        const node = replyBtn.closest('.comment');
        const form = node.querySelector('.comment-reply-form');
        if (node.classList.contains('outside') && t.request) {
          setChannel('out');
          $('#commentForm textarea').focus();
        } else if (form) {
          form.hidden = false;
          const ta = form.querySelector('textarea');
          if (ta) ta.focus();
        }
        return;
      }
      const replyCancel = event.target.closest('[data-reply-cancel]');
      if (replyCancel) {
        const form = replyCancel.closest('.comment-reply-form');
        if (form) { form.hidden = true; form.reset(); }
        return;
      }
      const editBtn = event.target.closest('[data-comment-edit]');
      const cancelBtn = event.target.closest('[data-comment-cancel]');
      const saveBtn = event.target.closest('[data-comment-save]');
      if (editBtn || cancelBtn || saveBtn) {
        const node = (editBtn || cancelBtn || saveBtn).closest('.comment');
        const area = node.querySelector('.comment-edit-area');
        const textBox = node.querySelector('.comment-text');
        const actions = node.querySelector('.comment-edit-actions');
        const original = comments.find(function (c) { return c.id === Number(node.dataset.id); });
        if (editBtn) {
          area.value = node.dataset.raw !== undefined ? node.dataset.raw : (original ? original.text : '');
          area.hidden = false; actions.hidden = false; textBox.hidden = true;
          area.focus();
          return;
        }
        if (cancelBtn) {
          area.hidden = true; actions.hidden = true; textBox.hidden = false;
          return;
        }
        const value = area.value.trim();
        if (!value) return;
        saveBtn.disabled = true;
        try {
          const result = await change('comment.update', { id: Number(node.dataset.id), text: value });
          textBox.innerHTML = result.comment.html;
          node.dataset.raw = result.comment.text;
          if (result.comment.edited_at && !node.querySelector('.comment-edited')) {
            node.querySelector('.comment-head').insertAdjacentHTML('beforeend', '<span class="comment-edited">bearbeitet</span>');
          }
          area.hidden = true; actions.hidden = true; textBox.hidden = false;
        } catch (err) {
          toast(err.message, 'error');
        } finally {
          saveBtn.disabled = false;
        }
        return;
      }
      const btn = event.target.closest('[data-comment-delete]');
      if (!btn) return;
      const node = btn.closest('.comment');
      const sure = node.classList.contains('outside')
        ? askConfirm('Nachricht löschen?', 'Sie verschwindet hier und auf der Seite der Anfrage. Eine schon verschickte E-Mail lässt sich nicht zurückholen.')
        : askConfirm('Kommentar löschen?', 'Der Kommentar wird dauerhaft entfernt. Antworten darauf bleiben stehen.');
      if (!(await sure)) return;
      try {
        const removed = await change('comment.delete', { id: Number(node.dataset.id) });
        const dropComment = function (el) {
          if (!el) return;
          const thread = el.classList.contains('reply') ? null : el.closest('.comment-thread');
          (thread || el).remove();
        };
        if (removed.placeholder) {
          node.outerHTML = commentHTML({ id: Number(node.dataset.id), deleted: true });
        } else {
          dropComment(node);
          if (removed.removed_parent) dropComment(commentsEl.querySelector('.comment-deleted[data-id="' + Number(removed.removed_parent) + '"]'));
        }
        const commentCount = $('#commentCount');
        if (commentCount) commentCount.textContent = String(commentsEl.querySelectorAll('.comment:not(.comment-deleted)').length);
      } catch (err) {
        toast(err.message, 'error');
      }
    });

    // Bei Anfragen von außen: Bleibt der Kommentar im Projekt, oder geht er an die Person?
    let channel = '';
    const setChannel = function (next) {
      channel = next;
      commentDraft(t.id + '-an', next);
      const form = $('#commentForm');
      form.classList.toggle('outside', next === 'out');
      $$('[data-channel]', form).forEach(function (button) {
        button.classList.toggle('active', button.dataset.channel === next);
        button.setAttribute('aria-pressed', String(button.dataset.channel === next));
      });
      $('.channel-pick .hint', form).textContent = next === '' ? '' : t.request.by_mail ? 'Kommt per E-Mail an.' : 'Ohne E-Mail-Adresse: steht nur auf der Seite der Anfrage.';
      form.elements.text.placeholder = next === '' ? 'Kommentar schreiben …' : 'Antwort an ' + t.requester_name + ' …';
    };
    if (t.request) {
      setChannel(commentDraft(t.id) ? commentDraft(t.id + '-an') : '');
      $('.channel-pick').addEventListener('click', function (event) {
        const button = event.target.closest('[data-channel]');
        if (!button) return;
        setChannel(button.dataset.channel);
        $('#commentForm textarea').focus();
      });
    }

    $('#commentForm').addEventListener('submit', async function (event) {
      event.preventDefault();
      const area = event.target.elements.text;
      const send = $('[type="submit"]', event.target);
      const value = area.value.trim();
      if (!value || send.disabled) return;
      send.disabled = true;
      try {
        const to = channel;
        const result = await change('comment.add', { ticket_id: t.id, text: value, channel: to });
        if (to === 'out') {
          toast(t.request.by_mail ? 'Antwort an ' + t.requester_name + ' verschickt' : 'Antwort steht auf der Seite der Anfrage');
          setChannel('');
        }
        comments.push(result.comment);
        const empty = commentsEl.querySelector('p.muted');
        if (empty) empty.remove();
        commentsEl.insertAdjacentHTML('beforeend', commentHTML(result.comment));
        area.value = '';
        commentDraft(t.id, '');
        growField(area);
        showTab('comments');
        commentsEl.lastElementChild.scrollIntoView({ block: 'nearest' });
        const commentCount = $('#commentCount');
        if (commentCount) commentCount.textContent = String(commentsEl.querySelectorAll('.comment:not(.comment-deleted)').length);
        setWatchState(true);
      } catch (err) {
        toast(err.message, 'error');
      } finally {
        send.disabled = false;
      }
    });

    commentsEl.addEventListener('submit', async function (event) {
      const form = event.target.closest('.comment-reply-form');
      if (!form) return;
      event.preventDefault();
      const area = form.elements.text;
      const value = area.value.trim();
      if (!value) return;
      const parentNode = form.closest('.comment');
      const rootId = Number(parentNode.dataset.root || parentNode.dataset.id);
      const rootNode = commentsEl.querySelector('.comment:not(.reply)[data-id="' + rootId + '"]');
      try {
        const result = await change('comment.add', { ticket_id: t.id, text: value, parent_id: Number(parentNode.dataset.id) });
        comments.push(result.comment);
        if (rootNode) {
          let box = rootNode.nextElementSibling;
          if (!box || !box.classList.contains('comment-replies')) {
            box = document.createElement('div');
            box.className = 'comment-replies';
            rootNode.insertAdjacentElement('afterend', box);
          }
          box.hidden = false;
          box.insertAdjacentHTML('beforeend', commentHTML(result.comment, rootId));
        }
        form.reset();
        form.hidden = true;
        const commentCount = $('#commentCount');
        if (commentCount) commentCount.textContent = String(commentsEl.querySelectorAll('.comment:not(.comment-deleted)').length);
        setWatchState(true);
      } catch (err) {
        toast(err.message, 'error');
      }
    });

    const wikiLinksEl = $('#wikiLinks');
    const wikiSearchForm = $('#wikiSearchForm');
    const wikiResultsEl = $('#wikiResults');
    const refreshWikiCount = function () {
      const el = $('#wikiCount');
      if (el && wikiLinksEl) el.textContent = String(wikiLinksEl.querySelectorAll('.wiki-link').length);
    };
    if (wikiSearchForm && wikiResultsEl) {
      wikiSearchForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        const q = wikiSearchForm.elements.q.value.trim();
        if (!q) return;
        wikiResultsEl.innerHTML = '<p class="muted">Suche …</p>';
        try {
          const result = await api('wiki.search', { q: q });
          if (!result.hits || !result.hits.length) {
            wikiResultsEl.innerHTML = '<p class="muted">Keine Treffer.</p>';
            return;
          }
          wikiResultsEl.innerHTML = result.hits.map(function (h) {
            return '<div class="wiki-hit"><div class="wiki-hit-top"><a href="' + esc(h.url) + '" target="_blank" rel="noopener">' + esc(h.title || h.path || h.id) + '</a>' +
              '<button type="button" class="btn small ghost" data-wiki-add data-url="' + esc(h.url) + '" data-title="' + esc(h.title || h.path || '') + '">Verknüpfen</button></div>' +
              '<span class="wiki-hit-path">' + esc((h.space || '') + (h.path ? ' / ' + h.path : '')) + '</span>' +
              (h.snippet ? '<span class="wiki-hit-snippet">' + esc(h.snippet) + '</span>' : '') + '</div>';
          }).join('');
        } catch (err) {
          wikiResultsEl.innerHTML = '<p class="muted">' + esc(err.message) + '</p>';
        }
      });
    }
    const addWikiLink = async function (url, title) {
      const result = await api('wiki.link.add', { ticket_id: t.id, url: url, title: title });
      const empty = wikiLinksEl.querySelector('p.muted');
      if (empty) empty.remove();
      wikiLinksEl.insertAdjacentHTML('beforeend', wikiLinkHTML(result.link));
      refreshWikiCount();
    };
    const wikiManualForm = $('#wikiManualForm');
    if (wikiManualForm) {
      wikiManualForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        try {
          await addWikiLink(wikiManualForm.elements.url.value.trim(), wikiManualForm.elements.title.value.trim());
          wikiManualForm.reset();
        } catch (err) {
          toast(err.message, 'error');
        }
      });
    }
    if (wikiResultsEl) {
      wikiResultsEl.addEventListener('click', async function (event) {
        const btn = event.target.closest('[data-wiki-add]');
        if (!btn) return;
        btn.disabled = true;
        try {
          await addWikiLink(btn.dataset.url, btn.dataset.title || '');
          btn.textContent = 'Verknüpft';
        } catch (err) {
          btn.disabled = false;
          toast(err.message, 'error');
        }
      });
    }
    if (wikiLinksEl) {
      wikiLinksEl.addEventListener('click', async function (event) {
        const btn = event.target.closest('[data-wiki-remove]');
        if (!btn) return;
        try {
          await api('wiki.link.remove', { id: Number(btn.dataset.wikiRemove) });
          const row = btn.closest('.wiki-link');
          if (row) row.remove();
          if (!wikiLinksEl.querySelector('.wiki-link')) wikiLinksEl.innerHTML = noWikiLinks;
          refreshWikiCount();
        } catch (err) {
          toast(err.message, 'error');
        }
      });
    }

    $('#copyTicket').addEventListener('click', function () { copyTask(t.id, t.key, true); });

    Object.keys(PUT_AWAY).forEach(function (how) {
      const button = $('#' + how + 'Ticket');
      if (button) button.addEventListener('click', async function () {
        if (boardEl || softPage) {
          const projectId = boot.project_id;
          if (await closeTicket()) putAway(how, t.id, t.key, projectId);
          return;
        }
        try {
          await change(PUT_AWAY[how].action, { id: t.id });
          toastAfterReload(t.key + PUT_AWAY[how].done, projectUrl('archive') + PUT_AWAY[how].filter);
          $('#ticketDialog').close();
        } catch (err) {
          toast(err.message, 'error');
        }
      });
    });
    ['#restoreTicket', '#restoreTicketBanner'].forEach(function (sel) {
      const button = $(sel);
      if (button) button.addEventListener('click', async function () {
        try {
          await change('ticket.restore', { id: t.id });
          toast(t.key + ' ist wieder auf dem Board');
          await reloadTicket(t.id);
        } catch (err) {
          toast(err.message, 'error');
        }
      });
    });

    const newSketch = $('#newSketch');
    if (newSketch) {
      newSketch.addEventListener('click', async function () { if (await leaveTicket()) openSketchEditor(t.id, null); });
    }
    loadSketches(t.id);
    ticketFiles = data.files || [];
    renderFilesList(ticketFiles);
    renderEventsList(data.events || []);
    $('#fileInput').addEventListener('change', function (event) {
      attachFiles(Array.from(event.target.files), null);
      event.target.value = '';
    });
  }

  /* ---------------- Zeichnungen ---------------- */

  function updateAttachCount() {
    const total = $('#attachCount');
    if (!total) return;
    total.textContent = String(Number(($('#fileCount') || {}).textContent || 0));
  }

  function renderSketches(sketches) {
    const box = $('#sketches');
    const count = $('#sketchCount');
    if (!box) return;
    if (count) count.textContent = String(sketches.length);
    updateAttachCount();
    if (!sketches.length) {
      box.innerHTML = '<p class="muted tk-empty">Noch keine Zeichnung – mit „+ Zeichnung“ öffnet sich Excalidraw.</p>';
      return;
    }
    box.innerHTML = sketches.map(function (sketch) {
      const thumb = sketch.thumb
        ? '<img src="' + sketch.thumb + '" alt="">'
        : '<span class="sketch-empty">' + ICON.pen + '</span>';
      return '<button type="button" class="sketch-card" data-sketch="' + sketch.id + '">' +
        '<span class="sketch-thumb">' + thumb + '</span>' +
        '<span class="sketch-name">' + esc(sketch.name) + '</span>' +
        '<span class="sketch-time">' + esc(sketch.updated_ago) + '</span>' +
        '</button>';
    }).join('');
  }

  async function loadSketches(ticketId) {
    const box = $('#sketches');
    if (!box) return;
    try {
      const result = await api('sketch.list', { ticket_id: ticketId });
      renderSketches(result.sketches);
    } catch (err) {
      box.innerHTML = '<p class="muted">Zeichnungen konnten nicht geladen werden.</p>';
    }
  }

  /* ---------------- Dateien ---------------- */

  function fmtSize(bytes) {
    bytes = Number(bytes) || 0;
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB';
    if (bytes >= 1024) return Math.round(bytes / 1024) + ' KB';
    return bytes + ' B';
  }

  function fileItemHTML(file) {
    const canDelete = boot.me && (file.user_id === boot.me.id || boot.me.is_admin || boot.project_admin);
    const ext = (file.name.split('.').pop() || '?').slice(0, 4).toUpperCase();
    const thumb = file.is_image
      ? '<img src="' + esc(file.thumb || file.url) + '" alt="" loading="lazy">'
      : '<span class="file-icon">' + esc(ext) + '</span>';
    return '<li class="file-item" data-file-row="' + file.id + '">' +
      '<a class="file-main" href="' + esc(file.url) + '" target="_blank" rel="noopener">' +
        '<span class="file-thumb">' + thumb + '</span>' +
        '<span class="file-info"><span class="file-name">' + esc(file.name) + '</span>' +
        '<span class="file-meta">' + esc(fmtSize(file.size)) + ' · ' + esc(file.display_name || '—') + ' · ' + esc(file.ago) + '</span></span>' +
      '</a>' +
      (canDelete ? '<button type="button" class="icon-btn" data-file-delete="' + file.id + '" title="Datei löschen">' + ICON.x + '</button>' : '') +
      '</li>';
  }

  function renderFilesList(files) {
    const box = $('#files');
    const count = $('#fileCount');
    if (count) count.textContent = String(files.length);
    updateAttachCount();
    if (!box) return;
    box.innerHTML = files.length ? files.map(fileItemHTML).join('') : '<li class="muted">Noch keine Dateien.</li>';
    box.hidden = false;
  }

  function eventItemHTML(event) {
    return '<li class="event-item">' +
      '<span class="event-dot" style="--c:' + esc(event.color || '#8a8886') + '"></span>' +
      '<span class="event-text">' + esc(event.text) + '</span>' +
      '<span class="event-meta">' + esc(event.display_name || '—') + ' · ' + esc(event.ago) + '</span>' +
      '</li>';
  }

  function renderEventsList(events) {
    const box = $('#events');
    const count = $('#eventCount');
    if (count) count.textContent = String(events.length);
    if (!box) return;
    box.innerHTML = events.length ? events.map(eventItemHTML).join('') : '<li class="muted">Noch keine Änderungen.</li>';
  }

  /* Dateien an die offene Aufgabe hängen. Mit area stehen sie auch im Text: Bilder werden gezeigt, alles andere wird ein Link. */
  async function attachFiles(files, area) {
    const ticketId = currentTicketId;
    const send = area && area.form ? $('[type="submit"]', area.form) : null;
    if (send) send.disabled = true; // sonst ginge der Text ohne die Datei raus
    const busy = toast(files.length > 1 ? 'Dateien werden hochgeladen …' : 'Datei wird hochgeladen …', 'busy');
    try {
      for (const file of files) {
        const max = /^image\/(jpeg|png|webp)$/.test(file.type) ? 15 : 5; // Fotos verkleinert der Server
        if (file.size > max * 1048576) throw new Error('„' + file.name + '“ ist zu groß. Erlaubt sind 5 MB, bei Fotos 15 MB.');
        const form = new FormData();
        form.append('ticket_id', String(ticketId));
        form.append('file', file);
        const response = await fetch(apiUrl('file.upload'), { method: 'POST', headers: { 'X-CSRF-Token': csrf }, body: form });
        const result = await response.json().catch(function () { return {}; });
        if (!result.ok) throw new Error(result.error || 'Das Hochladen hat nicht geklappt.');
        if (currentTicketId !== ticketId) return; // inzwischen ist eine andere Aufgabe offen
        ticketFiles.unshift(result.file);
        renderFilesList(ticketFiles);
        if (area) {
          const before = area.value.slice(0, area.selectionStart);
          const text = (/\S$/.test(before) ? '\n' : '') + (result.file.is_image ? '!' : '') +
            '[' + result.file.name.replace(/\[/g, '(').replace(/\]/g, ')') + '](' + result.file.url + ')';
          const caret = area.selectionStart + text.length;
          replaceText(area, area.selectionStart, area.selectionEnd, text, caret, caret);
        }
      }
      toast(files.length > 1 ? 'Dateien angehängt' : 'Datei angehängt');
    } catch (err) {
      toast(err.message, 'error');
    } finally {
      if (busy) busy.hide();
      if (send) send.disabled = false;
    }
  }

  /* Dateien aussuchen lassen und in den Text setzen */
  function pickFiles(area) {
    const input = document.createElement('input');
    input.type = 'file';
    input.multiple = true;
    input.hidden = true;
    area.after(input); // iOS meldet die Auswahl nur, wenn das Feld auf der Seite steht
    input.addEventListener('cancel', function () { input.remove(); });
    input.addEventListener('change', function () {
      const files = Array.from(input.files);
      input.remove();
      attachFiles(files, area);
    });
    input.click();
  }

  function openSketchEditor(ticketId, sketchId, fromCard) {
    const url = 'draw.php?ticket=' + encodeURIComponent(ticketId) + (sketchId ? '&sketch=' + encodeURIComponent(sketchId) : '');
    window.location.href = url;
  }

  /* ---------------- Neues Ticket ---------------- */

  function updateCreateType() {
    const form = $('#createTicketForm');
    const fields = form.elements;
    const isEpic = fields.issue_type.value === 'epic';
    fields.epic_id.disabled = isEpic;
    if (isEpic) fields.epic_id.value = '';
    fields.epic_id.closest('.create-epic-field').hidden = isEpic;
    $('#createTitle').textContent = isEpic ? 'Neues Epic' : 'Neue Aufgabe';
    $('button[type=submit]', form).textContent = isEpic ? 'Epic anlegen' : 'Aufgabe anlegen';
    fields.title.placeholder = isEpic ? 'Worum geht es im Epic?' : 'Worum geht es?';
  }

  /* Auswahllisten des Projekts, das gerade gilt */
  function fillCreateLists(preset) {
    const fields = $('#createTicketForm').elements;
    fields.bucket_id.innerHTML = boot.buckets.map(function (b) {
      return '<option value="' + b.id + '">' + esc(b.name) + '</option>';
    }).join('');
    if (preset.bucket_id) fields.bucket_id.value = String(preset.bucket_id);

    fields.assignee_id.innerHTML = '<option value="">Niemand</option>' + boot.users.map(function (u) {
      return '<option value="' + u.id + '">' + esc(u.display_name) + (u.is_active ? '' : ' (inaktiv)') + '</option>';
    }).join('');
    fields.assignee_id.value = preset.assignee_id ? String(preset.assignee_id) : '';
    if (fields.assignee_id.selectedIndex < 0) fields.assignee_id.value = ''; // gehört nicht zu diesem Projekt
    enhanceUserSelect(fields.assignee_id);
    fields.assignee_id.dispatchEvent(new Event('kanban:refresh'));

    fields.epic_id.innerHTML = '<option value="">Kein Epic</option>' + boot.epics.map(function (epic) {
      return '<option value="' + epic.id + '">' + esc(epic.title) + '</option>';
    }).join('');
    if (preset.epic_id) fields.epic_id.value = String(preset.epic_id);

    const chosen = preset.label_ids || [];
    $('#createLabels').innerHTML = boot.labels.map(function (label) {
      return '<button type="button" class="label-toggle' + (chosen.indexOf(label.id) !== -1 ? ' selected' : '') + '" data-create-label="' + label.id + '" style="--c:' + esc(label.color) + '">' + esc(label.name) + '</button>';
    }).join('') || NO_LABELS;
  }

  let createFrom = null; // Projekt der Seite, solange im Fenster ein anderes gewählt ist

  function leaveCreateProject() {
    if (createFrom) Object.assign(boot, createFrom);
    createFrom = null;
  }

  function openCreateTicket(preset) {
    if (!boot.project_id) return; // noch in keinem Projekt
    const form = $('#createTicketForm');
    form.reset();
    const fields = form.elements;
    fields.project_id.innerHTML = boot.projects.map(function (project) {
      return '<option value="' + project.id + '"' + (project.id === boot.project_id ? ' selected' : '') + '>' + esc(project.name) + '</option>';
    }).join('');
    fields.project_id.hidden = boot.projects.length < 2;
    fillCreateLists(preset);
    fields.title.value = preset.title || '';
    form.dataset.quick = preset.quick ? '1' : '';
    if (preset.priority) fields.priority.value = preset.priority;
    fields.due_date.value = preset.due_date || '';
    fields.repeat.dataset.repeat = '';
    fields.issue_type.value = preset.is_epic ? 'epic' : 'task';
    $('#createMore').open = !!(preset.epic_id || (preset.priority && preset.priority !== 'normal') || (preset.label_ids || []).length);

    updateCreateType();
    $('#createTicketDialog').showModal();
    window.setTimeout(function () { fields.title.focus(); }, 30);
  }

  const createForm = $('#createTicketForm');
  if (createForm) {
    createForm.elements.issue_type.addEventListener('change', updateCreateType);
    createForm.elements.project_id.addEventListener('change', async function () {
      const fields = createForm.elements;
      const submit = $('button[type=submit]', createForm);
      const from = createFrom || projectContext();
      submit.disabled = true;
      try {
        await enterProject(fields.project_id.value);
        createFrom = from;
        fillCreateLists({ assignee_id: fields.assignee_id.value });
      } catch (err) {
        fields.project_id.value = String(boot.project_id);
        toast(err.message, 'error');
      }
      submit.disabled = false;
    });
    $('#createTicketDialog').addEventListener('close', leaveCreateProject);

    $('#createLabels').addEventListener('click', function (event) {
      const btn = event.target.closest('[data-create-label]');
      if (btn) btn.classList.toggle('selected');
    });

    createForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const fields = createForm.elements;
      const isEpic = fields.issue_type.value === 'epic';
      const data = {
        bucket_id: Number(fields.bucket_id.value),
        title: fields.title.value.trim(),
        description: fields.description.value,
        summary: fields.summary.value,
        priority: fields.priority.value,
        assignee_id: fields.assignee_id.value ? Number(fields.assignee_id.value) : null,
        start_date: fields.start_date.value || null,
        due_date: fields.due_date.value || null,
        repeat: fields.repeat.value,
        is_epic: isEpic ? 1 : 0,
        issue_type: isEpic ? 'task' : fields.issue_type.value,
        epic_id: isEpic || !fields.epic_id.value ? null : Number(fields.epic_id.value)
      };
      if (!data.title) return;

      const checklistLines = fields.checklist.value
        .split(/\r?\n/)
        .map(function (line) { return line.trim(); })
        .filter(Boolean)
        .slice(0, 30);

      const labelIds = $$('#createLabels .label-toggle.selected').map(function (btn) {
        return Number(btn.dataset.createLabel);
      });

      const submit = createForm.querySelector('button[type=submit]');
      if (submit) submit.disabled = true;
      try {
        const created = await api('ticket.create', data);
        if (labelIds.length) {
          try {
            await api('ticket.labels.set', { ticket_id: created.id, label_ids: labelIds });
          } catch (labelError) {
            toast(labelError.message, 'error');
          }
        }
        for (let i = 0; i < checklistLines.length; i++) {
          try {
            await api('checklist.add', { ticket_id: created.id, text: checklistLines[i].slice(0, 300) });
          } catch (itemError) {
            toast(itemError.message, 'error');
            break;
          }
        }
        const projectId = boot.project_id;
        const elsewhere = createFrom && createFrom.project_id !== projectId;
        const address = ticketShortPathForKey(created.key);
        if (submit) submit.disabled = false;
        $('#createTicketDialog').close();
        leaveCreateProject();
        if (softPage) {
          toast(created.key + ' angelegt', 'ok', { label: 'Öffnen', run: function () { openTicket(created.id, false, projectId); } });
          refreshPage();
          return;
        }
        if (!boardEl) {
          toastAfterReload(created.key + ' angelegt', address);
          window.location.reload();
          return;
        }
        if (createForm.dataset.quick) closeQuickAdd();
        if (elsewhere) {
          toast(created.key + ' angelegt', 'ok', openLink(address));
          return;
        }
        await refreshBoard(true);
        showNewCard(created);
      } catch (err) {
        toast(err.message, 'error');
        if (submit) submit.disabled = false;
      }
    });
  }

  /* ---------------- Buckets ---------------- */

  let bucketEditId = null;

  function openBucketDialog(bucket) {
    bucketEditId = bucket ? Number(bucket.id) : null;
    const form = $('#bucketForm');
    if (!form) return;
    form.reset();
    const fields = form.elements;
    $('#bucketTitle').textContent = bucket ? 'Spalte bearbeiten' : 'Neue Spalte';
    fields.name.value = bucket ? bucket.name : '';
    fields.color.value = bucket ? bucket.color : palette[0];
    if (fields.is_done) fields.is_done.checked = bucket ? !!Number(bucket.is_done) : false;
    if (fields.wip_limit) fields.wip_limit.value = bucket ? String(Number(bucket.wip_limit) || 0) : '0';
    const wipBox = $('#bucketWip');
    if (wipBox) wipBox.open = !!(bucket && Number(bucket.wip_limit) > 0);

    const suggestionSelect = fields.wip_suggest;
    const suggestionHint = $('#wipSuggestHint');
    const activeUsers = (boot.users || []).filter(function (user) { return user.is_active; }).length;
    const bucketAssignees = bucket ? Number(bucket.assignee_count || 0) : 0;

    function updateWipSuggestion() {
      if (!suggestionHint) return;
      const mode = suggestionSelect ? suggestionSelect.value : '';
      if (mode === 'active') {
        const value = Math.max(1, activeUsers * 2);
        if (fields.wip_limit) fields.wip_limit.value = String(value);
        suggestionHint.textContent = activeUsers + ' aktive Nutzer × 2 = ' + value + '. Epics zählen nicht mit.';
      } else if (mode === 'assignees') {
        if (bucketAssignees <= 0) {
          suggestionHint.textContent = 'In dieser Spalte hat noch niemand Aufgaben.';
          return;
        }
        const value = Math.max(1, bucketAssignees * 2);
        if (fields.wip_limit) fields.wip_limit.value = String(value);
        suggestionHint.textContent = bucketAssignees + ' Bearbeiter × 2 = ' + value + '. Epics zählen nicht mit.';
      } else {
        suggestionHint.textContent = 'Epics zählen nicht mit.';
      }
    }

    if (suggestionSelect) {
      suggestionSelect.value = '';
      suggestionSelect.onchange = updateWipSuggestion;
    }
    if (fields.wip_limit) {
      fields.wip_limit.oninput = function () {
        if (suggestionSelect) suggestionSelect.value = '';
        if (suggestionHint) suggestionHint.textContent = 'Epics zählen nicht mit.';
      };
    }
    updateWipSuggestion();
    renderSwatches($('#bucketSwatches'), fields.color);
    $('#bucketDialog').showModal();
    window.setTimeout(function () { fields.name.focus(); }, 30);
  }

  const bucketForm = $('#bucketForm');
  if (bucketForm) {
    bucketForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const fields = bucketForm.elements;
      const data = {
        name: fields.name.value.trim(),
        color: fields.color.value,
        is_done: fields.is_done && fields.is_done.checked ? 1 : 0,
        wip_limit: Number(fields.wip_limit ? fields.wip_limit.value : 0) || 0
      };
      if (!data.name) return;
      try {
        if (bucketEditId) {
          await api('bucket.update', Object.assign({ id: bucketEditId }, data));
        } else {
          await api('bucket.create', data);
        }
        $('#bucketDialog').close();
        refreshBoard(true);
      } catch (err) {
        toast(err.message, 'error');
      }
    });
  }

  let moveBucketId = null;

  function openMoveDialog(id, count) {
    moveBucketId = id;
    const form = $('#moveForm');
    if (!form) return;
    const others = boot.buckets.filter(function (b) { return b.id !== id; });
    form.elements.target.innerHTML = others.map(function (b) {
      return '<option value="' + b.id + '">' + esc(b.name) + '</option>';
    }).join('');
    $('#moveCount').textContent = String(count);
    $('#moveDialog').showModal();
  }

  const moveForm = $('#moveForm');
  if (moveForm) {
    moveForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      try {
        await api('bucket.delete', { id: moveBucketId, move_to: Number(moveForm.elements.target.value) });
        $('#moveDialog').close();
        refreshBoard(true);
      } catch (err) {
        toast(err.message, 'error');
      }
    });
  }

  async function deleteBucket(id) {
    if (!(await askConfirm('Spalte löschen?', 'Liegen noch Aufgaben darin, folgt die Frage, wohin sie sollen.', 'Löschen'))) return;
    try {
      await api('bucket.delete', { id: id });
      refreshBoard(true);
    } catch (err) {
      if (err.code === 'tickets_exist') {
        openMoveDialog(id, (err.data && err.data.count) || 0);
        return;
      }
      toast(err.message, 'error');
    }
  }

  /* ---------------- Nutzer ---------------- */

  async function openUserDialog(id) {
    const form = $('#userForm');
    if (!form) return;
    form.reset();
    const fields = form.elements;
    fields.id.value = id || '';
    $('#userDialogTitle').textContent = id ? 'Konto bearbeiten' : 'Neues Konto';
    $('#pwHint').textContent = id ? 'leer lassen = unverändert' : 'mindestens 8 Zeichen';
    fields.password.required = !id;

    let user = { display_name: '', username: '', email: '', color: palette[0], is_admin: 0, is_active: 1, notify_email: 1 };
    if (id) {
      try {
        const result = await api('user.get', { id: id });
        user = result.user;
      } catch (err) {
        toast(err.message, 'error');
        return;
      }
    }

    fields.display_name.value = user.display_name;
    fields.username.value = user.username;
    fields.email.value = user.email || '';
    fields.color.value = user.color;
    fields.role.value = user.is_admin ? 'admin' : 'member';
    fields.is_active.checked = !!user.is_active;
    fields.notify_email.checked = user.notify_email === undefined ? true : !!user.notify_email;
    renderSwatches($('#userSwatches'), fields.color);
    $('#userDialog').showModal();
    window.setTimeout(function () { fields.display_name.focus(); }, 30);
  }

  const userForm = $('#userForm');
  if (userForm) {
    userForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const fields = userForm.elements;
      const id = fields.id.value ? Number(fields.id.value) : null;
      const data = {
        display_name: fields.display_name.value.trim(),
        username: fields.username.value.trim(),
        email: fields.email.value.trim(),
        color: fields.color.value,
        is_admin: fields.role.value === 'admin',
        is_active: fields.is_active.checked,
        notify_email: fields.notify_email.checked
      };
      if (fields.password.value) data.password = fields.password.value;
      try {
        if (id) {
          await api('user.update', Object.assign({ id: id }, data));
        } else {
          await api('user.create', data);
        }
        window.location.reload();
      } catch (err) {
        toast(err.message, 'error');
      }
    });
  }

  /* ---------------- Board ohne Neuladen ----------------
     Filter, Suche und Änderungen holen die Seite im Hintergrund und tauschen nur das Board aus.
     Scrollstelle, Fokus, aufgeklappte Checklisten und die Schnelleingabe bleiben stehen. */

  const boardEl = $('#board');
  let boardRun = 0;               // nur die jüngste Anfrage zählt
  let boardPending = false;       // Änderung wartet, bis niemand mehr tippt oder zieht
  let boardTimer = 0;
  let dragCard = null;
  let dragColumn = null;
  let justDragged = false;

  function boardBusy() {
    if (dragCard || dragColumn || popMenu || modalOpen()) return true;
    const el = document.activeElement;
    return !!(el && boardEl.contains(el) && el.matches('textarea, select, input:not([type="checkbox"])'));
  }

  async function fetchBoard(url) {
    const res = await fetch(url, { credentials: 'same-origin', headers: { 'X-Live': '1' } });
    const doc = res.ok ? new DOMParser().parseFromString(await res.text(), 'text/html') : null;
    if (!doc || !doc.getElementById('board')) throw new Error('Das Board antwortet gerade nicht.');
    return doc;
  }

  /* Personen, Spalten, Labels und Epics aus einer frisch geholten Seite übernehmen */
  function takeBoot(doc) {
    const next = JSON.parse(doc.getElementById('boot').textContent);
    const page = ticketFrom || boot;
    if (next.project_id !== page.project_id) return;
    ['users', 'buckets', 'labels', 'epics', 'ticketNumbers'].forEach(function (name) { page[name] = next[name]; });
  }

  function applyBoard(doc) {
    const fresh = doc.getElementById('board');
    const active = document.activeElement || document.body;
    const activeCard = boardEl.contains(active) ? active.closest('.card') : null;
    const focusOn = active.dataset.checkId ? '[data-check-id="' + active.dataset.checkId + '"]'
      : activeCard ? '.card[data-id="' + activeCard.dataset.id + '"]'
      : active.dataset.tool ? '[data-tool="' + active.dataset.tool + '"]' : '';
    const typing = active === quickField ? [quickField.selectionStart, quickField.selectionEnd] : null;
    const quickColumn = quickAdd.isConnected ? quickAdd.closest('.column').dataset.bucket : '';
    const scrollX = boardEl.scrollLeft;
    const scrollY = window.scrollY;

    boardEl.innerHTML = fresh.innerHTML;
    boardEl.className = fresh.className;
    ['laneMode', 'filterWho', 'filterLabel'].forEach(function (name) { boardEl.dataset[name] = fresh.dataset[name] || ''; });

    const bar = $('#boardToolbar');
    const freshBar = doc.getElementById('boardToolbar');
    const search = $('input[type="search"]', bar);
    const moreOpen = !!$('.people-more[open]', bar);
    $$('input[type="hidden"]', bar).forEach(function (el) { el.remove(); });
    $$('input[type="hidden"]', freshBar).forEach(function (el) { search.form.prepend(document.importNode(el)); });
    if (search !== active) search.value = $('input[type="search"]', freshBar).value;
    $('.board-tools', bar).innerHTML = $('.board-tools', freshBar).innerHTML;
    if (moreOpen && $('.people-more', bar)) $('.people-more', bar).open = true;
    $('#boardNotes').innerHTML = doc.getElementById('boardNotes').innerHTML;

    takeBoot(doc);
    if (quickColumn) placeQuickAdd(quickColumn);
    applyCardFolds();
    buildColumnJump();
    applyLaneCollapse();
    alignLanes();
    highlightTerms(boardEl);
    markOpenCard(currentTicketId);
    syncOpenTicket();
    boardEl.scrollLeft = scrollX;
    window.scrollTo(0, scrollY);
    if (typing) {
      quickField.focus({ preventScroll: true });
      quickField.setSelectionRange(typing[0], typing[1]);
    } else if (focusOn && $(focusOn)) {
      $(focusOn).focus({ preventScroll: true });
    }
  }

  /* force: eigene Änderung, sofort zeigen – sonst erst, wenn niemand mitten in etwas steckt */
  async function refreshBoard(force) {
    if (!boardEl) return;
    window.clearTimeout(boardTimer);
    boardPending = false;
    const run = ++boardRun;
    try {
      const doc = await fetchBoard(pageUrl);
      if (run !== boardRun) return;
      if (dragCard || dragColumn || (!force && boardBusy())) boardPending = true; else applyBoard(doc);
    } catch (e) {
      boardPending = true;
    }
  }

  function refreshBoardSoon() {
    window.clearTimeout(boardTimer);
    boardTimer = window.setTimeout(refreshBoard, 350);
  }

  /* Filter ändern; keepHistory für „Zurück“ und für jeden Buchstaben in der Suche */
  async function loadBoard(href, keepHistory) {
    const url = new URL(href, window.location.href);
    const source = url.href;
    url.searchParams.delete('lanes'); // merkt sich der Server
    pageUrl = url.href;
    if (!currentTicketId) window.history[keepHistory ? 'replaceState' : 'pushState'](null, '', pageUrl);
    boardEl.classList.add('is-loading');
    const run = ++boardRun;
    try {
      const doc = await fetchBoard(source);
      if (run !== boardRun) return;
      applyBoard(doc);
      const hit = $('.card', boardEl);
      // am Handy ist nur eine Spalte zu sehen: von einer leeren zur ersten mit Treffern
      if (hit && columnJump.offsetHeight && !$('.card', currentColumn())) boardEl.scrollLeft = columnLeft(hit.closest('.column'));
    } catch (e) {
      window.location.href = source;
    }
  }

  /* ---------------- Mein Tag, Briefkasten, Liste und Kalender ohne Neuladen ----------------
     Teile mit data-part werden gegen frische vom Server getauscht. */

  const softPage = document.body.dataset.livePage === 'soft';
  const afterSwap = [];       // was nach dem Tausch noch einmal gelten muss, z. B. der Personenfilter im Kalender
  let pageRun = 0;
  let pageTimer = 0;
  let pagePending = false;    // Änderung wartet, bis niemand mehr tippt

  /* Eine offene Auswahl oder ein Titel in Arbeit hängt an einer Zeile, die der Tausch ersetzen würde */
  function partBusy() {
    return !!$('.list-title') || !!(popMenu && popMenu.anchor.closest('[data-part]'));
  }

  async function refreshPage() {
    window.clearTimeout(pageTimer);
    const run = ++pageRun;
    const query = $('#jqlInput');
    const headers = { 'X-Live': '1' };
    if (query) headers['X-Jql'] = base64Url(query.defaultValue); // die Abfrage dieses Tabs
    pagePending = false;
    try {
      const res = await fetch(pageUrl, { credentials: 'same-origin', headers: headers });
      const doc = res.ok ? new DOMParser().parseFromString(await res.text(), 'text/html') : null;
      if (run !== pageRun || !doc || doc.body.dataset.view !== document.body.dataset.view) return;
      if (partBusy()) pagePending = true; else applyPage(doc);
    } catch (e) {
      pagePending = true;
    }
  }

  function refreshPageSoon() {
    window.clearTimeout(pageTimer);
    pageTimer = window.setTimeout(refreshPage, 350);
  }

  /* Nach eigenen Änderungen */
  function refreshView() {
    return boardEl ? refreshBoard(true) : refreshPage();
  }

  function applyPage(doc) {
    const active = document.activeElement || document.body;
    const task = active.closest('[data-task]');
    const row = active.closest('tr[data-id]');
    const focusOn = task ? '[data-task="' + task.dataset.task + '"] ' + (active.matches('.day-check') ? '.day-check' : '.day-open')
      : row ? 'tr[data-id="' + row.dataset.id + '"] ' + (active.dataset.cell ? '[data-cell="' + active.dataset.cell + '"]' : active.matches('.search-check') ? '.search-check' : '.search-title')
      : '';
    const adding = $('#dayAdd');
    const keepAdding = adding && (adding.contains(active) || adding.elements.title.value);
    const folds = $$('[data-fold][open]').map(function (fold) { return fold.dataset.fold; });
    const scrollY = window.scrollY;

    $$('[data-part]').forEach(function (part) {
      const fresh = doc.querySelector('[data-part="' + part.dataset.part + '"]');
      if (fresh) part.replaceWith(document.importNode(fresh, true));
    });
    $$('[data-count]').forEach(function (el, i) {
      const fresh = doc.querySelectorAll('[data-count]')[i];
      if (!fresh || fresh.dataset.count !== el.dataset.count) return;
      el.hidden = fresh.hidden;
      el.textContent = fresh.textContent;
    });

    takeBoot(doc);
    folds.forEach(function (name) {
      const fold = $('[data-fold="' + name + '"]');
      if (fold) fold.open = true;
    });
    if (keepAdding && $('#dayAdd')) $('#dayAdd').replaceWith(adding); // Angefangenes bleibt stehen
    else pickDayProject();
    afterSwap.forEach(function (run) { run(); });
    markOpenCard(currentTicketId);
    window.scrollTo(0, scrollY);
    if (adding && adding.contains(active)) active.focus({ preventScroll: true });
    else if (focusOn && $(focusOn)) $(focusOn).focus({ preventScroll: true });
  }

  /* „Aufgabe für heute“ merkt sich das zuletzt benutzte Projekt */
  const DAY_PROJECT = 'kanban-day-project';

  function pickDayProject() {
    const select = $('#dayAdd select');
    let last = '';
    try { last = localStorage.getItem(DAY_PROJECT); } catch (e) { /* dann das aktuelle */ }
    if (select && last && $('option[value="' + Number(last) + '"]', select)) select.value = last;
  }
  pickDayProject();

  document.addEventListener('submit', async function (event) {
    if (event.target.id !== 'dayAdd') return;
    event.preventDefault();
    const field = event.target.elements.title;
    const project = event.target.elements.project;
    const title = field.value.trim();
    if (!title) return;
    field.value = ''; // gleich weitertippen
    field.focus();
    try {
      await api('ticket.create', {
        title: title, bucket_id: Number(project.selectedOptions[0].dataset.bucket), assignee_id: me.id, due_date: dayFromNow(0)
      }, Number(project.value));
      try { localStorage.setItem(DAY_PROJECT, project.value); } catch (e) { /* gilt dann nur jetzt */ }
    } catch (err) {
      if (!field.value) field.value = title;
      toast(err.message, 'error');
    }
    refreshPage();
  });

  /* Haken in „Mein Tag“: in die erste „erledigt“-Spalte und wieder zurück */
  async function checkDayTask(button) {
    const row = button.closest('[data-task]');
    const id = Number(row.dataset.task);
    const projectId = Number($('[data-open]', row).dataset.project);
    const done = row.classList.toggle('is-done');
    button.disabled = true;
    try {
      const title = $('.day-title > span:last-child', row).textContent;
      await moveTask(id, Number(button.dataset.dayCheck), '„' + title + '“ ' + (done ? 'erledigt' : 'wieder offen'), projectId);
    } catch (err) {
      toast(err.message, 'error');
    }
    refreshPage();
  }

  /* ---------------- Briefkasten ---------------- */

  function showNoteRead(note, read) {
    note.classList.toggle('unread', !read);
    $('[data-note-toggle]', note).title = read ? 'Als ungelesen markieren' : 'Als gelesen markieren';
  }

  /* Mit der Aufgabe sind auch die Einträge zu ihr gelesen */
  function ticketSeen(id, nav) {
    $$('[data-note-ticket="' + id + '"]').forEach(function (note) { showNoteRead(note, true); });
    setCounts(nav);
  }

  async function toggleNote(note) {
    const read = note.classList.contains('unread');
    showNoteRead(note, read);
    try {
      setCounts((await api('notification.read', { id: Number(note.dataset.note), read: read })).nav);
    } catch (err) {
      showNoteRead(note, !read);
      toast(err.message, 'error');
    }
  }

  async function readAllNotes() {
    try {
      setCounts((await api('notification.read_all')).nav);
    } catch (err) {
      toast(err.message, 'error');
    }
    refreshPage();
  }

  let searchTimer = 0;
  function searchBoard() {
    window.clearTimeout(searchTimer);
    const url = new URL('index.php', pageUrl);
    new FormData($('#boardToolbar .searchbox')).forEach(function (value, name) {
      if (value.trim()) url.searchParams.set(name, value.trim());
    });
    loadBoard(url.href, true);
  }

  if (boardEl) {
    document.addEventListener('click', function (event) {
      const link = event.target.closest('#boardToolbar a[href]');
      if (!link || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      if (link.matches('.person-chip, .chip')) link.classList.toggle('active'); // sofort zeigen, der Server folgt
      loadBoard(link.href);
    });
    document.addEventListener('click', function (event) {
      const more = $('.people-more[open]');
      if (more && !more.contains(event.target)) more.open = false;
    });
    $('#boardToolbar').addEventListener('input', function () {
      window.clearTimeout(searchTimer);
      searchTimer = window.setTimeout(searchBoard, 300);
    });
    $('#boardToolbar').addEventListener('submit', function (event) {
      event.preventDefault();
      searchBoard();
    });
  }

  /* ---------------- Rückgängig ---------------- */

  let lastUndo = null;
  let undoToast = null;

  /* Ohne Text gibt es keine Meldung, nur Strg+Z */
  function offerUndo(text, run) {
    if (undoToast) undoToast.hide();
    lastUndo = run;
    undoToast = text ? toast(text, 'ok', { label: 'Rückgängig', run: undoLast }) : null;
  }

  async function undoLast() {
    const run = lastUndo;
    if (!run) return;
    lastUndo = null;
    if (undoToast) undoToast.hide();
    undoToast = null;
    try {
      await run();
      toast('Rückgängig gemacht');
    } catch (err) {
      toast(err.message, 'error');
    }
    refreshView();
  }

  document.addEventListener('keydown', function (event) {
    if (!lastUndo || !(event.ctrlKey || event.metaKey) || event.shiftKey || event.altKey || event.key.toLowerCase() !== 'z') return;
    if (modalOpen() || event.target.isContentEditable || event.target.matches('textarea, select, input:not([type="checkbox"])')) return;
    event.preventDefault();
    undoLast();
  });

  /* ---------------- Wiederholen ----------------
     Die Auswahl steht einmal im Fenster „Neue Aufgabe“ (repeat_choices in PHP), Aufgabe und Liste holen sie sich dort. */

  const REPEAT_UNITS = { d: 'Tage', w: 'Wochen', m: 'Monate', y: 'Jahre' };

  function repeatChoices(current) {
    const choices = $$('#createTicketForm [name="repeat"] option').map(function (option) { return [option.value, option.textContent]; });
    if (current && !choices.some(function (choice) { return choice[0] === current; })) {
      choices.splice(-1, 0, [current, 'Alle ' + parseInt(current, 10) + ' ' + REPEAT_UNITS[current.slice(-1)]]);
    }
    return choices;
  }

  function repeatLabel(rule) {
    return repeatChoices(rule).find(function (choice) { return choice[0] === rule; })[1];
  }

  /* Für die Meldung, wenn beim Erledigen die nächste Aufgabe entstanden ist */
  function repeatText(result) {
    const next = (result && result.repeated) || [];
    if (next.length > 1) return '. ' + next.length + ' davon wiederholen sich, die nächsten sind angelegt';
    return next.length ? '. Nächste: ' + next[0].key + (next[0].due ? ', fällig ' + dayLabel(next[0].due) : '') : '';
  }

  /* „Eigener Abstand …“: alle 6 Wochen */
  function askInterval(anchor, onPick) {
    openPop(anchor, '<form class="pop-form pop-interval"><span>Alle</span>' +
      '<span class="field"><input type="number" name="count" min="1" max="99" value="4" required inputmode="numeric" aria-label="Anzahl"></span>' +
      '<span class="field"><select name="unit" aria-label="Einheit">' + Object.keys(REPEAT_UNITS).map(function (unit) {
        return '<option value="' + unit + '"' + (unit === 'w' ? ' selected' : '') + '>' + REPEAT_UNITS[unit] + '</option>';
      }).join('') + '</select></span><button type="submit" class="btn primary">Übernehmen</button></form>');
    if (!popMenu) return;
    const form = $('form', popMenu.el);
    form.elements.count.select();
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      closePop(true);
      onPick(Number(form.elements.count.value) + form.elements.unit.value);
    });
  }

  // Erst nachfragen: Wer auf das Feld hört, erfährt nur die fertige Regel
  document.addEventListener('change', function (event) {
    const select = event.target;
    if (!select.matches('select[data-repeat]')) return;
    if (select.value !== 'own') {
      select.dataset.repeat = select.value;
      return;
    }
    event.stopImmediatePropagation();
    select.value = select.dataset.repeat;
    askInterval(select, function (rule) {
      select.innerHTML = repeatOptionsHTML(rule);
      select.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }, true);

  function repeatOptionsHTML(current) {
    return repeatChoices(current).map(function (choice) {
      return '<option value="' + choice[0] + '"' + (choice[0] === current ? ' selected' : '') + '>' + esc(choice[1]) + '</option>';
    }).join('');
  }

  /* ---------------- Karten verschieben ---------------- */

  function clearDropStyles() {
    $$('.drop-target').forEach(function (el) { el.classList.remove('drop-target'); });
    $$('.drop-before').forEach(function (el) { el.classList.remove('drop-before'); });
  }

  /* Aufgaben einer Spalte ohne Epics, samt der gerade weggefilterten */
  function countColumnTasks(column) {
    return $$('.card:not(.card-epic)', column).length + Number(column.dataset.tasksHidden || 0);
  }

  function recountColumns() {
    $$('.column', boardEl).forEach(function (column) {
      const cards = $$('.card', column).length;
      $('.column-head .count', column).textContent = String(cards);

      const limit = Number(column.dataset.wipLimit || 0);
      const badge = $('.wip-badge', column);
      if (limit && badge) {
        const tasks = countColumnTasks(column);
        badge.textContent = tasks + '/' + limit;
        badge.classList.toggle('full', tasks === limit);
        badge.classList.toggle('over', tasks > limit);
        badge.title = 'WIP-Limit: ' + limit + ' Aufgaben · ' + tasks + ' in dieser Spalte';
      }
      syncColumnPill(column);

      $$('.lane', column).forEach(function (lane) {
        $('.lane-count', lane).textContent = String($$('.card', lane).length);
      });
      $$('.cards:not([data-lane])', column).forEach(function (list) {
        const empty = $('.empty-col', list);
        if (cards && empty) empty.remove();
        else if (!cards && !empty) list.insertAdjacentHTML('beforeend', '<p class="empty-col">Keine Aufgaben</p>');
      });
    });
    alignLanes();
  }

  document.addEventListener('dragstart', function (event) {
    const card = event.target.closest && event.target.closest('.card'); // markierter Text hat kein closest
    if (!card) return;
    if (event.target.closest('input, textarea, select, button, label, form')) return;
    closePop(false);
    cardTools.remove();
    dragCard = card;
    card.classList.add('dragging');
    try {
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', card.dataset.id);
    } catch (e) { /* ignore */ }
  });

  document.addEventListener('dragend', function () {
    if (!dragCard) return;
    dragCard.classList.remove('dragging');
    dragCard = null;
    justDragged = true;
    window.setTimeout(function () { justDragged = false; }, 150);
    clearDropStyles();
    if (boardPending) refreshBoardSoon();
  });

  document.addEventListener('dragover', function (event) {
    if (!dragCard) return;
    const list = event.target.closest('.cards');
    if (!list) return;
    event.preventDefault();
    event.dataTransfer.dropEffect = 'move';
    $$('.cards.drop-target').forEach(function (el, i) {
      if (el !== list) el.classList.remove('drop-target');
    });
    list.classList.add('drop-target');
    $$('.card.drop-before').forEach(function (el) { el.classList.remove('drop-before'); });
    const over = event.target.closest('.card');
    if (over && over !== dragCard) over.classList.add('drop-before');
  });

  /* Gemeinsam für Maus, Finger und Schnellaktionen: Karte in eine Liste verschieben */
  async function moveCardTo(card, list, beforeId) {
    const id = Number(card.dataset.id);
    const bucketId = Number(list.dataset.cards);
    const column = list.closest('.column');
    const columnName = $('.column-head h2', column).textContent;
    const newColumn = bucketId !== Number(card.dataset.bucket);
    const isEpic = card.classList.contains('card-epic');
    const wipLimit = Number(column.dataset.wipLimit || 0);
    const fromLane = card.closest('.cards').dataset.lane || '';
    const toLane = list.dataset.lane || '';

    if (newColumn && !isEpic && !(await wipAllows(columnName, countColumnTasks(column) + 1, wipLimit))) {
      clearDropStyles();
      return false;
    }

    const hadFocus = card.contains(document.activeElement);
    cardTools.remove();
    list.insertBefore(card, beforeId === null ? null : $('.card[data-id="' + beforeId + '"]', list));
    if (hadFocus) card.focus({ preventScroll: true });
    card.dataset.bucket = String(bucketId);
    clearDropStyles();
    recountColumns();

    const done = [];
    const undo = [];
    let next = '';
    try {
      const moved = await api('ticket.move', { id: id, bucket_id: bucketId, before_id: beforeId });
      next = repeatText(moved);
      undo.push(function () { return api('ticket.move', { id: id, bucket_id: moved.before.bucket_id, before_id: moved.before.before_id }); });
      if (newColumn) done.push('nach „' + columnName + '“ verschoben');

      // Andere Zeile: Bearbeiter oder Epic folgt der Zeile
      const kind = fromLane && toLane !== fromLane ? toLane.charAt(0) : '';
      const newId = Number(toLane.split(':')[1]) || null;
      const oldId = Number(fromLane.split(':')[1]) || null;
      if (kind === 'u') {
        await api('ticket.update', { id: id, assignee_id: newId });
        undo.push(function () { return api('ticket.update', { id: id, assignee_id: oldId }); });
        done.push(newId ? 'Bearbeiter geändert' : 'Bearbeiter entfernt');
      } else if (kind === 'e' && !isEpic) {
        await api('epic.assign', { ticket_id: id, epic_id: newId });
        undo.push(function () { return api('epic.assign', { ticket_id: id, epic_id: oldId }); });
        done.push(newId ? 'Epic geändert' : 'aus dem Epic genommen');
      }
    } catch (err) {
      toast(err.message, 'error');
      refreshBoard(true);
      return false;
    }
    offerUndo(done.length ? card.dataset.key + ' ' + done.join(', ') + next : '', async function () {
      for (const step of undo.reverse()) await step();
    });
    refreshBoardSoon();
    return true;
  }

  document.addEventListener('drop', async function (event) {
    if (!dragCard) return;
    const list = event.target.closest('.cards');
    if (!list) return;
    event.preventDefault();
    const card = dragCard;
    const over = event.target.closest('.card');
    if (over === card) return;
    await moveCardTo(card, list, over ? Number(over.dataset.id) : null);
  });

  /* ---------------- Spalten umsortieren ---------------- */

  function columnOrder() {
    return $$('.column', boardEl).map(function (column) { return Number(column.dataset.bucket); });
  }

  /* Speichert die Reihenfolge, in der die Spalten gerade stehen; before ist die alte */
  async function saveColumnOrder(column, before) {
    const order = columnOrder();
    if (order.join() === before.join()) return;
    try {
      await api('bucket.reorder', { ids: order });
      offerUndo('Spalte „' + $('h2', column).textContent + '“ verschoben', function () { return api('bucket.reorder', { ids: before }); });
    } catch (err) {
      toast(err.message, 'error');
    }
    refreshBoard(true);
  }

  /* Am Rechner hängt das Menü am ⋯ der Spalte, am Handy an ihrem Knopf in der Spaltenleiste */
  function openColumnMenu(anchor, column) {
    const order = columnOrder();
    const at = order.indexOf(Number(column.dataset.bucket));
    const item = function (pick, icon, text) { return '<button type="button" data-pick="' + pick + '">' + icon + '<span>' + text + '</span></button>'; };
    openPop(anchor, '<h4>' + esc($('h2', column).textContent) + '</h4>' + item('edit', ICON.pen, 'Bearbeiten') +
      (at > 0 ? item('left', ICON.left, 'Nach links') : '') + (at < order.length - 1 ? item('right', ICON.right, 'Nach rechts') : '') +
      '<hr>' + item('delete', ICON.trash, 'Löschen'), function (pick) {
      if (pick === 'edit') openBucketDialog(bucketById(column.dataset.bucket));
      else if (pick === 'delete') deleteBucket(Number(column.dataset.bucket));
      else {
        if (pick === 'left') column.previousElementSibling.before(column); else column.nextElementSibling.after(column);
        saveColumnOrder(column, order);
      }
    });
  }

  if (boardEl) {
    let orderBefore = [];
    boardEl.addEventListener('dragstart', function (event) {
      if (!event.target.matches || !event.target.matches('.column-head')) return;
      const column = event.target.parentNode;
      const box = column.getBoundingClientRect();
      dragColumn = column;
      orderBefore = columnOrder();
      closePop(false);
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', $('h2', column).textContent);
      event.dataTransfer.setDragImage(column, event.clientX - box.left, event.clientY - box.top);
      window.setTimeout(function () { column.classList.toggle('dragging', dragColumn === column); }); // erst nach dem Bild am Mauszeiger
    });
    // Die Spalte rückt schon beim Ziehen an ihren neuen Platz
    boardEl.addEventListener('dragover', function (event) {
      if (!dragColumn) return;
      event.preventDefault();
      const over = event.target.closest('.column');
      if (!over || over === dragColumn) return;
      const box = over.getBoundingClientRect();
      boardEl.insertBefore(dragColumn, event.clientX < box.left + box.width / 2 ? over : over.nextSibling);
    });
    boardEl.addEventListener('drop', function (event) {
      if (dragColumn) event.preventDefault();
    });
    boardEl.addEventListener('dragend', function (event) {
      if (!dragColumn) return;
      const column = dragColumn;
      dragColumn = null;
      column.classList.remove('dragging');
      if (event.dataTransfer.dropEffect === 'none') { // mit Esc abgebrochen oder daneben losgelassen
        orderBefore.forEach(function (id) { boardEl.insertBefore($('.column[data-bucket="' + id + '"]', boardEl), $('.add-bucket', boardEl)); });
      }
      saveColumnOrder(column, orderBefore);
      if (boardPending) refreshBoardSoon();
    });
  }

  /* ---------------- Schnellaktionen auf der Karte ----------------
     Eine Knopfleiste für alle Karten; sie wandert zur Karte unter der Maus oder mit Tastaturfokus. */

  const PRIORITIES = [
    ['urgent', 'Dringend', '⇈', '#d13438'],
    ['high', 'Hoch', '↑', '#ca5010'],
    ['normal', 'Normal', '→', '#0f6cbd'],
    ['low', 'Niedrig', '↓', '#6b778c']
  ];
  const cardTools = document.createElement('div');
  cardTools.className = 'card-tools';
  cardTools.innerHTML = [['done', 'Erledigt', ICON.check], ['who', 'Person zuweisen', ICON.user], ['due', 'Frist setzen', ICON.calendar], ['more', 'Mehr', ICON.dots]]
    .map(function (tool) {
      return '<button type="button" data-card-tool="' + tool[0] + '" title="' + tool[1] + '" aria-label="' + tool[1] + '"' +
        (tool[0] === 'done' ? '' : ' aria-haspopup="menu" aria-expanded="false"') + '>' + tool[2] + '</button>';
    }).join('');

  function bucketById(id) {
    return (boot.buckets || []).find(function (bucket) { return bucket.id === Number(id); }) || null;
  }

  function doneBucket() {
    return (boot.buckets || []).find(function (bucket) { return bucket.is_done; }) || null;
  }

  function showCardTools(card) {
    if (popMenu || dragCard || card.contains(cardTools)) return;
    const bucket = bucketById(card.dataset.bucket);
    $('[data-card-tool="done"]', cardTools).hidden = !doneBucket() || !!(bucket && bucket.is_done);
    $('.card-meta', card).appendChild(cardTools);
  }

  if (boardEl) {
    boardEl.addEventListener('pointerover', function (event) {
      const card = event.pointerType === 'mouse' ? event.target.closest('.card') : null;
      if (card) showCardTools(card);
    });
    boardEl.addEventListener('focusin', function (event) {
      if (event.target.classList.contains('card') && event.target.matches(':focus-visible')) showCardTools(event.target);
    });
  }

  function popFilterHTML(list, label) {
    return list.length > 7 ? '<input type="search" data-pop-filter placeholder="' + label + '" aria-label="' + label + '">' : '';
  }

  function personMenuHTML(current) {
    const people = (boot.users || []).filter(function (user) { return user.is_active; });
    people.sort(function (a, b) { return (me && b.id === me.id ? 1 : 0) - (me && a.id === me.id ? 1 : 0); });
    return popFilterHTML(people, 'Person suchen …') +
      people.map(function (user) {
        return '<button type="button" data-pick="' + user.id + '"' + (user.id === current ? ' aria-current="true"' : '') + '>' +
          avatarHTML(user.display_name, user.color) + '<span>' + esc(user.display_name) + '</span></button>';
      }).join('') +
      '<button type="button" data-pick="0"' + (current ? '' : ' aria-current="true"') + '>' + avatarHTML() + '<span>Niemand</span></button>';
  }

  function dateMenuHTML(current) {
    return [['Heute', 0], ['Morgen', 1], ['Nächsten Montag', daysToMonday()]].map(function (item) {
      const day = dayFromNow(item[1]);
      return '<button type="button" data-pick="' + day + '"' + (day === current ? ' aria-current="true"' : '') + '><span>' + item[0] + '</span><small>' + dayLabel(day) + '</small></button>';
    }).join('') +
      '<label class="pop-date"><span>Anderer Tag</span><input type="date" data-pick-date value="' + esc(current) + '"></label>' +
      (current ? '<button type="button" data-pick=""><span>Kein Datum</span></button>' : '');
  }

  function bucketMenuHTML(current, prefix) {
    return (boot.buckets || []).map(function (bucket) {
      return '<button type="button" data-pick="' + (prefix || '') + bucket.id + '"' + (bucket.id === Number(current) ? ' disabled' : '') + '>' +
        '<i class="pop-dot" style="--c:' + esc(bucket.color) + '"></i><span>' + esc(bucket.name) + '</span></button>';
    }).join('');
  }

  function cardMenuHTML(card) {
    return '<h4>Verschieben nach</h4>' + bucketMenuHTML(card.dataset.bucket, 'move:') +
      '<h4>Priorität</h4><div class="pop-row">' + PRIORITIES.map(function (prio) {
        return '<button type="button" data-pick="prio:' + prio[0] + '" title="' + prio[1] + '" aria-label="' + prio[1] + '"' + (prio[0] === card.dataset.prio ? ' aria-current="true"' : '') + '><b style="--c:' + prio[3] + '">' + prio[2] + '</b></button>';
      }).join('') + '</div><hr>' +
      '<button type="button" data-pick="check">' + ICON.check + '<span>Checkliste ergänzen</span></button>' +
      '<button type="button" data-pick="link">' + ICON.link + '<span>Link kopieren</span></button>' +
      '<button type="button" data-pick="copy">' + ICON.copy + '<span>Duplizieren</span></button>' +
      '<button type="button" data-pick="archive">' + ICON.archive + '<span>Archivieren</span></button>' +
      (boot.project_admin || Number(card.dataset.by) === boot.me.id ? '<button type="button" class="danger-text" data-pick="delete">' + ICON.trash + '<span>Löschen</span></button>' : '');
  }

  function listInColumn(bucketId, card) {
    const lane = card.closest('.cards').dataset.lane || '';
    const lists = $$('.cards[data-cards="' + bucketId + '"]', boardEl);
    return lists.find(function (list) { return (list.dataset.lane || '') === lane; }) || lists[0];
  }

  /* Eine Angabe an der Karte oder in der Zeile der Liste ändern, mit „Rückgängig“ */
  async function updateCard(card, field, value, text) {
    const shown = card.dataset;
    const old = {
      title: shown.title, assignee_id: Number(shown.who) || null, priority: shown.prio, epic_id: Number(shown.epic) || null,
      due_date: shown.due || null, start_date: shown.start || null, repeat: shown.repeat
    }[field];
    if (value === old) return;
    const send = async function (to) {
      const data = { id: Number(shown.id) };
      data[field] = to;
      const result = await api('ticket.update', data);
      syncTicket(data.id);
      return result;
    };
    try {
      const next = repeatText(await send(value));
      offerUndo(shown.key + ': ' + text + next, function () { return send(old); });
    } catch (err) {
      toast(err.message, 'error');
    }
    refreshView();
  }

  /* In eine andere Spalte, mit „Rückgängig“ an den alten Platz */
  async function moveTask(id, bucketId, text, projectId) {
    const moved = await api('ticket.move', { id: id, bucket_id: bucketId }, projectId);
    syncTicket(id);
    offerUndo(text + repeatText(moved), async function () {
      await api('ticket.move', { id: id, bucket_id: moved.before.bucket_id, before_id: moved.before.before_id }, projectId);
      syncTicket(id);
    });
  }

  /* Neben dem Fenster geändert: Die offene Aufgabe zieht nach */
  function syncTicket(id) {
    if (id === currentTicketId) reloadTicket(id).catch(function () { /* steht dann beim nächsten Öffnen richtig */ });
  }

  function pickPerson(button, card) {
    openPop(button, personMenuHTML(Number(card.dataset.who)), function (value) {
      const person = boot.users.find(function (user) { return user.id === Number(value); });
      updateCard(card, 'assignee_id', Number(value) || null, person ? 'jetzt bei ' + person.display_name : 'niemandem zugewiesen');
    });
  }

  function pickDay(button, card, field) {
    const due = field === 'due_date';
    openPop(button, dateMenuHTML(due ? card.dataset.due : card.dataset.start), function (value) {
      const text = value ? (due ? 'fällig ' : 'beginnt ') + dayLabel(value) : (due ? 'ohne Frist' : 'ohne Startdatum');
      updateCard(card, field, value || null, text);
    });
  }

  function setPriority(card, value) {
    updateCard(card, 'priority', value, 'Priorität ' + PRIORITIES.find(function (prio) { return prio[0] === value; })[1].toLowerCase());
  }

  const PUT_AWAY = {
    archive: { action: 'ticket.archive', back: 'ticket.restore', done: ' archiviert', filter: '' },
    delete: { action: 'ticket.delete', back: 'trash.restore', done: ' liegt im Papierkorb', filter: '&filter=trash' }
  };

  /* Ins Archiv oder in den Papierkorb, mit „Rückgängig“ */
  async function putAway(how, id, key, projectId) {
    const way = PUT_AWAY[how];
    try {
      await api(way.action, { id: id }, projectId);
      offerUndo(key + way.done, function () { return api(way.back, { id: id }, projectId); });
    } catch (err) {
      toast(err.message, 'error');
    }
    refreshView();
  }

  /* Die Kopie steht unter der alten Aufgabe und geht gleich auf: Meist soll ja der Titel anders heißen */
  async function copyTask(id, key, inside) {
    const projectId = boot.project_id;
    try {
      const copy = await api('ticket.copy', { id: id }, projectId);
      offerUndo(copy.key + ' ist eine Kopie von ' + key, function () {
        if (currentTicketId === copy.id) $('#ticketDialog').close();
        return api('ticket.delete', { id: copy.id }, projectId);
      });
      ticketChanged();
      openTicket(copy.id, inside, projectId);
    } catch (err) {
      toast(err.message, 'error');
    }
  }

  /* Seite „Archiv und Papierkorb“: Knöpfe einer Zeile und „Papierkorb leeren“ */
  async function useAway(button) {
    const how = button.dataset.away;
    const row = button.closest('.archive-row');
    const key = row ? row.dataset.key : '';
    const input = row ? { id: Number(row.dataset.id) } : {};
    if (how === 'delete') {
      putAway('delete', input.id, key);
      return;
    }
    if (how === 'purge' || how === 'empty') {
      const what = row ? key + ' ist' : tasks(button.dataset.count) + (button.dataset.count === '1' ? ' ist' : ' sind');
      if (!(await askConfirm(row ? 'Endgültig löschen?' : 'Papierkorb leeren?', what + ' dann mit Kommentaren und Dateien weg. Das lässt sich nicht rückgängig machen.', row ? 'Endgültig löschen' : 'Papierkorb leeren'))) return;
    }
    button.disabled = true;
    try {
      const result = await api({ restore: 'ticket.restore', undelete: 'trash.restore', purge: 'trash.purge', empty: 'trash.empty' }[how], input);
      toast(how === 'empty' ? 'Papierkorb geleert' : key + (how === 'purge' ? ' endgültig gelöscht' : result.archived ? ' liegt wieder im Archiv' : ' ist wieder auf dem Board'));
    } catch (err) {
      toast(err.message, 'error');
    }
    button.disabled = false;
    refreshView();
  }

  function useCardTool(button) {
    const card = button.closest('.card');
    const tool = button.dataset.cardTool;
    if (tool === 'done') {
      moveCardTo(card, listInColumn(doneBucket().id, card), null);
    } else if (tool === 'who') {
      pickPerson(button, card);
    } else if (tool === 'due') {
      pickDay(button, card, 'due_date');
    } else if (tool === 'more') {
      openPop(button, cardMenuHTML(card), function (value) {
        const parts = value.split(':');
        if (parts[0] === 'move') {
          moveCardTo(card, listInColumn(parts[1], card), null);
        } else if (parts[0] === 'prio') {
          setPriority(card, parts[1]);
        } else if (value === 'check') {
          setCardFold(card, true);
          $('.card-check-form input', card).focus();
        } else if (value === 'link') {
          copyText(window.location.origin + ticketShortPathForKey(card.dataset.key), 'Aufgaben-Link kopiert');
        } else if (value === 'copy') {
          copyTask(Number(card.dataset.id), card.dataset.key);
        } else if (PUT_AWAY[value]) {
          putAway(value, Number(card.dataset.id), card.dataset.key);
        }
      });
    }
  }

  /* ---------------- Aufgabe direkt in die Spalte tippen ----------------
     „Bewertungen prüfen morgen @mira !hoch #Shop“: Person, Priorität und Label dürfen überall stehen,
     ein Datum zählt nur am Ende. Was erkannt ist, wird im Feld hinterlegt und darunter genannt. */

  const quickAdd = document.createElement('form');
  quickAdd.className = 'quick-add';
  quickAdd.innerHTML = '<div class="quick-field"><div class="quick-mirror" aria-hidden="true"></div>' +
    '<textarea rows="1" maxlength="260" placeholder="Was ist zu tun?" aria-label="Neue Aufgabe" enterkeyhint="done"></textarea></div>' +
    '<p class="quick-found" aria-live="polite"></p><p class="quick-hint">Enter legt an · <button type="button" title="Umschalt+Enter">Alle Felder</button></p>';
  const quickField = $('textarea', quickAdd);

  function quickPerson(name) {
    const wanted = foldText(name);
    const people = (boot.users || []).filter(function (user) { return user.is_active; });
    const byName = people.filter(function (user) { return foldText(user.display_name).split(/\s+/).indexOf(wanted) !== -1; });
    return people.find(function (user) { return foldText(user.username) === wanted; }) || (byName.length === 1 ? byName[0] : null);
  }

  function quickDate(phrase) {
    const text = foldText(phrase).replace(/ae/g, 'a').replace(/ue/g, 'u').replace(/^((bis|am|fur|zum|fallig)\s+)+/, '');
    const near = ['heute', 'morgen', 'ubermorgen'].indexOf(text);
    if (near !== -1) return dayFromNow(near);
    const weekday = ['sonntag', 'montag', 'dienstag', 'mittwoch', 'donnerstag', 'freitag', 'samstag'].indexOf(text);
    if (weekday !== -1) return dayFromNow((weekday - new Date().getDay() + 7) % 7 || 7);
    if (text === 'nachste woche') return dayFromNow(daysToMonday());
    const span = text.match(/^in (\d{1,3}) (tag|tagen|woche|wochen)$/);
    if (span) return dayFromNow(Number(span[1]) * (span[2].charAt(0) === 'w' ? 7 : 1));
    const parts = text.match(/^(\d{1,2})\.(\d{1,2})\.(\d{4}|\d{2})?$/);
    if (!parts) return null;
    const thisYear = new Date().getFullYear();
    const make = function (year) {
      const date = new Date(year, Number(parts[2]) - 1, Number(parts[1]), 12);
      return date.getMonth() === Number(parts[2]) - 1 && date.getDate() === Number(parts[1]) ? isoDay(date) : null;
    };
    if (parts[3]) return make(Number(parts[3]) + (parts[3].length === 2 ? 2000 : 0));
    const day = make(thisYear);
    return day && day < dayFromNow(0) ? make(thisYear + 1) : day;
  }

  /* Zerlegt die Eingabe in Titel und Angaben; marks sind die erkannten Wörter */
  function parseQuickAdd(text) {
    const task = { title: '', due_date: null, person: null, priority: null, labels: [], marks: [] };
    const words = [];
    const pattern = /\S+/g;
    let match;
    while ((match = pattern.exec(text)) !== null) words.push({ text: match[0], start: match.index, end: match.index + match[0].length, used: false });

    words.forEach(function (word) {
      const name = foldText(word.text.slice(1).replace(/[.,;:]+$/, ''));
      const sign = word.text.charAt(0);
      if (!name) return;
      if (sign === '@') {
        const person = quickPerson(name);
        if (person) { task.person = person; word.used = true; }
      } else if (sign === '!') {
        const prio = PRIORITIES.find(function (item) { return foldText(item[1]) === name || item[0] === name; });
        if (prio) { task.priority = prio; word.used = true; }
      } else if (sign === '#') {
        const label = (boot.labels || []).find(function (item) { return foldText(item.name).replace(/\s+/g, '') === name || foldText(item.name).replace(/\s+/g, '-') === name; });
        if (label) { task.labels.push(label); word.used = true; }
      }
    });

    // Mindestens ein Wort bleibt als Titel übrig
    const rest = words.filter(function (word) { return !word.used; });
    for (let count = Math.min(5, rest.length - 1); count > 0 && !task.due_date; count--) {
      const tail = rest.slice(-count);
      task.due_date = quickDate(tail.map(function (word) { return word.text; }).join(' '));
      if (task.due_date) tail.forEach(function (word) { word.used = true; });
    }

    // Passend zum Filter, sonst wäre die neue Karte gleich wieder weg
    if (!task.person) task.person = (boot.users || []).find(function (user) { return user.id === Number(boardEl.dataset.filterWho); }) || null;
    const filterLabel = (boot.labels || []).find(function (label) { return label.id === Number(boardEl.dataset.filterLabel); });
    if (filterLabel && task.labels.indexOf(filterLabel) === -1) task.labels.push(filterLabel);

    task.marks = words.filter(function (word) { return word.used; });
    task.title = words.filter(function (word) { return !word.used; }).map(function (word) { return word.text; }).join(' ');
    return task;
  }

  function syncQuickAdd() {
    const text = quickField.value;
    const task = parseQuickAdd(text);
    let at = 0;
    let html = '';
    task.marks.forEach(function (word) {
      html += esc(text.slice(at, word.start)) + '<mark>' + esc(word.text) + '</mark>';
      at = word.end;
    });
    $('.quick-mirror', quickAdd).innerHTML = html + esc(text.slice(at)) + '\u200b';
    const found = [
      task.due_date ? 'fällig ' + dayLabel(task.due_date) : '',
      task.person ? task.person.display_name : '',
      task.priority ? 'Priorität ' + task.priority[1].toLowerCase() : ''
    ].concat(task.labels.map(function (label) { return label.name; })).filter(Boolean).join(' · ');
    $('.quick-found', quickAdd).textContent = found;
    $('.quick-found', quickAdd).hidden = !found;
  }

  function placeQuickAdd(bucketId) {
    const button = $('.column[data-bucket="' + bucketId + '"] .add-card', boardEl);
    if (button) button.parentNode.insertBefore(quickAdd, button);
  }

  function openQuickAdd(bucketId) {
    placeQuickAdd(bucketId);
    syncQuickAdd();
    quickField.focus({ preventScroll: true });
    quickAdd.scrollIntoView({ block: 'nearest', inline: 'nearest' });
  }

  function closeQuickAdd() {
    quickField.value = '';
    quickAdd.remove();
    if (boardPending) refreshBoardSoon();
  }

  /* Neue Karte kurz hervorheben; blendet ein Filter sie aus, sagt es eine Meldung */
  function showNewCard(created) {
    const card = $('.card[data-id="' + created.id + '"]', boardEl);
    if (!card) {
      toast(created.key + ' angelegt, der Filter blendet sie aus', 'ok', { label: 'Öffnen', run: function () { openTicket(created.id); } });
      return;
    }
    card.classList.add('is-new');
    (quickAdd.isConnected ? quickAdd : card).scrollIntoView({ block: 'nearest', inline: 'nearest' });
  }

  function quickPreset(task) {
    return {
      bucket_id: Number(quickAdd.closest('.column').dataset.bucket),
      title: task.title,
      due_date: task.due_date,
      assignee_id: task.person ? task.person.id : null,
      priority: task.priority ? task.priority[0] : 'normal',
      label_ids: task.labels.map(function (label) { return label.id; })
    };
  }

  async function saveQuickAdd() {
    const text = quickField.value;
    const data = quickPreset(parseQuickAdd(text));
    if (!data.title) return;
    quickField.value = ''; // gleich weitertippen
    syncQuickAdd();
    try {
      const created = await api('ticket.create', data);
      if (data.label_ids.length) await api('ticket.labels.set', { ticket_id: created.id, label_ids: data.label_ids });
      await refreshBoard(true);
      showNewCard(created);
    } catch (err) {
      if (!quickField.value) {
        quickField.value = text;
        syncQuickAdd();
      }
      toast(err.message, 'error');
    }
  }

  function openQuickDetails() {
    openCreateTicket(Object.assign({ quick: true }, quickPreset(parseQuickAdd(quickField.value))));
  }

  quickField.addEventListener('input', syncQuickAdd);
  quickAdd.addEventListener('mousedown', function (event) {
    if (event.target.closest('button')) event.preventDefault(); // Schreibmarke bleibt im Feld
  });
  $('button', quickAdd).addEventListener('click', openQuickDetails);
  quickAdd.addEventListener('submit', function (event) { event.preventDefault(); });
  quickAdd.addEventListener('focusout', function () {
    window.setTimeout(function () {
      if (quickAdd.isConnected && document.hasFocus() && !quickAdd.contains(document.activeElement) && !quickField.value.trim()) closeQuickAdd();
    }, 150);
  });
  document.addEventListener('keydown', function (event) {
    // Das @-Menü hat Vorrang; je nach Reihenfolge ist es noch offen oder hat die Taste schon genommen
    if (event.target !== quickField || event.defaultPrevented || event.isComposing || $('.mention-menu:not([hidden])')) return;
    if (event.key === 'Enter') {
      event.preventDefault();
      if (event.shiftKey) openQuickDetails(); else saveQuickAdd();
    } else if (event.key === 'Escape') {
      event.preventDefault();
      const button = quickAdd.nextElementSibling;
      closeQuickAdd();
      if (button) button.focus({ preventScroll: true });
    }
  });

  /* ---------------- Verschieben per Finger (Handy/Tablet) ----------------
     Karte lange drücken (0,35 s), dann ziehen. Am linken/rechten Rand kurz
     halten wechselt die Spalte, oben/unten scrollt die Seite. Loslassen über
     einer Karte setzt davor bzw. dahinter ein, über einem Spalten-Knopf der
     Spaltenleiste ans Ende dieser Spalte. */

  (function initTouchDrag() {
    const board = $('#board');
    if (!board || !('ontouchstart' in window)) return;

    const HOLD_MS = 350;
    const MOVE_TOLERANCE = 9;
    let pending = null;   // { card, x, y, timer }
    let drag = null;      // { card, ghost, offX, offY, x, y, target, edgeTimer, raf, moved }

    function cancelPending() {
      if (pending) window.clearTimeout(pending.timer);
      pending = null;
    }

    function columnsList() { return $$('.column', board); }

    function showNeighbour(step) {
      const cols = columnsList();
      const next = cols[cols.indexOf(currentColumn()) + step];
      if (next) board.scrollTo({ left: columnLeft(next), behavior: 'smooth' });
    }

    function startDrag(card, x, y) {
      const rect = card.getBoundingClientRect();
      const ghost = card.cloneNode(true);
      ghost.classList.add('touch-ghost');
      ghost.removeAttribute('id');
      ghost.style.width = rect.width + 'px';
      ghost.style.left = rect.left + 'px';
      ghost.style.top = rect.top + 'px';
      document.body.appendChild(ghost);
      card.classList.add('dragging');
      document.body.classList.add('touch-dragging');
      if (navigator.vibrate) { try { navigator.vibrate(15); } catch (e) { /* ignore */ } }
      drag = {
        card: card, ghost: ghost,
        offX: x - rect.left, offY: y - rect.top,
        x: x, y: y, startX: x, startY: y,
        target: null, edge: 0, edgeSince: 0, raf: 0, moved: false
      };
      dragCard = card;
      drag.raf = window.requestAnimationFrame(autoScroll);
    }

    function findTarget(x, y) {
      const el = document.elementFromPoint(x, y);
      if (!el) return null;
      const pill = el.closest('.column-jump-pill');
      if (pill && pill.dataset.bucket) {
        return { list: listInColumn(pill.dataset.bucket, drag.card), beforeEl: null, pill: pill };
      }
      const column = el.closest('.column');
      const lane = el.closest('.lane');
      if (!column || !board.contains(column)) return null;
      const list = el.closest('.cards') || (lane ? $('.cards', lane) : listInColumn(column.dataset.bucket, drag.card));
      let beforeEl = null;
      const over = el.closest('.card');
      if (over && over !== drag.card && list.contains(over)) {
        const r = over.getBoundingClientRect();
        beforeEl = y < r.top + r.height / 2 ? over : over.nextElementSibling;
        while (beforeEl && (!beforeEl.classList.contains('card') || beforeEl === drag.card)) {
          beforeEl = beforeEl.nextElementSibling;
        }
      } else if (!over) {
        // Unter der letzten Karte oder im leeren Bereich: ans Ende
        const cards = $$('.card', list).filter(function (c) { return c !== drag.card; });
        for (let i = 0; i < cards.length; i++) {
          const r = cards[i].getBoundingClientRect();
          if (y < r.top + r.height / 2) { beforeEl = cards[i]; break; }
        }
      }
      return { list: list, beforeEl: beforeEl, pill: null };
    }

    function showTarget(target) {
      clearDropStyles();
      if (!target) return;
      target.list.classList.add('drop-target');
      if (target.pill) target.pill.classList.add('drop-target');
      if (target.beforeEl) target.beforeEl.classList.add('drop-before');
    }

    function autoScroll(now) {
      if (!drag) return;
      const w = window.innerWidth;
      const h = window.innerHeight;
      const edgeZone = 34;
      // Seitlich: kurz am Rand halten = nächste/vorige Spalte
      const edge = drag.x < edgeZone ? -1 : (drag.x > w - edgeZone ? 1 : 0);
      if (edge !== drag.edge) { drag.edge = edge; drag.edgeSince = now; }
      if (edge !== 0 && now - drag.edgeSince > 450) {
        showNeighbour(edge);
        drag.edgeSince = now + 450; // nächster Wechsel frühestens nach 900 ms
      }
      // Oben/unten: Seite scrollen (unter der Kopfzeile, über der Navigation)
      const top = $('.sidebar').offsetHeight + 60;
      const bottom = h - 90;
      if (drag.y < top) window.scrollBy(0, -Math.min(14, (top - drag.y) / 3 + 2));
      else if (drag.y > bottom) window.scrollBy(0, Math.min(14, (drag.y - bottom) / 3 + 2));
      drag.target = findTarget(drag.x, drag.y);
      showTarget(drag.target);
      drag.raf = window.requestAnimationFrame(autoScroll);
    }

    function endDrag(drop) {
      if (!drag) return;
      const d = drag;
      drag = null;
      window.cancelAnimationFrame(d.raf);
      d.ghost.remove();
      d.card.classList.remove('dragging');
      document.body.classList.remove('touch-dragging');
      dragCard = null;
      justDragged = true;
      window.setTimeout(function () { justDragged = false; }, 350);
      const target = drop && d.moved ? findTargetFor(d) : null;
      clearDropStyles();
      if (boardPending) refreshBoardSoon();
      if (!target) return;
      const beforeId = target.beforeEl ? Number(target.beforeEl.dataset.id) : null;
      const sameSpot = target.list === d.card.parentNode &&
        ((beforeId === null && !nextCard(d.card)) || (target.beforeEl && target.beforeEl === nextCard(d.card)));
      if (sameSpot) return;
      moveCardTo(d.card, target.list, beforeId);
    }

    function nextCard(card) {
      let n = card.nextElementSibling;
      while (n && !n.classList.contains('card')) n = n.nextElementSibling;
      return n;
    }

    function findTargetFor(d) {
      drag = d; // findTarget braucht die Karte
      const t = findTarget(d.x, d.y);
      drag = null;
      return t;
    }

    board.addEventListener('touchstart', function (event) {
      if (event.touches.length !== 1 || drag) return;
      const card = event.target.closest('.card');
      if (!card || !board.contains(card)) return;
      if (event.target.closest('input, textarea, select, button, a, form')) return;
      const t = event.touches[0];
      cancelPending();
      pending = {
        card: card, x: t.clientX, y: t.clientY,
        timer: window.setTimeout(function () {
          if (!pending) return;
          const p = pending;
          pending = null;
          startDrag(p.card, p.x, p.y);
        }, HOLD_MS)
      };
    }, { passive: true });

    document.addEventListener('touchmove', function (event) {
      const t = event.touches[0];
      if (!t) return;
      if (pending) {
        if (Math.abs(t.clientX - pending.x) > MOVE_TOLERANCE || Math.abs(t.clientY - pending.y) > MOVE_TOLERANCE) {
          cancelPending(); // normales Scrollen/Wischen
        }
        return;
      }
      if (!drag) return;
      event.preventDefault();
      drag.x = t.clientX;
      drag.y = t.clientY;
      if (Math.abs(drag.x - drag.startX) > 6 || Math.abs(drag.y - drag.startY) > 6) drag.moved = true;
      drag.ghost.style.left = (drag.x - drag.offX) + 'px';
      drag.ghost.style.top = (drag.y - drag.offY) + 'px';
    }, { passive: false });

    document.addEventListener('touchend', function (event) {
      if (pending) { cancelPending(); return; }
      if (drag) { event.preventDefault(); endDrag(true); }
    }, { passive: false });

    document.addEventListener('touchcancel', function () {
      cancelPending();
      endDrag(false);
    });

    // Langes Drücken soll kein Kontextmenü öffnen, solange gezogen wird
    board.addEventListener('contextmenu', function (event) {
      if (drag || pending) event.preventDefault();
    });
  })();

  /* ---------------- Checkliste auf der Karte ----------------
     Auf der Karte steht nur ein Ring mit dem Stand. Ein Klick darauf klappt die Liste auf;
     welche Karten offen sind, bleibt beim Auffrischen des Boards erhalten. */

  const openFolds = new Set();

  function cardCheckHTML(item) {
    return '<li class="card-check' + (item.done ? ' done' : '') + '">' +
      '<label><input type="checkbox" data-check-id="' + item.id + '"' + (item.done ? ' checked' : '') + '>' +
      '<span class="card-check-text">' + esc(item.text) + '</span></label></li>';
  }

  function ringHTML(done, total) {
    const share = total ? Math.round(Math.min(done, total) / total * 100) : 0;
    return '<svg class="ring' + (total && done >= total ? ' full' : '') + '" viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="6"/>' +
      '<circle class="v" cx="8" cy="8" r="6" pathLength="100" stroke-dasharray="' + share + ' 100"/></svg><span>' + done + '/' + total + '</span>';
  }

  function setCardFold(card, open) {
    const fold = card ? card.querySelector('.card-fold') : null;
    if (!fold) return;
    fold.hidden = !open;
    const ring = card.querySelector('[data-check-toggle]');
    if (ring) ring.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) openFolds.add(card.dataset.id); else openFolds.delete(card.dataset.id);
    alignLanes();
  }

  function applyCardFolds() {
    openFolds.forEach(function (id) {
      setCardFold(document.querySelector('#board .card[data-id="' + id + '"]'), true);
    });
  }

  function updateCardProgress(card) {
    const total = Number(card.dataset.clTotal || 0);
    const done = Math.max(0, Math.min(total, Number(card.dataset.clDone || 0)));
    let ring = card.querySelector('[data-check-toggle]');
    if (!total) {
      if (ring) ring.remove();
      return;
    }
    if (!ring) {
      const row = card.querySelector('.card-meta');
      if (!row) return;
      ring = document.createElement('button');
      ring.type = 'button';
      ring.className = 'card-ring';
      ring.tabIndex = -1;
      ring.setAttribute('data-check-toggle', '');
      ring.setAttribute('aria-expanded', openFolds.has(card.dataset.id) ? 'true' : 'false');
      row.insertBefore(ring, row.querySelector('.card-comments, .avatar'));
    }
    ring.innerHTML = ringHTML(done, total);
    ring.title = 'Checkliste: ' + done + ' von ' + total + ' erledigt';
  }

  /* Ein gesetzter Haken löst sich erst beim zweiten Klick innerhalb von 3 Sekunden */
  function askSecondClick(item, checkbox) {
    if (item.dataset.confirm === '1') {
      delete item.dataset.confirm;
      item.classList.remove('confirm');
      return false;
    }
    checkbox.checked = true;
    item.dataset.confirm = '1';
    item.classList.add('confirm');
    toast('Zum Lösen noch einmal klicken.');
    if (item._confirmTimer) window.clearTimeout(item._confirmTimer);
    item._confirmTimer = window.setTimeout(function () {
      delete item.dataset.confirm;
      item.classList.remove('confirm');
    }, 3000);
    return true;
  }

  document.addEventListener('submit', async function (event) {
    const form = event.target.closest('[data-check-form]');
    if (!form) return;
    event.preventDefault();

    const card = form.closest('.card');
    if (!card) return;
    const input = form.elements.text;
    const text = input.value.trim();
    if (!text) return;
    const button = form.querySelector('button');
    button.disabled = true;

    try {
      const result = await api('checklist.add', { ticket_id: Number(card.dataset.id), text: text });
      card.querySelector('.card-checklist').insertAdjacentHTML('beforeend', cardCheckHTML(result.item));
      card.dataset.clTotal = String(Number(card.dataset.clTotal || 0) + 1);
      updateCardProgress(card);
      input.value = '';
      input.focus();
    } catch (err) {
      toast(err.message, 'error');
    } finally {
      button.disabled = false;
    }
  });

  document.addEventListener('change', async function (event) {
    const checkbox = event.target.closest('[data-check-id]');
    if (!checkbox) return;
    const item = checkbox.closest('.card-check');
    const card = checkbox.closest('.card');
    if (!item || !card) return;

    const wasDone = item.classList.contains('done');
    if (wasDone && askSecondClick(item, checkbox)) return;
    checkbox.disabled = true;
    try {
      await api('checklist.toggle', { id: Number(checkbox.dataset.checkId), done: wasDone ? 0 : 1 });
      item.classList.toggle('done', !wasDone);
      card.dataset.clDone = String(Number(card.dataset.clDone || 0) + (wasDone ? -1 : 1));
      updateCardProgress(card);
    } catch (err) {
      checkbox.checked = wasDone;
      toast(err.message, 'error');
    } finally {
      checkbox.disabled = false;
    }
  });

  /* ---------------- Karten mit der Tastatur ----------------
     Pfeiltasten wechseln die Karte, Enter öffnet sie, Leertaste klappt die Checkliste auf. */

  function visibleCards(root) {
    return $$('.card', root).filter(function (card) { return card.offsetParent !== null; });
  }

  function neighbourCard(card, key) {
    const column = card.closest('.column');
    if (!column) return null;
    if (key === 'ArrowUp' || key === 'ArrowDown') {
      const list = visibleCards(column);
      return list[list.indexOf(card) + (key === 'ArrowDown' ? 1 : -1)] || null;
    }
    const columns = $$('.column', column.parentNode);
    const step = key === 'ArrowRight' ? 1 : -1;
    const top = card.getBoundingClientRect().top;
    for (let i = columns.indexOf(column) + step; columns[i]; i += step) {
      const near = visibleCards(columns[i]).sort(function (a, b) {
        return Math.abs(a.getBoundingClientRect().top - top) - Math.abs(b.getBoundingClientRect().top - top);
      })[0];
      if (near) return near;
    }
    return null;
  }

  document.addEventListener('keydown', function (event) {
    const card = event.target;
    if (!card || !card.classList || !card.classList.contains('card')) return;
    if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
    if (event.key === 'Enter') {
      event.preventDefault();
      openTicket(card.dataset.id);
    } else if (event.key === ' ') {
      event.preventDefault();
      const fold = card.querySelector('.card-fold');
      if (Number(card.dataset.clTotal || 0) > 0) setCardFold(card, fold.hidden);
      else openTicket(card.dataset.id);
    } else if (/^Arrow/.test(event.key)) {
      const next = neighbourCard(card, event.key);
      if (next) {
        event.preventDefault();
        next.focus();
      }
    }
  });

  /* ---------------- Poker-Bewertung ---------------- */

  function updateRatingRow(ticketId, data, state) {
    const row = document.querySelector('[data-rating-row="' + ticketId + '"]');
    if (!row) return;
    const score = row.querySelector('[data-score]');
    if (score) {
      score.textContent = data.score === null ? '–' : String(data.score);
      score.className = 'score-badge ' + scoreClassText(data.score);
    }
    const meter = row.querySelector('[data-score-meter] span');
    if (meter) meter.style.width = (data.score === null ? 0 : Number(data.score)) + '%';
    const fields = [['impact', '[data-avg-impact]'], ['value', '[data-avg-value]'], ['criticality', '[data-avg-criticality]'], ['risk', '[data-avg-risk]']];
    fields.forEach(function (pair) {
      const cell = row.querySelector(pair[1]);
      if (cell) cell.textContent = fmtRating(data[pair[0]]);
    });
    const count = row.querySelector('.rating-count');
    if (count) count.textContent = data.count + '×';
    const voteCount = row.querySelector('[data-vote-count]');
    if (voteCount) voteCount.textContent = String(data.count === undefined ? 0 : data.count);
    const abstainCount = row.querySelector('[data-abstain-count]');
    if (abstainCount) abstainCount.textContent = String(data.abstain_count === undefined ? 0 : data.abstain_count);
    const abstainButton = row.querySelector('[data-rating-abstain]');
    if (abstainButton) {
      const isAbstained = Number(data.abstained) === 1;
      abstainButton.classList.toggle('active', isAbstained);
      abstainButton.textContent = isAbstained ? 'Enthalten ✓' : 'Enthalten';
      abstainButton.title = isAbstained ? 'Enthaltung aufheben' : 'Für diese Aufgabe enthalten';
    }
    const nextState = state || (Number(data.abstained) === 1 ? 'abstained' : 'open');
    row.classList.remove('is-open', 'is-voted', 'is-abstained');
    row.classList.add('is-' + nextState);
    row.dataset.voted = nextState === 'voted' ? '1' : '0';
    row.dataset.abstained = nextState === 'abstained' ? '1' : '0';
    const stateBadge = row.querySelector('[data-rating-state]');
    if (stateBadge) {
      stateBadge.className = 'rating-state ' + nextState;
      stateBadge.textContent = nextState === 'abstained' ? 'Enthaltung' : (nextState === 'voted' ? 'Abgestimmt' : 'Offen');
    }
  }

  document.addEventListener('submit', async function (event) {
    const form = event.target.closest('[data-rating-form]');
    if (!form) return;
    event.preventDefault();
    const ticketId = Number(form.dataset.ratingForm);
    const button = form.querySelector('button');
    button.disabled = true;
    try {
      const result = await api('rating.save', {
        ticket_id: ticketId,
        value: Number(form.elements.value.value),
        impact: Number(form.elements.impact.value),
        criticality: Number(form.elements.criticality.value),
        risk: Number(form.elements.risk.value)
      });
      updateRatingRow(ticketId, result, 'voted');
      toast('Bewertung gespeichert');
    } catch (err) {
      toast(err.message, 'error');
    } finally {
      button.disabled = false;
    }
  });

  document.addEventListener('click', async function (event) {
    const button = event.target.closest('[data-rating-abstain]');
    if (!button) return;
    event.preventDefault();
    const ticketId = Number(button.dataset.ratingAbstain);
    const row = button.closest('[data-rating-row]');
    const isAbstained = row && row.dataset.abstained === '1';
    button.disabled = true;
    try {
      const result = isAbstained
        ? await api('rating.clear', { ticket_id: ticketId })
        : await api('rating.save', { ticket_id: ticketId, abstain: true });
      updateRatingRow(ticketId, result, isAbstained ? 'open' : 'abstained');
      toast(isAbstained ? 'Enthaltung aufgehoben' : 'Enthaltung gespeichert');
    } catch (err) {
      toast(err.message, 'error');
    } finally {
      button.disabled = false;
    }
  });

  /* ---------------- Globale Klicks ---------------- */

  document.addEventListener('click', async function (event) {
    const fileDelete = event.target.closest('[data-file-delete]');
    if (fileDelete) {
      event.preventDefault();
      const fileId = Number(fileDelete.dataset.fileDelete);
      if (!(await askConfirm('Datei löschen?', 'Die Datei wird dauerhaft entfernt.', 'Datei löschen'))) return;
      try {
        await api('file.delete', { id: fileId });
        ticketFiles = ticketFiles.filter(function (file) { return file.id !== fileId; });
        renderFilesList(ticketFiles);
        toast('Datei gelöscht');
      } catch (err) {
        toast(err.message, 'error');
      }
      return;
    }

    const closeBtn = event.target.closest('[data-close]');
    if (closeBtn) {
      const dialog = closeBtn.closest('dialog');
      if (dialog && dialog.id === 'ticketDialog') closeTicket();
      else if (dialog) dialog.close();
      return;
    }

    const awayBtn = event.target.closest('[data-away]');
    if (awayBtn) {
      useAway(awayBtn);
      return;
    }

    const boardFilter = event.target.closest('[data-board-filter]');
    if (boardFilter) {
      boardFilter.setAttribute('aria-expanded', String($('#boardToolbar').classList.toggle('open')));
      return;
    }

    const stepBtn = event.target.closest('[data-ticket-step]');
    if (stepBtn) {
      stepTicket(Number(stepBtn.dataset.ticketStep));
      return;
    }

    const dayCheck = event.target.closest('[data-day-check]');
    if (dayCheck) {
      checkDayTask(dayCheck);
      return;
    }
    const noteToggle = event.target.closest('[data-note-toggle]');
    if (noteToggle) {
      toggleNote(noteToggle.closest('[data-note]'));
      return;
    }
    if (event.target.closest('[data-notes-read]')) {
      readAllNotes();
      return;
    }

    // Aufgaben gleich hier öffnen, statt die Seite neu zu laden; mit Strg weiter in einem neuen Tab
    const newTab = event.ctrlKey || event.metaKey || event.shiftKey || event.altKey;
    const opener = event.target.closest('[data-open]');
    if (opener && !newTab) {
      event.preventDefault();
      openTicket(opener.dataset.open, false, opener.dataset.project);
      return;
    }
    const link = event.target.closest('a[href]'); // Verweise wie WEB-9
    if (link && (boardEl || link.closest('#ticketBody')) && !newTab) {
      const url = new URL(link.href, window.location.href);
      const linkedId = url.origin === window.location.origin && !url.search ? ticketIdFromUrl(url) : 0;
      if (linkedId) {
        event.preventDefault();
        openTicket(linkedId, !!link.closest('#ticketBody'));
        return;
      }
    }

    const epicOpen = event.target.closest('[data-epic-open]');
    if (epicOpen) {
      event.preventDefault();
      openTicket(epicOpen.dataset.epicOpen, !!epicOpen.closest('#ticketBody'));
      return;
    }

    const labelRename = event.target.closest('[data-label-rename]');
    if (labelRename) {
      const id = Number(labelRename.dataset.labelRename);
      const current = labelRename.dataset.name || '';
      const currentColor = labelRename.dataset.color || '#6264a7';
      const name = window.prompt('Label umbenennen', current);
      if (!name || name.trim() === '') return;
      const color = window.prompt('Farbe (Hex, z. B. #6264a7)', currentColor);
      const payload = { id: id, name: name.trim() };
      if (color && /^#[0-9a-fA-F]{6}$/.test(color.trim())) {
        payload.color = color.trim();
      }
      try {
        await api('label.update', payload);
        window.location.reload();
      } catch (err) {
        toast(err.message, 'error');
      }
      return;
    }

    const labelDelete = event.target.closest('[data-label-delete]');
    if (labelDelete) {
      const id = Number(labelDelete.dataset.labelDelete);
      if (!(await askConfirm('Label löschen?', 'Das Label wird von allen Aufgaben entfernt.', 'Label löschen'))) return;
      try {
        await api('label.delete', { id: id });
        window.location.reload();
      } catch (err) {
        toast(err.message, 'error');
      }
      return;
    }

    const actionEl = event.target.closest('[data-action]');
    if (actionEl) {
      const action = actionEl.dataset.action;

      if (action === 'bucket-menu') {
        openColumnMenu(actionEl, actionEl.closest('.column'));
        return;
      }
      if (action === 'new-bucket') {
        openBucketDialog(null);
        return;
      }
      if (action === 'new-epic') {
        openCreateTicket({ is_epic: true });
        return;
      }
      if (action === 'new-ticket' && actionEl.classList.contains('add-card')) {
        openQuickAdd(actionEl.dataset.bucket);
        return;
      }
      if (action === 'new-ticket') {
        openCreateTicket({
          // der runde Knopf am Handy legt in der Spalte an, die gerade zu sehen ist
          bucket_id: Number(actionEl.dataset.bucket || (actionEl.classList.contains('mobile-fab') && boardEl && $('.column', boardEl) && currentColumn().dataset.bucket)) || null,
          due_date: actionEl.dataset.due || null,
          title: actionEl.dataset.title || '',
          assignee_id: document.body.dataset.view === 'home' ? me.id : null // sonst fehlte sie in „Mein Tag“
        });
        return;
      }
      if (action === 'new-user') {
        openUserDialog(null);
        return;
      }
      if (action === 'edit-user') {
        openUserDialog(Number(actionEl.dataset.id));
        return;
      }
      if (action === 'activate-user') {
        const id = Number(actionEl.dataset.id);
        actionEl.disabled = true;
        try {
          await api('user.update', { id: id, is_active: true });
          window.location.reload();
        } catch (err) {
          actionEl.disabled = false;
          toast(err.message, 'error');
        }
        return;
      }
      if (action === 'delete-user') {
        const id = Number(actionEl.dataset.id);
        const name = actionEl.dataset.name || 'Dieser Nutzer';
        if (await askConfirm('Konto löschen?', name + ' wird dauerhaft entfernt. Aufgaben und Kommentare bleiben erhalten.', 'Konto löschen')) {
          try {
            await api('user.delete', { id: id });
            window.location.reload();
          } catch (err) {
            toast(err.message, 'error');
          }
        }
        return;
      }
    }

    if (justDragged) return;

    const cardTool = event.target.closest('[data-card-tool]');
    if (cardTool) {
      useCardTool(cardTool);
      return;
    }

    const foldBtn = event.target.closest('[data-check-toggle]');
    if (foldBtn) {
      const foldCard = foldBtn.closest('.card');
      setCardFold(foldCard, foldCard.querySelector('.card-fold').hidden);
      return;
    }
    if (event.target.closest('.card-fold')) return;

    const cardSketch = event.target.closest('[data-card-sketch]');
    if (cardSketch) {
      openSketchEditor(Number(cardSketch.dataset.cardSketch), Number(cardSketch.dataset.sketchId), true);
      return;
    }

    const sketchCard = event.target.closest('[data-sketch]');
    if (sketchCard) {
      openSketchEditor(currentTicketId, Number(sketchCard.dataset.sketch));
      return;
    }

    const card = event.target.closest('.card');
    if (card) {
      openTicket(card.dataset.id);
      return;
    }

    const ticketChip = event.target.closest('[data-ticket]');
    if (ticketChip) {
      openTicket(ticketChip.dataset.ticket, !!ticketChip.closest('#ticketBody'));
      return;
    }

    const cell = event.target.closest('.cal-cell');
    if (cell) {
      openCreateTicket({ due_date: cell.dataset.date });
    }
  });

  /* ---------------- Labels / Tag-Cloud ---------------- */

  const labelCreateForm = $('#labelCreateForm');
  if (labelCreateForm) {
    renderSwatches($('#labelSwatches'), labelCreateForm.elements.color);
    labelCreateForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const fields = labelCreateForm.elements;
      const name = fields.name.value.trim();
      if (!name) return;
      const button = labelCreateForm.querySelector('button[type=submit]');
      button.disabled = true;
      try {
        await api('label.create', { name: name, color: fields.color.value });
        window.location.reload();
      } catch (err) {
        button.disabled = false;
        toast(err.message, 'error');
      }
    });
  }

  /* ---------------- @-Erwähnungen ---------------- */

  function initMentions() {
    let menu = null;
    const state = { field: null, items: [], index: 0 };

    function ensureMenu() {
      const host = document.querySelector('dialog[open]') || document.body;
      if (!menu) {
        menu = document.createElement('div');
        menu.className = 'mention-menu';
        menu.hidden = true;
        menu.addEventListener('mousedown', function (event) { event.preventDefault(); });
        menu.addEventListener('click', function (event) {
          const item = event.target.closest('[data-mention-index]');
          if (!item || !state.field) return;
          choose(Number(item.dataset.mentionIndex));
        });
      }
      if (menu.parentNode !== host) {
        host.appendChild(menu);
      }
      return menu;
    }

    function hide() {
      if (menu) menu.hidden = true;
      state.field = null;
      state.items = [];
      state.index = 0;
    }

    function isField(element) {
      if (!element || element.disabled || element.readOnly) return false;
      if (element.tagName === 'TEXTAREA') return true;
      if (element.tagName === 'INPUT') return element.type === 'text';
      return false;
    }

    function tokenAt(field) {
      if (field.selectionStart === null || field.selectionStart !== field.selectionEnd) return null;
      const position = field.selectionStart;
      const before = field.value.slice(0, position);
      const match = before.match(/(^|[\s(])@([A-Za-z0-9._-]*)$/);
      if (!match) return null;
      const at = before.lastIndexOf('@');
      return { start: at, end: position, prefix: match[2].toLowerCase() };
    }

    function findMatches(field) {
      const token = tokenAt(field);
      if (!token) return null;
      const prefix = token.prefix;
      const found = boot.users.filter(function (user) {
        if (!user.is_active || !user.username) return false;
        const username = String(user.username || '').toLowerCase();
        const name = String(user.display_name || '').toLowerCase();
        if (username.indexOf(prefix) === 0) return true;
        return name.split(/\s+/).some(function (part) { return part.indexOf(prefix) === 0; });
      }).slice(0, 8);
      found.sort(function (a, b) {
        const aUser = String(a.username).toLowerCase().indexOf(prefix) === 0 ? 0 : 1;
        const bUser = String(b.username).toLowerCase().indexOf(prefix) === 0 ? 0 : 1;
        return aUser - bUser || String(a.display_name).localeCompare(String(b.display_name), 'de');
      });
      return { token: token, items: found };
    }

    function place(field) {
      const rect = field.getBoundingClientRect();
      let top = rect.bottom + 4;
      if (top + menu.offsetHeight > window.innerHeight) {
        top = Math.max(8, rect.top - menu.offsetHeight - 4);
      }
      menu.style.left = Math.max(8, Math.min(window.innerWidth - 300, rect.left)) + 'px';
      menu.style.top = top + 'px';
      menu.style.minWidth = Math.max(220, Math.min(rect.width, 300)) + 'px';
    }

    function render(field, items) {
      ensureMenu();
      state.field = field;
      state.items = items;
      state.index = 0;
      menu.innerHTML = items.map(function (user, index) {
        return '<button type="button" class="mention-item' + (index === 0 ? ' active' : '') + '" data-mention-index="' + index + '">' +
          avatarHTML(user.display_name, user.color) +
          '<span class="mention-name">' + esc(user.display_name) + '<small>@' + esc(user.username) + '</small></span>' +
          '</button>';
      }).join('') + '<div class="mention-hint">↑↓ wählen · Enter einfügen · Esc schließen</div>';
      menu.hidden = false;
      place(field);
    }

    function choose(index) {
      const field = state.field;
      const user = state.items[index];
      if (!field || !user) return;
      const token = tokenAt(field);
      if (!token) {
        hide();
        return;
      }
      const insert = '@' + user.username + ' ';
      field.value = field.value.slice(0, token.start) + insert + field.value.slice(token.end);
      const caret = token.start + insert.length;
      field.setSelectionRange(caret, caret);
      field.focus();
      field.dispatchEvent(new Event('input', { bubbles: true }));
      hide();
    }

    function updateActive() {
      if (!menu) return;
      $$('.mention-item', menu).forEach(function (item, index) {
        item.classList.toggle('active', index === state.index);
      });
      const active = menu.querySelector('.mention-item.active');
      if (active && active.scrollIntoView) active.scrollIntoView({ block: 'nearest' });
    }

    document.addEventListener('input', function (event) {
      const field = event.target;
      if (!isField(field)) return;
      const result = findMatches(field);
      if (!result || !result.items.length) {
        hide();
        return;
      }
      render(field, result.items);
    });

    document.addEventListener('keydown', function (event) {
      if (!state.field || !menu || menu.hidden || event.target !== state.field) return;
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        const count = state.items.length;
        if (!count) return;
        state.index = (state.index + (event.key === 'ArrowDown' ? 1 : -1) + count) % count;
        updateActive();
      } else if (event.key === 'Enter' || event.key === 'Tab') {
        event.preventDefault();
        choose(state.index);
      } else if (event.key === 'Escape') {
        event.preventDefault();
        hide();
      }
    });

    document.addEventListener('click', function (event) {
      if (!menu || menu.hidden) return;
      if (!event.target.closest('.mention-menu') && event.target !== state.field) hide();
    });

    document.addEventListener('blur', function (event) {
      if (event.target === state.field) {
        window.setTimeout(hide, 140);
      }
    }, true);

    window.addEventListener('scroll', function (event) {
      // nicht, wenn nur die Liste oder der Text im Feld rollt
      if (state.field && event.target !== state.field && event.target.contains(state.field)) hide();
    }, true);
    window.addEventListener('resize', function () {
      if (menu && !menu.hidden) hide();
    });
  }

  initMentions();

  /* ---------------- Text formatieren ----------------
     Knöpfe über Textfeldern, die Markdown verstehen. Sie arbeiten mit der Auswahl oder dem Wort am Cursor;
     noch einmal gedrückt, nehmen sie das Format wieder weg. */

  const LINE_START = /^\s*(?:#{1,6}|[-*+]|\d+[.)])\s+/;

  /* withFiles: nur in der offenen Aufgabe, sonst gäbe es nichts zum Anhängen */
  function formatBarHTML(withFiles) {
    const key = onMac ? '⌘' : 'Strg+';
    return '<div class="format-bar" role="toolbar" aria-label="Text formatieren">' + [
      ['bold', 'Fett (' + key + 'B)', '<path stroke-width="2.8" d="M7 5h6a3.5 3.5 0 0 1 0 7H7zM7 12h7a3.5 3.5 0 0 1 0 7H7z"/>'],
      ['italic', 'Kursiv (' + key + 'I)', '<path d="M10 5h7M7 19h7M14 5l-4 14"/>'],
      ['heading', 'Überschrift', '<path d="M6 5v14M18 5v14M6 12h12"/>'],
      ['bullet', 'Liste', '<path d="M10 6h10M10 12h10M10 18h10"/><circle cx="4.5" cy="6" r=".7"/><circle cx="4.5" cy="12" r=".7"/><circle cx="4.5" cy="18" r=".7"/>'],
      ['number', 'Nummerierte Liste', '<path d="M10 6h10M10 12h10M10 18h10M3.6 5.2 5 4.4V9M3.5 15.2c.5-1 2.6-.9 2.6.4 0 1.2-2.6 2-2.6 3.4h2.7"/>'],
      ['quote', 'Zitat', '<path d="M5 5v14M10 8h10M10 12h10M10 16h6"/>'],
      ['code', 'Code', '<path d="m8 7-5 5 5 5M16 7l5 5-5 5"/>'],
      ['link', 'Link', '<path d="M10 13a5 5 0 0 0 7.5.5l2-2a5 5 0 0 0-7-7l-1.2 1.2"/><path d="M14 11a5 5 0 0 0-7.5-.5l-2 2a5 5 0 0 0 7 7l1.2-1.2"/>']
    ].concat(withFiles ? [['attach', 'Datei anhängen', ICON.attach]] : []).map(function (item, index) {
      return '<button type="button" data-format="' + item[0] + '" title="' + item[1] + '" aria-label="' + item[1] + '"' + (index ? ' tabindex="-1"' : '') + '>' +
        (item[0] === 'attach' ? item[2] : '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + item[2] + '</svg>') + '</button>';
    }).join('') + '</div>';
  }

  function formatBarOf(area) {
    const bar = area.previousElementSibling;
    return bar && bar.classList.contains('format-bar') ? bar : null;
  }

  /* Ersetzt from bis to so, dass Strg+Z im Feld weiter geht, und wählt danach start bis end aus */
  function replaceText(area, from, to, text, start, end) {
    if (area.maxLength > 0 && area.value.length - (to - from) + text.length > area.maxLength) {
      toast('Hier passen höchstens ' + area.maxLength + ' Zeichen hinein.', 'error');
      return;
    }
    area.focus({ preventScroll: true });
    if (to > from || text) {
      area.setSelectionRange(from, to);
      if (!(text ? document.execCommand('insertText', false, text) : document.execCommand('delete'))) {
        area.setRangeText(text, from, to, 'end');
        area.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }
    area.setSelectionRange(start, end);
  }

  /* Fett, kursiv, Code: Zeichen vor und hinter den Text setzen oder wieder wegnehmen */
  function formatAround(area, mark) {
    const text = area.value;
    const size = mark.length;
    let from = area.selectionStart;
    let to = area.selectionEnd;
    const count = function (at, step) {
      let n = 0;
      while (text.charAt(at + n * step) === mark.charAt(0)) n++;
      return n;
    };
    // Bei *** steckt beides drin, ein einzelner Stern ist nur kursiv
    const fits = function (n) { return mark === '*' ? n === 1 || n > 2 : n >= size; };

    while (from < to && /\s/.test(text.charAt(from))) from++;
    while (to > from && /\s/.test(text.charAt(to - 1))) to--;
    if (text.slice(from, to).indexOf('\n') !== -1) {
      formatManyLines(area, mark, from, to);
      return;
    }
    let caret = -1;
    if (from === to) {
      const before = count(from - 1, -1);
      const after = count(from, 1);
      if (fits(before) && fits(after)) {
        replaceText(area, from - size, from + size, '', from - size, from - size);
        return;
      }
      const lineStart = text.slice(0, from).lastIndexOf('\n') + 1;
      if (fits(after) && text.slice(lineStart, from).indexOf(mark) !== -1) { // am Ende des fetten Texts: dahinter weiterschreiben
        area.focus({ preventScroll: true });
        area.setSelectionRange(from + size, from + size);
        return;
      }
      caret = from;
      while (/[\p{L}\p{N}]/u.test(text.charAt(from - 1))) from--;
      while (/[\p{L}\p{N}]/u.test(text.charAt(to))) to++;
    } else if (to - from > 2 * size && fits(count(from, 1)) && fits(count(to - 1, -1))) { // Zeichen mit ausgewählt
      from += size;
      to -= size;
    }
    const inner = text.slice(from, to);
    const wrapped = inner !== '' && fits(count(from - 1, -1)) && fits(count(to, 1));
    const shift = wrapped ? -size : size;
    const start = caret < 0 ? from + shift : caret + shift;
    const end = caret < 0 ? to + shift : caret + shift;
    if (wrapped) replaceText(area, from - size, to + size, inner, start, end);
    else replaceText(area, from, to, mark + inner + mark, start, end);
  }

  /* Dasselbe über mehrere Zeilen: Code wird ein Block, sonst bekommt jede Zeile ihre Zeichen */
  function formatManyLines(area, mark, from, to) {
    const block = mark === '`' ? selectedLines(area) : { from: from, to: to, text: area.value.slice(from, to) };
    const lines = block.text.split('\n');
    let result;
    if (mark === '`') {
      const fenced = lines.length > 2 && /^```/.test(lines[0]) && /^```\s*$/.test(lines[lines.length - 1]);
      result = fenced ? lines.slice(1, -1) : ['```'].concat(lines, '```');
    } else {
      const parts = lines.map(function (line) { return line.match(/^(\s*(?:(?:#{1,6}|[-*+]|\d+[.)]|>)\s+)?)(.*?)(\s*)$/); });
      const isWrapped = function (body) {
        return body.length > 2 * mark.length && body.slice(0, mark.length) === mark && body.slice(-mark.length) === mark &&
          (mark !== '*' || (body.charAt(1) !== '*' || body.charAt(2) === '*'));
      };
      const filled = parts.filter(function (part) { return part[2] !== ''; });
      const remove = filled.every(function (part) { return isWrapped(part[2]); });
      result = parts.map(function (part) {
        if (part[2] === '') return part[0];
        const body = remove ? part[2].slice(mark.length, -mark.length) : (isWrapped(part[2]) ? part[2] : mark + part[2] + mark);
        return part[1] + body + part[3];
      });
    }
    const text = result.join('\n');
    replaceText(area, block.from, block.to, text, block.from, block.from + text.length);
  }

  /* Ganze Zeilen, die die Auswahl berührt */
  function selectedLines(area) {
    const text = area.value;
    const from = text.slice(0, area.selectionStart).lastIndexOf('\n') + 1;
    // Reicht die Auswahl nur bis zum Anfang einer Zeile, gehört die nicht dazu
    let to = text.indexOf('\n', area.selectionEnd > area.selectionStart ? area.selectionEnd - 1 : area.selectionEnd);
    if (to < 0) to = text.length;
    return { from: from, to: to, text: text.slice(from, to) };
  }

  /* Überschrift, Listen, Zitat: Zeichen am Zeilenanfang */
  function formatLines(area, kind) {
    const own = { heading: /^#{1,6}\s+/, bullet: /^\s*[-*+]\s+/, number: /^\s*\d+[.)]\s+/, quote: /^\s*>\s?/ }[kind];
    const block = selectedLines(area);
    const lines = block.text.split('\n');
    const filled = lines.filter(function (line) { return line.trim() !== ''; });
    const remove = filled.length > 0 && filled.every(function (line) { return own.test(line); });
    const above = area.value.slice(0, Math.max(0, block.from - 1)).split('\n').pop().match(/^\s*(\d+)[.)]\s/);
    let number = above ? Number(above[1]) : 0;
    const text = lines.map(function (line) {
      if (remove) return line.replace(own, '');
      if (line.trim() === '' && lines.length > 1) return line;
      const start = { heading: '## ', bullet: '- ', number: ++number + '. ', quote: '> ' }[kind];
      return start + (kind === 'quote' ? line : line.replace(LINE_START, ''));
    }).join('\n');
    if (area.selectionStart !== area.selectionEnd) {
      replaceText(area, block.from, block.to, text, block.from, block.from + text.length);
    } else {
      const caret = Math.max(block.from, area.selectionStart + text.length - block.text.length);
      replaceText(area, block.from, block.to, text, caret, caret);
    }
  }

  /* Kleines Formular für Adresse und Text; steht der Cursor in einem Link, ändert es den */
  function openLinkForm(area, button) {
    let from = area.selectionStart;
    let to = area.selectionEnd;
    let address = '';
    let label = area.value.slice(from, to);
    const links = /(!?)\[([^\]\n]*)\]\(([^)\s]*)\)/g;
    let hit = links.exec(area.value);
    while (hit && !address) {
      if (!hit[1] && (from === to ? hit.index < from && from < links.lastIndex : hit.index <= from && to <= links.lastIndex)) {
        from = hit.index;
        to = links.lastIndex;
        label = hit[2];
        address = hit[3];
      }
      hit = links.exec(area.value);
    }
    if (!address && /^(https?:\/\/|www\.)\S+$/i.test(label.trim())) {
      address = label.trim();
      label = '';
    }
    openPop(button, '<form class="pop-form">' +
      '<label class="field">Adresse<input name="address" inputmode="url" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="https://…" required></label>' +
      '<label class="field">Text<input name="label" autocomplete="off" placeholder="wie die Adresse"></label>' +
      '<button type="submit" class="btn primary">Übernehmen</button></form>', null, area);
    if (!popMenu) return;
    const form = $('form', popMenu.el);
    form.elements.address.value = address;
    form.elements.label.value = label.replace(/\s*\n\s*/g, ' ').trim();
    form.elements.address.focus({ preventScroll: true });
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      let url = form.elements.address.value.trim();
      if (!url) return;
      if (!/^(https?:\/\/|mailto:|\/|#)/i.test(url)) url = (/^[^\s@/]+@[^\s@/]+$/.test(url) ? 'mailto:' : 'https://') + url;
      const text = linkText(form.elements.label.value.trim() || form.elements.address.value.trim(), url);
      closePop(false);
      replaceText(area, from, to, text, from + text.length, from + text.length);
    });
  }

  function linkText(label, url) {
    return '[' + label.replace(/[[\]]/g, '') + '](' + url.replace(/\s/g, '%20').replace(/\(/g, '%28').replace(/\)/g, '%29') + ')';
  }

  function applyFormat(area, kind, button) {
    const mark = { bold: '**', italic: '*', code: '`' }[kind];
    if (mark) formatAround(area, mark);
    else if (kind === 'link') openLinkForm(area, button);
    else if (kind === 'attach') pickFiles(area);
    else formatLines(area, kind);
  }

  // Beim Drücken bleibt der Cursor im Textfeld, am Handy damit auch die Tastatur offen
  document.addEventListener('mousedown', function (event) {
    if (event.target.closest('.format-bar')) event.preventDefault();
  });
  document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-format]');
    if (!button) return;
    const area = button.parentNode.nextElementSibling;
    // Noch nie im Feld gewesen: hinten weiterschreiben
    if (document.activeElement !== area && !area.selectionEnd) area.setSelectionRange(area.value.length, area.value.length);
    applyFormat(area, button.dataset.format, button);
  });
  document.addEventListener('focusin', function (event) {
    if (event.target.matches('textarea') && formatBarOf(event.target)) formatBarOf(event.target).classList.add('on');
  });

  document.addEventListener('keydown', function (event) {
    if (event.defaultPrevented || event.isComposing || event.altKey || event.shiftKey) return;
    const button = event.target.closest('.format-bar [data-format]');
    if (button && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
      const next = event.key === 'ArrowRight' ? button.nextElementSibling : button.previousElementSibling;
      event.preventDefault();
      if (next) next.focus();
      return;
    }
    const area = event.target.matches('textarea') && formatBarOf(event.target) ? event.target : null;
    if (!area) return;
    if (onMac ? event.metaKey : event.ctrlKey) {
      const kind = { b: 'bold', i: 'italic' }[event.key.toLowerCase()];
      if (!kind) return;
      event.preventDefault();
      applyFormat(area, kind);
    } else if (event.key === 'Enter' && !event.metaKey && !event.ctrlKey && area.selectionStart === area.selectionEnd) {
      // In einer Liste geht die nächste Zeile als Listenpunkt weiter, ein leerer Punkt beendet sie
      const at = area.selectionStart;
      const start = area.value.slice(0, at).lastIndexOf('\n') + 1;
      const item = area.value.slice(start, at).match(/^(\s*)([-*+]|>|(\d+)([.)]))(\s+)(.*)$/);
      if (!item) return;
      event.preventDefault();
      if (item[6].trim() === '' && /^[^\S\n]*(\n|$)/.test(area.value.slice(at))) {
        replaceText(area, start, at, '', start, start);
      } else {
        const next = '\n' + item[1] + (item[3] ? Number(item[3]) + 1 + item[4] : item[2]) + item[5];
        replaceText(area, at, at, next, at + next.length, at + next.length);
      }
    }
  });

  // Eine Adresse auf markierten Text eingefügt macht ihn zum Link
  document.addEventListener('paste', function (event) {
    const area = event.target;
    if (event.defaultPrevented || !event.clipboardData || !area.matches || !area.matches('textarea') || !formatBarOf(area)) return;
    const label = area.value.slice(area.selectionStart, area.selectionEnd);
    const url = event.clipboardData.getData('text/plain').trim();
    if (!label.trim() || /\n|^https?:\/\//i.test(label) || !/^https?:\/\/\S+$/i.test(url)) return;
    event.preventDefault();
    const text = linkText(label, url);
    replaceText(area, area.selectionStart, area.selectionEnd, text, area.selectionStart + text.length, area.selectionStart + text.length);
  });

  $$('textarea[data-format-field]').forEach(function (area) { area.insertAdjacentHTML('beforebegin', formatBarHTML()); });

  /* ---------------- Beziehungen ---------------- */

  function initRelationGraph() {
    const svg = document.getElementById('relationGraph');
    const dataEl = document.getElementById('relationData');
    if (!svg || !dataEl) return;

    let graph;
    try {
      graph = JSON.parse(dataEl.textContent);
    } catch (e) {
      return;
    }

    const rawNodes = graph.nodes || [];
    const edges = (graph.edges || []).map(function (edge) {
      return {
        id: String(edge.id),
        from: Number(edge.from),
        to: Number(edge.to),
        type: edge.type === 'epic' ? 'epic' : 'dependency'
      };
    });
    if (!rawNodes.length) return;

    const W = 1100;
    const H = 620;
    // Breite der Kästen nach der wirklichen Schriftbreite, damit nichts übersteht
    const measure = (function () {
      const ctx = document.createElement('canvas').getContext('2d');
      const family = getComputedStyle(document.body).fontFamily;
      return function (text, size) {
        ctx.font = '600 ' + size + 'px ' + family;
        return ctx.measureText(text).width;
      };
    })();
    const NODE_MAX = 230;
    function fitText(text, size, max) {
      let value = String(text);
      if (measure(value, size) <= max) return value;
      while (value.length > 1 && measure(value + '…', size) > max) value = value.slice(0, -1);
      return value.trimEnd() + '…';
    }
    const nodes = rawNodes.map(function (node, index) {
      const angle = rawNodes.length > 1 ? (index / rawNodes.length) * Math.PI * 2 : 0;
      const metaText = fitText((node.key || ticketKey(node.id)) + ' · ' + (Number(node.is_epic) === 1 ? 'Epic · ' : '') + node.bucket_name, 12.5, NODE_MAX - 24);
      const titleText = fitText(node.title, 13.5, NODE_MAX - 24);
      return {
        metaText: metaText,
        titleText: titleText,
        id: Number(node.id),
        title: node.title,
        is_epic: Number(node.is_epic) === 1,
        bucketName: node.bucket_name,
        bucketColor: node.bucket_color,
        isDone: Number(node.is_done) === 1,
        assignee: node.assignee,
        labels: node.labels || [],
        w: Math.min(NODE_MAX, Math.max(124, 26 + Math.max(measure(titleText, 13.5), measure(metaText, 12.5)))),
        h: (node.labels || []).length ? 60 : 48,
        x: W / 2 + Math.cos(angle) * 240,
        y: H / 2 + Math.sin(angle) * 170,
        vx: 0,
        vy: 0
      };
    });
    const byId = {};
    nodes.forEach(function (node) { byId[node.id] = node; });

    const linkedOnly = document.getElementById('relLinkedOnly');
    const epicToggle = document.getElementById('relEpicLinks');
    const emptyBox = document.getElementById('relationEmpty');
    const stage = document.getElementById('relationStage');

    function activeEdges() {
      return edges.filter(function (edge) {
        return edge.type !== 'epic' || !epicToggle || epicToggle.checked;
      });
    }

    svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
    svg.innerHTML = '<defs>' +
      '<marker id="relArrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse"><path d="M 0 0 L 10 5 L 0 10 z" fill="currentColor"></path></marker>' +
      '<marker id="relEpicArrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse"><path d="M 0 0 L 10 5 L 0 10 z"></path></marker>' +
      '</defs><g id="relEdges" class="rel-edges"></g><g id="relNodes"></g>';
    const edgesLayer = svg.querySelector('#relEdges');
    const nodesLayer = svg.querySelector('#relNodes');

    function linkedSet() {
      const set = {};
      activeEdges().forEach(function (edge) {
        set[edge.from] = true;
        set[edge.to] = true;
      });
      return set;
    }

    function visible() {
      if (!linkedOnly || !linkedOnly.checked) return nodes.slice();
      const set = linkedSet();
      return nodes.filter(function (node) { return set[node.id]; });
    }

    function separateNodes(a, b) {
      const pad = 18;
      const dx = b.x - a.x;
      const dy = b.y - a.y;
      const overlapX = (a.w + b.w) / 2 + pad - Math.abs(dx);
      const overlapY = (a.h + b.h) / 2 + pad - Math.abs(dy);
      if (overlapX <= 0 || overlapY <= 0) return;
      if (overlapX < overlapY) {
        const shift = (overlapX / 2) * (dx < 0 ? -1 : 1);
        a.x -= shift;
        b.x += shift;
      } else {
        const shift = (overlapY / 2) * (dy < 0 ? -1 : 1);
        a.y -= shift;
        b.y += shift;
      }
    }

    function simulate(list) {
      const active = {};
      list.forEach(function (node) { active[node.id] = true; });
      const simulationEdges = activeEdges();
      for (let step = 0; step < 220; step++) {
        for (let i = 0; i < list.length; i++) {
          for (let j = i + 1; j < list.length; j++) {
            const a = list[i];
            const b = list[j];
            let dx = b.x - a.x;
            let dy = b.y - a.y;
            let dist = Math.sqrt(dx * dx + dy * dy) || 1;
            const minDist = (a.w + b.w) / 2 + 24;
            if (dist < minDist) dist = minDist;
            const force = 5600 / (dist * dist);
            const fx = (dx / dist) * force;
            const fy = (dy / dist) * force;
            a.vx -= fx; a.vy -= fy;
            b.vx += fx; b.vy += fy;
          }
        }
        simulationEdges.forEach(function (edge) {
          const a = byId[edge.from];
          const b = byId[edge.to];
          if (!a || !b || !active[a.id] || !active[b.id]) return;
          const dx = b.x - a.x;
          const dy = b.y - a.y;
          const dist = Math.sqrt(dx * dx + dy * dy) || 1;
          const force = (dist - 260) * 0.012;
          a.vx += (dx / dist) * force;
          a.vy += (dy / dist) * force;
          b.vx -= (dx / dist) * force;
          b.vy -= (dy / dist) * force;
        });
        list.forEach(function (node) {
          node.vx += (W / 2 - node.x) * 0.0016 + (Math.random() - 0.5) * 0.14;
          node.vy += (H / 2 - node.y) * 0.0024 + (Math.random() - 0.5) * 0.14;
          node.vx *= 0.86;
          node.vy *= 0.86;
          node.x += Math.max(-14, Math.min(14, node.vx));
          node.y += Math.max(-14, Math.min(14, node.vy));
          node.x = Math.max(node.w / 2 + 10, Math.min(W - node.w / 2 - 10, node.x));
          node.y = Math.max(node.h / 2 + 10, Math.min(H - node.h / 2 - 10, node.y));
        });
        for (let i = 0; i < list.length; i++) {
          for (let j = i + 1; j < list.length; j++) {
            separateNodes(list[i], list[j]);
          }
        }
        list.forEach(function (node) {
          node.x = Math.max(node.w / 2 + 10, Math.min(W - node.w / 2 - 10, node.x));
          node.y = Math.max(node.h / 2 + 10, Math.min(H - node.h / 2 - 10, node.y));
        });
      }
    }

    function renderEdges(list) {
      const active = {};
      list.forEach(function (node) { active[node.id] = true; });
      let html = '';
      activeEdges().forEach(function (edge) {
        const a = byId[edge.from];
        const b = byId[edge.to];
        if (!a || !b || !active[a.id] || !active[b.id]) return;
        const dx = b.x - a.x;
        const dy = b.y - a.y;
        const dist = Math.sqrt(dx * dx + dy * dy) || 1;
        const ux = dx / dist;
        const uy = dy / dist;
        const aScale = Math.min((a.w / 2 + 6) / Math.abs(ux || 1), (a.h / 2 + 6) / Math.abs(uy || 1));
        const bScale = Math.min((b.w / 2 + 9) / Math.abs(ux || 1), (b.h / 2 + 9) / Math.abs(uy || 1));
        const x1 = a.x + ux * aScale;
        const y1 = a.y + uy * aScale;
        const x2 = b.x - ux * bScale;
        const y2 = b.y - uy * bScale;
        const isEpic = edge.type === 'epic';
        html += '<line class="rel-edge' + (isEpic ? ' rel-edge-epic' : '') + '" x1="' + x1 + '" y1="' + y1 + '" x2="' + x2 + '" y2="' + y2 + '" marker-end="url(#' + (isEpic ? 'relEpicArrow' : 'relArrow') + ')"></line>';
      });
      edgesLayer.innerHTML = html;
    }

    function nodeHTML(node) {
      const labels = node.labels.slice(0, 8).map(function (label, index) {
        return '<circle cx="' + (16 + index * 11) + '" cy="' + (node.h - 11) + '" r="3.5" fill="' + esc(label.color) + '"><title>' + esc(label.name) + '</title></circle>';
      }).join('');
      return '<g class="rel-node' + (node.isDone ? ' done' : '') + (node.is_epic ? ' epic' : '') + '" data-ticket-id="' + node.id + '" transform="translate(' + (node.x - node.w / 2) + ',' + (node.y - node.h / 2) + ')">' +
        '<title>' + esc(node.key || ticketKey(node.id)) + ' ' + esc(node.title) + '\n' + esc(node.bucketName) + (node.assignee ? ' · ' + esc(node.assignee) : '') + (node.labels.length ? '\nLabels: ' + esc(node.labels.map(function (l) { return l.name; }).join(', ')) : '') + '</title>' +
        '<rect width="' + node.w + '" height="' + node.h + '" rx="9" style="stroke:' + esc(node.bucketColor) + '"></rect>' +
        '<text class="rel-node-meta" x="12" y="19" style="--c:' + esc(node.bucketColor) + '">' + esc(node.metaText) + '</text>' +
        '<text class="rel-node-title" x="12" y="37">' + esc(node.titleText) + '</text>' +
        labels +
        '</g>';
    }

    let lastVisible = [];

    function render() {
      const list = visible();
      lastVisible = list;
      if (stage) stage.classList.toggle('is-empty', list.length === 0);
      if (emptyBox) emptyBox.hidden = list.length !== 0;
      if (!list.length) {
        edgesLayer.innerHTML = '';
        nodesLayer.innerHTML = '';
        return;
      }
      if (!svg.dataset.simulated) {
        simulate(list);
        svg.dataset.simulated = '1';
      }
      renderEdges(list);
      nodesLayer.innerHTML = list.map(nodeHTML).join('');
    }

    let dragNode = null;
    let dragOffset = { x: 0, y: 0 };
    let moved = false;

    function svgPoint(event) {
      const point = svg.createSVGPoint();
      point.x = event.clientX;
      point.y = event.clientY;
      return point.matrixTransform(svg.getScreenCTM().inverse());
    }

    nodesLayer.addEventListener('pointerdown', function (event) {
      const group = event.target.closest('.rel-node');
      if (!group) return;
      const node = byId[Number(group.dataset.ticketId)];
      if (!node) return;
      const point = svgPoint(event);
      dragNode = node;
      dragOffset.x = point.x - node.x;
      dragOffset.y = point.y - node.y;
      moved = false;
      group.setPointerCapture(event.pointerId);
    });

    nodesLayer.addEventListener('pointermove', function (event) {
      if (!dragNode) return;
      const point = svgPoint(event);
      dragNode.x = point.x - dragOffset.x;
      dragNode.y = point.y - dragOffset.y;
      moved = true;
      const group = nodesLayer.querySelector('.rel-node[data-ticket-id="' + dragNode.id + '"]');
      if (group) {
        group.setAttribute('transform', 'translate(' + (dragNode.x - dragNode.w / 2) + ',' + (dragNode.y - dragNode.h / 2) + ')');
      }
      renderEdges(lastVisible);
    });

    nodesLayer.addEventListener('pointerup', function () {
      dragNode = null;
    });

    nodesLayer.addEventListener('click', function (event) {
      const group = event.target.closest('.rel-node');
      if (!group || moved) return;
      window.location.href = ticketShortPath(Number(group.dataset.ticketId));
    });

    if (linkedOnly) linkedOnly.addEventListener('change', render);
    if (epicToggle) {
      epicToggle.addEventListener('change', function () {
        delete svg.dataset.simulated;
        render();
      });
    }
    render();
  }

  initRelationGraph();

  /* ---------------- Init ---------------- */

  const themeNames = { dark: 'Nacht', loden: 'Loden', fuchs: 'Fuchs', bordeaux: 'Bordeaux', mitternacht: 'Mitternacht', kohle: 'Kohle', light: 'Hell' };

  function setTheme(theme) {
    if (!themeNames[theme]) theme = 'dark';
    document.documentElement.setAttribute('data-theme', theme);
    try { localStorage.setItem('kanban-theme', theme); } catch (e) { /* ignore */ }
    // Browserleiste am Handy in der Hintergrundfarbe des Schemas einfärben
    const themeMeta = document.querySelector('meta[name="theme-color"]');
    if (themeMeta) {
      const bg = getComputedStyle(document.documentElement).getPropertyValue('--bg').trim();
      if (bg) themeMeta.setAttribute('content', bg);
    }
    $$('[data-theme-choice]').forEach(function (btn) { btn.classList.toggle('active', btn.dataset.themeChoice === theme); });
  }

  setTheme(document.documentElement.getAttribute('data-theme') || 'dark');

  /* Aufklappmenüs (details.menu) schließen beim Klick daneben, nach einer Auswahl und mit Esc */
  document.addEventListener('click', function (event) {
    const choice = event.target.closest('[data-theme-choice]');
    if (choice) setTheme(choice.dataset.themeChoice);
    $$('details.menu[open]').forEach(function (menu) {
      if (!menu.contains(event.target) || (!choice && event.target.closest('.menu-box a, .menu-box button'))) menu.open = false;
    });
  });
  document.addEventListener('keydown', function (event) {
    const menu = event.key === 'Escape' && $('details.menu[open]');
    if (!menu) return;
    event.preventDefault();
    menu.open = false;
    $('summary', menu).focus();
  });

  /* ---------------- Personenauswahl als Suchfeld ----------------
     Macht aus einem <select> mit Personen ein Suchfeld mit höchstens 5 Treffern.
     Der <select> bleibt (versteckt) die Quelle: Auswahl setzt seinen Wert und löst „change“ aus. */
  const PICKER_MAX = 5;
  function enhanceUserSelect(select) {
    if (!select || select.dataset.picker === '1') return;
    select.dataset.picker = '1';
    const wrap = document.createElement('div');
    wrap.className = 'user-picker';
    const input = document.createElement('input');
    input.type = 'search';
    input.className = 'user-picker-input' + (select.classList.contains('tk-select') ? ' tk-select' : '');
    input.autocomplete = 'off';
    input.spellcheck = false;
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-label', select.getAttribute('aria-label') || 'Person suchen');
    const list = document.createElement('div');
    list.className = 'user-picker-list';
    list.setAttribute('role', 'listbox');
    list.hidden = true;
    select.parentNode.insertBefore(wrap, select);
    wrap.appendChild(input);
    wrap.appendChild(list);
    wrap.appendChild(select);
    select.hidden = true;
    select.tabIndex = -1;

    const options = function () {
      return Array.prototype.slice.call(select.options).map(function (o) { return { value: o.value, label: o.textContent.trim() }; });
    };
    const currentLabel = function () {
      const o = select.options[select.selectedIndex];
      return o ? o.textContent.trim() : '';
    };
    const faceOf = function (value, label) {
      const person = (boot.users || []).find(function (user) { return String(user.id) === value; });
      return value && value !== 'none' ? avatarHTML(label, person && person.color) : avatarHTML();
    };
    const face = document.createElement('span');
    face.className = 'user-picker-face';
    if (select.classList.contains('tk-select')) wrap.insertBefore(face, input);
    const showCurrent = function () {
      input.value = currentLabel();
      face.innerHTML = faceOf(select.value, currentLabel());
    };
    let active = 0;
    let shown = [];
    let showAll = false;

    function render() {
      const q = foldText(input.value.trim());
      const all = options();
      const isCurrent = input.value.trim() === currentLabel();
      const matches = all.filter(function (o) { return !q || isCurrent || foldText(o.label).indexOf(q) !== -1; });
      shown = showAll ? matches : matches.slice(0, PICKER_MAX);
      if (active >= shown.length) active = 0;
      list.innerHTML = shown.map(function (o, i) {
        return '<button type="button" class="user-picker-item' + (i === active ? ' active' : '') + (o.value === select.value ? ' selected' : '') + '" data-value="' + esc(o.value) + '" role="option">' +
          faceOf(o.value, o.label) + '<span>' + esc(o.label) + '</span></button>';
      }).join('') +
        (!showAll && matches.length > PICKER_MAX ? '<button type="button" class="user-picker-more user-picker-showall">' + (matches.length - PICKER_MAX) + ' weitere anzeigen <span>oder Suche verfeinern</span></button>' : '') +
        (!matches.length ? '<div class="user-picker-more">Niemand gefunden</div>' : '');
      list.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    }
    function close(restore) {
      list.hidden = true;
      input.setAttribute('aria-expanded', 'false');
      if (restore) showCurrent();
    }
    function choose(value) {
      if (select.value !== value) {
        select.value = value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
      }
      showCurrent();
      close(false);
    }
    showCurrent();
    input.addEventListener('focus', function () { input.select(); active = 0; showAll = false; render(); });
    input.addEventListener('input', function () { active = 0; showAll = false; render(); });
    input.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowDown') { event.preventDefault(); if (list.hidden) render(); active = Math.min(shown.length - 1, active + 1); render(); }
      else if (event.key === 'ArrowUp') { event.preventDefault(); active = Math.max(0, active - 1); render(); }
      else if (event.key === 'Enter') { if (!list.hidden && shown[active]) { event.preventDefault(); choose(shown[active].value); } }
      else if (event.key === 'Escape') { if (!list.hidden) { event.preventDefault(); event.stopPropagation(); close(true); } }
      else if (event.key === 'Tab') { close(true); }
    });
    list.addEventListener('mousedown', function (event) { event.preventDefault(); });
    list.addEventListener('click', function (event) {
      if (event.target.closest('.user-picker-showall')) { showAll = true; render(); input.focus(); return; }
      const item = event.target.closest('.user-picker-item');
      if (item) choose(item.dataset.value);
    });
    input.addEventListener('blur', function () { window.setTimeout(function () { close(true); }, 120); });
    select.addEventListener('kanban:refresh', showCurrent);
  }

  /* Filterzeile der Liste: Leeres gar nicht erst in die Adresse schreiben */
  $$('.list-bar').forEach(function (form) {
    form.addEventListener('formdata', function (event) {
      Array.from(event.formData).forEach(function (entry) {
        if (entry[1] === '') event.formData.delete(entry[0]);
      });
    });
  });

  /* ---------------- Ersatz für Inline-Ereignisse (CSP) ---------------- */
  document.addEventListener('change', function (event) {
    const auto = event.target.closest('[data-autosubmit]');
    if (auto && auto.form) { auto.form.submit(); return; }
    const lanes = event.target.closest('[data-lanes-select]');
    if (lanes) {
      $$('.lane-mode').forEach(function (label) { label.classList.toggle('selected', label.contains(lanes)); });
      $('#laneDialog').close();
      const url = new URL(pageUrl);
      url.searchParams.set('lanes', lanes.value);
      loadBoard(url.href, true);
    }
  });
  document.addEventListener('submit', async function (event) {
    const form = event.target.closest('form[data-confirm]');
    if (!form) return;
    event.preventDefault();
    const button = event.submitter;
    const label = button.textContent.trim();
    if (!await askConfirm(label + '?', form.dataset.confirm, label)) return;
    form.removeAttribute('data-confirm');
    form.requestSubmit(button);
  }, true);

  /* ---------------- Push-Benachrichtigungen (Profil) ---------------- */
  (function initPush() {
    const panel = $('#pushPanel');
    if (!panel) return;
    const status = $('#pushStatus');
    const btnOn = $('#pushEnable');
    const btnOff = $('#pushDisable');
    const btnTest = $('#pushTest');
    const isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent);
    const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    function keyBytes(b64u) {
      const b64 = b64u.replace(/-/g, '+').replace(/_/g, '/') + '==='.slice((b64u.length + 3) % 4);
      const raw = atob(b64);
      const out = new Uint8Array(raw.length);
      for (let i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
      return out;
    }
    function show(text, on) {
      status.textContent = text;
      btnOn.hidden = on !== false;
      btnOff.hidden = on !== true;
      btnTest.hidden = on !== true;
    }
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
      show(isIOS && !standalone
        ? 'Am iPhone gehen Push-Nachrichten nur in der installierten App: im Safari-Menü „Teilen → Zum Home-Bildschirm“, dann hier einschalten.'
        : 'Dieser Browser unterstützt keine Push-Benachrichtigungen.', null);
      return;
    }
    async function refresh() {
      const reg = await navigator.serviceWorker.ready;
      const sub = await reg.pushManager.getSubscription();
      if (Notification.permission === 'denied') {
        show('Benachrichtigungen sind für diese Seite im Browser blockiert. Erlaube sie in den Website-Einstellungen.', null);
      } else if (sub) {
        show('Eingeschaltet: Dieses Gerät bekommt Benachrichtigungen.', true);
      } else {
        show('Ausgeschaltet auf diesem Gerät.', false);
      }
    }
    btnOn.addEventListener('click', async function () {
      btnOn.disabled = true;
      try {
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') { await refresh(); return; }
        const reg = await navigator.serviceWorker.ready;
        const key = (await api('push.key', {})).key;
        const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes(key) });
        await api('push.subscribe', sub.toJSON());
        toast('Push-Benachrichtigungen eingeschaltet');
      } catch (err) {
        toast(err.message || 'Einschalten fehlgeschlagen', 'error');
      } finally {
        btnOn.disabled = false;
        refresh();
      }
    });
    btnOff.addEventListener('click', async function () {
      const reg = await navigator.serviceWorker.ready;
      const sub = await reg.pushManager.getSubscription();
      if (sub) {
        try { await api('push.unsubscribe', { endpoint: sub.endpoint }); } catch (e) { /* ignore */ }
        await sub.unsubscribe();
      }
      toast('Push-Benachrichtigungen ausgeschaltet');
      refresh();
    });
    btnTest.addEventListener('click', async function () {
      btnTest.disabled = true;
      try {
        const result = await api('push.test', {});
        toast(result.sent + ' Testnachricht(en) gesendet');
      } catch (err) {
        toast(err.message, 'error');
      } finally {
        btnTest.disabled = false;
      }
    });
    refresh();
  })();

  /* ---------------- App (PWA): Service Worker ---------------- */
  if ('serviceWorker' in navigator) {
    // Version anhängen: vorgeschaltete Proxys liefern sw.js sonst nach einem Update noch alt aus
    const appScript = document.querySelector('script[src*="assets/app.js?v="]');
    const swVersion = appScript ? '?v=' + encodeURIComponent(appScript.getAttribute('src').split('?v=')[1]) : '';
    navigator.serviceWorker.register('sw.js' + swVersion).catch(function () { /* ohne SW läuft alles normal */ });
  }

  /* ---------------- Berichte: Diagramme ---------------- */
  (function initReports() {
    const svgNS = 'http://www.w3.org/2000/svg';
    function el(name, attrs, text) {
      const node = document.createElementNS(svgNS, name);
      Object.keys(attrs || {}).forEach(function (key) { node.setAttribute(key, attrs[key]); });
      if (text !== undefined) node.textContent = text;
      return node;
    }
    function niceMax(v) { if (v <= 4) return 4; const step = Math.pow(10, Math.floor(Math.log10(v))); return Math.ceil(v / step) * step; }

    // Linien: erstellt (Reihe 1) und erledigt (Reihe 2), Fadenkreuz + Tooltip
    $$('[data-report-line]').forEach(function (box) {
      const weeks = JSON.parse(box.dataset.reportLine || '[]');
      if (!weeks.length) return;
      const W = Math.max(300, Math.round(box.clientWidth || 720)), H = 260, L = 34, R = 74, T = 14, B = 30;
      const labelEvery = W < 520 ? 3 : 2;
      const max = niceMax(Math.max.apply(null, weeks.map(function (w) { return Math.max(w.created, w.done); })));
      const x = function (i) { return L + (W - L - R) * (weeks.length === 1 ? 0.5 : i / (weeks.length - 1)); };
      const y = function (v) { return T + (H - T - B) * (1 - v / max); };
      const svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H, class: 'report-svg', role: 'img', 'aria-label': 'Erstellt und erledigt pro Woche' });
      for (let g = 0; g <= 4; g++) {
        const v = max / 4 * g;
        svg.appendChild(el('line', { x1: L, x2: W - R, y1: y(v), y2: y(v), class: 'report-grid' }));
        svg.appendChild(el('text', { x: L - 6, y: y(v) + 4, class: 'report-axis', 'text-anchor': 'end' }, String(Math.round(v))));
      }
      weeks.forEach(function (w, i) {
        if (i % labelEvery === 0 || i === weeks.length - 1) svg.appendChild(el('text', { x: x(i), y: H - 8, class: 'report-axis', 'text-anchor': 'middle' }, w.label));
      });
      // Beschriftungen am Linienende: liegen die Werte nah beieinander, auseinanderrücken
      const endWeek = weeks[weeks.length - 1];
      const endY = { created: y(endWeek.created) + 4, done: y(endWeek.done) + 4 };
      const upper = endY.created <= endY.done ? 'created' : 'done';
      const lower = upper === 'created' ? 'done' : 'created';
      if (endY[lower] - endY[upper] < 16) {
        const middle = Math.min(H - B - 6, Math.max(T + 12, (endY.created + endY.done) / 2));
        endY[upper] = middle - 8;
        endY[lower] = middle + 8;
      }
      [['created', 'report-s1', 'Erstellt'], ['done', 'report-s2', 'Erledigt']].forEach(function (s) {
        const d = weeks.map(function (w, i) { return (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(w[s[0]]).toFixed(1); }).join(' ');
        svg.appendChild(el('path', { d: d, class: 'report-line ' + s[1] }));
        const last = weeks.length - 1;
        svg.appendChild(el('circle', { cx: x(last), cy: y(weeks[last][s[0]]), r: 4, class: 'report-dot ' + s[1] }));
        svg.appendChild(el('text', { x: x(last) + 8, y: endY[s[0]], class: 'report-label' }, s[2] + ' ' + weeks[last][s[0]]));
      });
      const cross = el('line', { y1: T, y2: H - B, class: 'report-cross', visibility: 'hidden' });
      svg.appendChild(cross);
      const hit = el('rect', { x: L, y: T, width: W - L - R, height: H - T - B, fill: 'transparent' });
      svg.appendChild(hit);
      const tip = document.createElement('div');
      tip.className = 'report-tip';
      tip.hidden = true;
      box.appendChild(svg);
      box.appendChild(tip);
      const legend = document.createElement('div');
      legend.className = 'report-legend';
      legend.innerHTML = '<span><i class="report-key report-s1"></i>Erstellt</span><span><i class="report-key report-s2"></i>Erledigt</span>';
      box.insertBefore(legend, svg);
      function show(evt) {
        const rect = svg.getBoundingClientRect();
        const px = (evt.clientX - rect.left) / rect.width * W;
        let i = Math.round((px - L) / ((W - L - R) / Math.max(1, weeks.length - 1)));
        i = Math.max(0, Math.min(weeks.length - 1, i));
        cross.setAttribute('x1', x(i)); cross.setAttribute('x2', x(i)); cross.setAttribute('visibility', 'visible');
        tip.innerHTML = '<strong>' + esc(weeks[i].label) + '</strong> · ab ' + esc(weeks[i].from) +
          '<br><i class="report-key report-s1"></i>Erstellt ' + weeks[i].created + '<br><i class="report-key report-s2"></i>Erledigt ' + weeks[i].done;
        tip.hidden = false;
        const left = x(i) / W * rect.width;
        tip.style.left = Math.min(rect.width - 150, Math.max(0, left + 10)) + 'px';
        tip.style.top = '30px';
      }
      hit.addEventListener('pointermove', show);
      hit.addEventListener('pointerdown', show);
      hit.addEventListener('pointerleave', function () { tip.hidden = true; cross.setAttribute('visibility', 'hidden'); });
    });

    // Balken: eine Reihe, Werte über den Balken
    $$('[data-report-bars]').forEach(function (box) {
      const bins = JSON.parse(box.dataset.reportBars || '{}');
      const keys = Object.keys(bins);
      if (!keys.length) return;
      const W = Math.max(300, Math.round(box.clientWidth || 720)), H = 220, L = 10, R = 10, T = 22, B = 30;
      const max = Math.max(1, Math.max.apply(null, keys.map(function (k) { return bins[k]; })));
      const slot = (W - L - R) / keys.length;
      const bw = Math.min(64, slot * 0.6);
      const svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H, class: 'report-svg', role: 'img', 'aria-label': 'Durchlaufzeit' });
      svg.appendChild(el('line', { x1: L, x2: W - R, y1: H - B, y2: H - B, class: 'report-grid' }));
      keys.forEach(function (k, i) {
        const v = bins[k];
        const h = (H - T - B) * v / max;
        const cx = L + slot * i + slot / 2;
        const bar = el('path', { d: 'M' + (cx - bw / 2) + ' ' + (H - B) + ' V' + (H - B - h + Math.min(4, h)) + ' q0 -' + Math.min(4, h) + ' ' + Math.min(4, h) + ' -' + Math.min(4, h) + ' H' + (cx + bw / 2 - Math.min(4, h)) + ' q' + Math.min(4, h) + ' 0 ' + Math.min(4, h) + ' ' + Math.min(4, h) + ' V' + (H - B) + ' Z', class: 'report-bar-mark' });
        bar.appendChild(el('title', {}, k + ': ' + v));
        svg.appendChild(bar);
        svg.appendChild(el('text', { x: cx, y: H - B - h - 6, class: 'report-label', 'text-anchor': 'middle' }, String(v)));
        svg.appendChild(el('text', { x: cx, y: H - 8, class: 'report-axis', 'text-anchor': 'middle' }, W < 520 ? k.replace(' Tage', '').replace(' Tag', '').replace('über ', '>') : k));
      });
      box.appendChild(svg);
    });
  })();

  /* ---------------- Swimlanes: einklappen (gemerkt im Browser) ---------------- */
  const LANE_STORE = 'kanban-lanes-collapsed';
  function collapsedLanes() {
    try { return JSON.parse(localStorage.getItem(LANE_STORE) || '[]'); } catch (e) { return []; }
  }
  function applyLaneCollapse() {
    const closed = collapsedLanes();
    $$('.lane').forEach(function (lane) {
      const isClosed = closed.indexOf(lane.dataset.laneKey) !== -1;
      lane.classList.toggle('collapsed', isClosed);
      const head = lane.querySelector('.lane-head');
      if (head) head.setAttribute('aria-expanded', isClosed ? 'false' : 'true');
    });
  }
  document.addEventListener('click', function (event) {
    const head = event.target.closest('[data-lane-toggle]');
    if (!head) return;
    const key = head.dataset.laneToggle;
    let closed = collapsedLanes();
    closed = closed.indexOf(key) !== -1 ? closed.filter(function (k) { return k !== key; }) : closed.concat([key]);
    try { localStorage.setItem(LANE_STORE, JSON.stringify(closed)); } catch (e) { /* ignore */ }
    applyLaneCollapse();
    alignLanes();
  });

  /* ---------------- Swimlanes: gleiche Zeilenhöhe über alle Spalten ---------------- */
  function alignLanes() {
    const board = $('#board');
    if (!board || !board.classList.contains('has-lanes')) return;
    const lanes = $$('.lane', board);
    lanes.forEach(function (lane) { lane.style.minHeight = ''; });
    if (window.innerWidth <= 760) return;
    const heights = {};
    lanes.forEach(function (lane) {
      const key = lane.dataset.laneKey;
      heights[key] = Math.max(heights[key] || 0, lane.offsetHeight);
    });
    lanes.forEach(function (lane) { lane.style.minHeight = heights[lane.dataset.laneKey] + 'px'; });
  }
  applyLaneCollapse();
  alignLanes();
  window.addEventListener('resize', alignLanes);
  window.addEventListener('load', alignLanes);

  /* ---------------- Schnellsuche (Strg+K) ----------------
     Projekte und Seiten kennt die Seite schon, sie erscheinen sofort und stehen oben. Aufgaben kommen vom Server nach. */

  const jumpDialog = $('#jumpDialog');
  const jumpField = $('#jumpField');
  const jumpList = $('#jumpList');
  const RECENT = 'kanban-recent-' + me.id;
  let jumpTickets = [];     // zuletzt gefundene Aufgaben
  let jumpRun = 0;
  let jumpTimer = 0;
  let jumpWaiting = false;  // Antwort steht noch aus
  let jumpEnter = false;    // Enter kam vor der Antwort
  let jumpMoved = false;    // selbst ausgewählt, das bleibt beim Eintreffen der Aufgaben stehen

  function recentTickets() {
    try { return JSON.parse(localStorage.getItem(RECENT)) || []; } catch (e) { return []; }
  }

  function rememberTicket(ticket) {
    const list = [{ id: ticket.id, key: ticket.key, title: ticket.title, project_id: boot.project_id }]
      .concat(recentTickets().filter(function (other) { return other.id !== ticket.id; })).slice(0, 6);
    try { localStorage.setItem(RECENT, JSON.stringify(list)); } catch (e) { /* dann ohne „Zuletzt geöffnet“ */ }
  }

  function projectDot(project) {
    return '<span class="project-dot" style="--c:' + esc(project.color) + '"></span>';
  }

  function jumpTicket(ticket) {
    const project = boot.projects.find(function (item) { return item.id === ticket.project_id; });
    if (!project) return null; // kein Zugriff mehr
    // Neben einem Board oder einer Liste öffnen sich nur Aufgaben aus deren Projekt, sonst wechselt die Seite
    const here = (softPage && !$('.search-result-head')) || ticket.project_id === (ticketFrom || boot).project_id;
    return {
      icon: projectDot(project),
      key: ticket.key,
      title: ticket.title,
      hint: [ticket.in_text ? 'im Text' : '', ticket.status, project.name].filter(Boolean).join(' · '),
      done: ticket.done,
      attrs: 'href="' + esc(ticketShortPathForKey(ticket.key)) + '"' + (here ? ' data-open="' + ticket.id + '" data-project="' + ticket.project_id + '"' : '')
    };
  }

  function jumpProjects() {
    return boot.projects.map(function (project) {
      return { icon: projectDot(project), title: project.name, hint: project.code, also: project.code, attrs: 'href="index.php?view=board&amp;project=' + esc(encodeURIComponent(project.code)) + '"' };
    });
  }

  /* Alle Seiten stehen in der Leiste und im Menü fürs Handy */
  function jumpPages() {
    return $$('.mobile-tabbar a').concat($$('.mobile-sheet a')).filter(function (link) {
      return boot.project_id || !/view=(board|calendar)\b/.test(link.href); // ohne Projekt gibt es beides noch nicht
    }).map(function (link) {
      const code = new URL(link.href).searchParams.get('project');
      const project = boot.projects.find(function (item) { return item.code === code; });
      return { icon: $('svg', link).outerHTML, title: $('span', link).textContent, hint: project ? project.name : '', attrs: 'href="' + esc(link.href) + '"' };
    });
  }

  function jumpActions(text) {
    const actions = [
      { icon: ICON.plus, title: 'Neues Projekt', attrs: 'href="index.php?view=projects&amp;new=1"' },
      { icon: '<b class="jump-help">?</b>', title: 'Tastenkürzel', attrs: 'data-shortcut-help' }
    ];
    if (boot.project_id) actions.unshift({ icon: ICON.plus, title: 'Neue Aufgabe', attrs: 'data-action="new-ticket"' });
    if (!text) return actions;
    const found = jumpMatches(actions, text);
    if (boot.project_id) {
      found.push({ icon: ICON.plus, title: '„' + text + '“ als neue Aufgabe anlegen', attrs: 'data-action="new-ticket" data-title="' + esc(text) + '"', wait: true });
      found.push({ icon: ICON.search, title: '„' + text + '“ in der Liste suchen', hint: boot.projects.find(function (item) { return item.id === boot.project_id; }).name, attrs: 'href="' + esc(projectUrl('search') + '&q=' + encodeURIComponent(text)) + '"', wait: true });
    }
    return found;
  }

  /* Jedes Wort muss vorkommen; was so anfängt, steht vorn */
  function jumpMatches(items, text) {
    const query = foldText(text);
    const words = query.split(/\s+/);
    const starts = function (item) { return foldText(item.title).indexOf(query) === 0 ? 0 : 1; };
    return items.filter(function (item) {
      const hay = foldText(item.title + ' ' + (item.also || ''));
      return words.every(function (word) { return hay.indexOf(word) !== -1; });
    }).sort(function (a, b) { return starts(a) - starts(b); });
  }

  function showJump() {
    const text = jumpField.value.trim();
    const groups = text
      ? [['Projekte und Seiten', jumpMatches(jumpProjects().concat(jumpPages()), text).slice(0, 5)], ['Aufgaben', jumpTickets.map(jumpTicket), true], ['Aktionen', jumpActions(text)]]
      : [['Zuletzt geöffnet', recentTickets().map(jumpTicket)], ['Projekte', jumpProjects()], ['Seiten', jumpPages()], ['Aktionen', jumpActions('')]];
    const before = jumpMoved && $('[aria-selected="true"]', jumpList);
    let count = 0;
    jumpList.innerHTML = groups.map(function (group) {
      const items = group[1].filter(Boolean);
      return items.length ? '<div role="group" aria-label="' + group[0] + '"><h3>' + group[0] + '</h3>' + items.map(function (item) {
        const tag = item.attrs.indexOf('href=') === 0 ? 'a' : 'button';
        return '<' + tag + ' class="jump-item' + (item.done ? ' is-done' : '') + '" role="option" tabindex="-1" id="jump-' + count++ + '" ' + item.attrs + (group[2] || item.wait ? ' data-wait' : '') + '>' +
          '<span class="jump-icon">' + item.icon + '</span>' +
          '<span class="jump-title">' + (item.key ? '<b>' + esc(item.key) + '</b> ' : '') + esc(item.title) + '</span>' +
          (item.hint ? '<small>' + esc(item.hint) + '</small>' : '') + '</' + tag + '>';
      }).join('') + '</div>' : '';
    }).join('');
    const items = $$('.jump-item', jumpList);
    if (items.length) pickJump(items.find(function (item) { return before && item.textContent === before.textContent; }) || items[0]);
    else jumpList.innerHTML = '<h3>Nichts gefunden</h3>';
  }

  function pickJump(item) {
    const old = $('[aria-selected="true"]', jumpList);
    if (old) old.removeAttribute('aria-selected');
    item.setAttribute('aria-selected', 'true');
    item.scrollIntoView({ block: 'nearest' });
    jumpField.setAttribute('aria-activedescendant', item.id);
  }

  async function findJump(run) {
    try {
      const found = await api('search.quick', { q: jumpField.value.trim() });
      if (run !== jumpRun) return;
      jumpTickets = found.tickets;
    } catch (err) {
      if (run !== jumpRun) return;
      toast(err.message, 'error');
      jumpEnter = false;
    }
    jumpWaiting = false;
    showJump();
    const chosen = $('[aria-selected="true"]', jumpList);
    if (jumpEnter && chosen) chosen.click();
  }

  function openJump() {
    if (jumpDialog.open) { jumpDialog.close(); return; }
    if ($('dialog[open]:not(#ticketDialog)')) return; // erst das offene Fenster abschließen
    jumpField.value = '';
    jumpTickets = [];
    jumpWaiting = jumpEnter = jumpMoved = false;
    jumpDialog.showModal();
    showJump();
  }

  if (onMac) $$('[data-quick-search] kbd').forEach(function (hint) { hint.textContent = '⌘K'; });
  document.addEventListener('click', function (event) {
    if (event.target.closest('[data-quick-search]')) openJump();
  });
  document.addEventListener('keydown', function (event) {
    if (!(onMac ? event.metaKey : event.ctrlKey) || event.shiftKey || event.altKey || event.key.toLowerCase() !== 'k') return;
    event.preventDefault();
    openJump();
  });

  jumpField.addEventListener('input', function () {
    const run = ++jumpRun;
    window.clearTimeout(jumpTimer);
    jumpEnter = jumpMoved = false;
    jumpWaiting = jumpField.value.trim() !== '';
    if (jumpWaiting) jumpTimer = window.setTimeout(function () { findJump(run); }, 130);
    else jumpTickets = [];
    showJump();
  });
  jumpField.addEventListener('keydown', function (event) {
    const items = $$('.jump-item', jumpList);
    if (event.isComposing || !items.length) return;
    const at = items.findIndex(function (item) { return item.hasAttribute('aria-selected'); });
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      jumpMoved = true;
      pickJump(items[(at + (event.key === 'ArrowDown' ? 1 : items.length - 1)) % items.length]);
    } else if (event.key === 'Enter') {
      event.preventDefault();
      // Solange die Aufgaben noch kommen, könnte hier ein alter Treffer stehen
      if (jumpWaiting && items[at].hasAttribute('data-wait')) jumpEnter = true;
      else items[at].click();
    }
  });
  jumpList.addEventListener('pointermove', function (event) {
    const item = event.target.closest('.jump-item');
    if (!item || item.hasAttribute('aria-selected') || !(event.movementX || event.movementY)) return;
    jumpMoved = true;
    pickJump(item);
  });
  // Öffnen übernehmen die Verweise und die Klick-Behandlung der Seite; mit Strg bleibt die Suche offen
  jumpList.addEventListener('click', function (event) {
    if (event.target.closest('.jump-item') && !(event.ctrlKey || event.metaKey || event.shiftKey)) jumpDialog.close();
  });
  jumpDialog.addEventListener('close', function () {
    jumpRun++;
    window.clearTimeout(jumpTimer);
  });

  /* ---------------- Tastenkürzel ---------------- */
  (function initShortcuts() {
    let pendingG = 0;
    const go = {
      t: 'index.php?view=home', u: 'index.php?view=home', i: 'index.php?view=notifications',
      b: projectUrl('board'), l: projectUrl('search'), s: projectUrl('search'), k: projectUrl('calendar'), r: projectUrl('reports'), a: projectUrl('archive')
    };
    function showHelp() {
      let dlg = $('#shortcutHelp');
      if (!dlg) {
        dlg = document.createElement('dialog');
        dlg.id = 'shortcutHelp';
        dlg.className = 'dialog small';
        dlg.innerHTML = '<div class="dialog-form"><header class="dlg-head"><h2>Tastenkürzel</h2><button type="button" class="icon-btn" data-close title="Schließen">' + ICON.x + '</button></header>' +
          '<div class="dialog-body"><table class="shortcut-table"><tbody>' +
          [['Strg+K', 'Aufgabe, Projekt oder Seite suchen'], ['c', 'Neue Aufgabe'], ['/', 'Karten oder Liste filtern'], ['↑ ↓ ← →', 'Karte wechseln (Board), Feld wechseln (Liste)'], ['Enter', 'Karte öffnen, Feld ändern'], ['Leertaste', 'Checkliste der Karte aufklappen'], ['g dann t', 'Mein Tag'], ['g dann i', 'Briefkasten'], ['g dann b', 'Board'], ['g dann l', 'Liste'], ['g dann k', 'Kalender'], ['g dann r', 'Berichte'], ['g dann a', 'Archiv'], ['m', 'Kommentar schreiben (in einer Aufgabe)'], ['Strg+Enter', 'Kommentar oder Beschreibung absenden'], ['Strg+Z', 'Verschieben oder Archivieren zurücknehmen (Board)'], ['Esc', 'Aufgabe oder Fenster schließen'], ['?', 'Diese Hilfe']]
            .map(function (row) { return '<tr><td><kbd>' + row[0].split(' dann ').join('</kbd> dann <kbd>') + '</kbd></td><td>' + row[1] + '</td></tr>'; }).join('') +
          '</tbody></table></div></div>';
        document.body.appendChild(dlg);
      }
      if (!dlg.open) dlg.showModal();
    }
    document.addEventListener('click', function (event) {
      if (event.target.closest('[data-shortcut-help]')) showHelp();
    });
    document.addEventListener('keydown', function (event) {
      if (event.ctrlKey || event.metaKey || event.altKey) return;
      const el = event.target;
      if (el && (el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName))) return;
      const key = event.key;
      const ticketOpen = $('#ticketDialog') && $('#ticketDialog').open;
      if (pendingG && Date.now() - pendingG < 1200 && go[key]) {
        event.preventDefault();
        pendingG = 0;
        window.location.href = go[key];
        return;
      }
      pendingG = 0;
      if (key === 'g') { pendingG = Date.now(); return; }
      if (key === '?') { event.preventDefault(); showHelp(); return; }
      if (key === 'm' && ticketOpen) {
        event.preventDefault();
        $('#commentForm textarea').focus();
        return;
      }
      if (modalOpen()) return;
      if (key === 'c') { event.preventDefault(); openCreateTicket({}); return; }
      if (key === '/') {
        event.preventDefault();
        const box = document.querySelector('.searchbox input[type="search"], #searchQ, input[name="q"]:not([type="hidden"])');
        if (box) box.focus(); else openJump();
      }
    });
  })();

  /* ---------------- Handy: „Mehr“-Menü und Spaltenleiste ---------------- */

  const mobileMore = $('#mobileMore');
  if (mobileMore) {
    const setNavOpen = function (open) {
      document.body.classList.toggle('nav-open', open);
      mobileMore.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    mobileMore.addEventListener('click', function (event) {
      event.stopPropagation();
      setNavOpen(!document.body.classList.contains('nav-open'));
    });
    document.addEventListener('click', function (event) {
      if (!document.body.classList.contains('nav-open')) return;
      if (event.target.closest('.mobile-sheet') && !event.target.closest('.sheet-item')) return;
      setNavOpen(false);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') setNavOpen(false);
    });
  }

  /* Spaltenleiste: zeigt, wo man ist; Tippen springt hin, beim zweiten Mal kommt das Spaltenmenü */
  const columnJump = document.createElement('div');
  columnJump.className = 'column-jump';

  function columnLeft(column) {
    return column.offsetLeft - boardEl.offsetLeft - (parseFloat(getComputedStyle(boardEl).paddingLeft) || 0);
  }

  /* Die Spalte, die am Handy gerade zu sehen ist */
  function currentColumn() {
    return $$('.column', boardEl).sort(function (a, b) {
      return Math.abs(columnLeft(a) - boardEl.scrollLeft) - Math.abs(columnLeft(b) - boardEl.scrollLeft);
    })[0];
  }

  function columnPill(column) {
    return $('.column-jump-pill[data-bucket="' + column.dataset.bucket + '"]', columnJump);
  }

  function markColumnPill() {
    const pill = columnPill(currentColumn());
    if (pill.classList.contains('active')) return;
    $$('.active', columnJump).forEach(function (el) { el.classList.remove('active'); });
    pill.classList.add('active');
    columnJump.scrollTo({ left: pill.offsetLeft - columnJump.clientWidth / 2 + pill.offsetWidth / 2, behavior: 'smooth' });
  }

  function syncColumnPill(column) {
    const badge = $('.board-reset') ? null : $('.wip-badge', column); // beim Filtern zählen die Treffer, nicht das Limit
    const count = $('.column-jump-count', columnPill(column));
    count.textContent = (badge || $('.column-head .count', column)).textContent;
    count.classList.toggle('over', !!badge && badge.classList.contains('over'));
    count.classList.toggle('full', !!badge && badge.classList.contains('full'));
  }

  function buildColumnJump() {
    const columns = boardEl ? $$('.column', boardEl) : [];
    if (!columns.length) return;
    if (!columnJump.isConnected) boardEl.before(columnJump);
    columnJump.classList.toggle('can-edit', !!$('.column-menu', boardEl));
    columnJump.innerHTML = columns.map(function (column) {
      return '<button type="button" class="column-jump-pill" data-bucket="' + column.dataset.bucket + '" style="' + esc(column.getAttribute('style')) + '">' +
        '<span class="bucket-dot"></span><span>' + esc($('h2', column).textContent) + '</span><span class="column-jump-count"></span></button>';
    }).join('');
    columns.forEach(syncColumnPill);
    markColumnPill();
  }

  columnJump.addEventListener('click', function (event) {
    const pill = event.target.closest('.column-jump-pill');
    if (!pill) return;
    const column = $('.column[data-bucket="' + pill.dataset.bucket + '"]', boardEl);
    if (pill.classList.contains('active') && $('.column-menu', column)) openColumnMenu(pill, column);
    else boardEl.scrollTo({ left: columnLeft(column), behavior: 'smooth' });
  });
  if (boardEl) {
    let jumpTimer = 0;
    boardEl.addEventListener('scroll', function () {
      window.clearTimeout(jumpTimer);
      jumpTimer = window.setTimeout(markColumnPill, 60);
    }, { passive: true });
  }
  buildColumnJump();

  /* ---------------- Suchbegriffe hervorheben ---------------- */
  function highlightTerms(root) {
    const raw = (new URL(pageUrl).searchParams.get('q') || '').trim();
    if (!raw) return;
    const terms = raw.split(/[^\p{L}\p{N}]+/u).filter(function (w) { return w.length >= 2; }).map(foldText);
    if (!terms.length) return;
    $$('.card h3, .search-title, .search-excerpt', root || document).forEach(function (el) {
      const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
      const nodes = [];
      while (walker.nextNode()) nodes.push(walker.currentNode);
      nodes.forEach(function (node) {
        const text = node.nodeValue;
        const folded = foldText(text);
        const ranges = [];
        terms.forEach(function (term) {
          let from = 0;
          let at;
          while ((at = folded.indexOf(term, from)) !== -1) { ranges.push([at, at + term.length]); from = at + term.length; }
        });
        if (!ranges.length || folded.length !== text.length) return;
        ranges.sort(function (a, b) { return a[0] - b[0]; });
        const frag = document.createDocumentFragment();
        let pos = 0;
        ranges.forEach(function (r) {
          if (r[0] < pos) return;
          frag.appendChild(document.createTextNode(text.slice(pos, r[0])));
          const mark = document.createElement('mark');
          mark.textContent = text.slice(r[0], r[1]);
          frag.appendChild(mark);
          pos = r[1];
        });
        frag.appendChild(document.createTextNode(text.slice(pos)));
        node.parentNode.replaceChild(frag, node);
      });
    });
  }
  highlightTerms();

  /* ---------------- Live-Aktualisierung ---------------- */
  (function initLive() {
    if (!boot.me) return;
    const INTERVAL = 20000;
    let version = null;
    let lastNote = null;
    let timer = 0;
    let busy = false;

    async function poll() {
      if (busy || document.hidden) return;
      busy = true;
      try {
        const payload = { scope: ['home', 'notifications'].includes(document.body.dataset.view) ? 'all' : 'project' };
        if (currentTicketId) payload.ticket_id = currentTicketId;
        const res = await api('live.poll', payload);
        if (lastNote !== null && res.last_note > lastNote && res.nav.unread && document.body.dataset.view !== 'notifications') {
          toast('Neu im Briefkasten', 'ok', openLink('index.php?view=notifications'));
        }
        lastNote = res.last_note;
        setCounts(res.nav);
        const changed = version !== null && res.version !== version;
        version = res.version;
        if (boardEl) {
          if (changed) boardPending = true;
          if (boardPending && !boardBusy()) await refreshBoard();
        } else if (softPage) {
          if (changed) pagePending = true;
          if (pagePending && !pageBusy()) await refreshPage();
        }
        if (currentTicketId && res.ticket) {
          const known = Number(liveTicketEventId || 0);
          if (res.ticket.last_event_id > known) {
            showTicketChanged(res.ticket.news);
            liveTicketEventId = res.ticket.last_event_id;
          }
        }
      } catch (e) {
        // abgemeldet oder offline: still weiter versuchen
      } finally {
        busy = false;
      }
    }

    // Nie auffrischen, solange jemand in einem der getauschten Teile tippt, etwas zieht oder ein Fenster offen ist
    function pageBusy() {
      const field = (document.activeElement || document.body).closest('[data-part] :is(textarea, select, input:not([type="checkbox"]))');
      return modalOpen() || partBusy() || document.body.classList.contains('cal-dragging') || (!!field && (field.matches('select') || field.value !== ''));
    }

    function showTicketChanged(text) {
      const body = $('#ticketBody');
      if (!body || body.querySelector('.tk-live-note')) return;
      const note = document.createElement('div');
      note.className = 'tk-live-note';
      note.innerHTML = '<span></span><button type="button" class="btn small primary">Neu laden</button>';
      note.querySelector('span').textContent = text;
      note.querySelector('button').addEventListener('click', function () {
        ticketChanged();
        reloadTicket(currentTicketId).catch(function (err) { toast(err.message, 'error'); });
      });
      const head = body.querySelector('.dlg-head');
      if (head) head.insertAdjacentElement('afterend', note); else body.prepend(note);
    }

    function schedule() {
      clearTimeout(timer);
      timer = setTimeout(function () { poll().then(schedule); }, INTERVAL);
    }
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) poll().then(schedule);
    });
    const dlg = $('#ticketDialog');
    if (dlg) dlg.addEventListener('close', function () {
      if (boardPending) refreshBoardSoon();
      if (pagePending) window.setTimeout(function () { if (!pageBusy()) refreshPage(); }, 300);
    });
    poll().then(schedule);
  })();

  (function initAutomation() {
    const dataEl = $('#automationData');
    if (!dataEl) return;
    const D = JSON.parse(dataEl.textContent);
    const list = $('#autoList');
    const dialog = $('#autoDialog');
    const form = $('#autoForm');
    let editId = 0;
    const el = function (tag, cls, html) { const e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; };
    const byId = function (arr, id) { const x = arr.find(function (e) { return String(e.id) === String(id); }); return x ? x.name : '?'; };
    const opt = function (value, label, selected) { return '<option value="' + esc(String(value)) + '"' + (String(selected) === String(value) ? ' selected' : '') + '>' + esc(label) + '</option>'; };
    const opts = function (arr, selected) { return arr.map(function (e) { return opt(e.id, e.name, selected); }).join(''); };
    const prioOpts = function (sel) { return Object.keys(D.priorities).map(function (k) { return opt(k, D.priorities[k], sel); }).join(''); };
    const ICON = { trigger: '⚡', cond: '◆', action: '▶', if: '⑂', related: '⇉' };
    const RELATIONS = { children: 'jede Aufgabe im Epic', epic: 'das Epic der Aufgabe', siblings: 'die anderen Aufgaben im selben Epic', depends_on: 'jede Aufgabe, auf die sie wartet', blocks: 'jede Aufgabe, die auf sie wartet' };
    const WEEKDAYS = ['', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'];

    // ---------- Beschreibung (Liste) ----------
    function condText(c) {
      const neg = c.op === 'not' ? ' nicht' : '';
      let v = c.value;
      if (c.field === 'column') v = byId(D.buckets, c.value);
      if (c.field === 'label') v = byId(D.labels, c.value);
      if (c.field === 'assignee') v = c.value === 'none' ? 'niemand' : byId(D.users, c.value);
      if (c.field === 'actor') v = c.value === 'automation' ? 'Zeitplan' : byId(D.users, c.value);
      if (c.field === 'priority') v = D.priorities[c.value];
      if (c.field === 'due') v = { set: 'gesetzt', overdue: 'überschritten', today: 'heute' }[c.value];
      if (c.field === 'checklist') v = { none: 'leer', open: 'hat offene Punkte', complete: 'fertig' }[c.value];
      if (c.field === 'type') v = { task: 'Aufgabe', story: 'Story', epic: 'Epic' }[c.value];
      if (c.field === 'children') v = { none: 'keine', all_done: 'alle erledigt', open: 'noch offene' }[c.value];
      if (c.field === 'stale') v = c.value + ' Tage';
      return (D.fields[c.field] || c.field) + neg + ' „' + v + '“';
    }
    function condsText(conds, match) { return conds.map(condText).join(match === 'any' ? ' oder ' : ' und '); }
    function actionText(a) {
      switch (a.type) {
        case 'move': return '→ „' + byId(D.buckets, a.column) + '“';
        case 'assign': return 'Bearbeiter: ' + ({ none: 'niemand', creator: 'Ersteller', actor: 'Auslösende' }[a.who] || byId(D.users, a.who));
        case 'priority': return 'Priorität ' + D.priorities[a.value];
        case 'add_label': return '+ Label „' + byId(D.labels, a.label) + '“';
        case 'remove_label': return '− Label „' + byId(D.labels, a.label) + '“';
        case 'due': return 'Frist heute + ' + a.days;
        case 'comment': return 'Kommentar';
        case 'checklist': return 'Checkliste';
        case 'notify': return 'benachrichtigen: ' + ({ assignee: 'Bearbeiter', creator: 'Ersteller', watchers: 'Beobachter' }[a.who] || byId(D.users, a.who));
        case 'watch': return 'Beobachter ' + byId(D.users, a.user);
        case 'email': return 'E-Mail an ' + (a.who === 'address' ? a.to : ({ assignee: 'Bearbeiter', creator: 'Ersteller', watchers: 'Beobachter' }[a.who] || byId(D.users, a.who)));
        case 'archive': return 'archivieren';
        case 'condition': return 'weiter nur wenn ' + condsText(a.conditions, a.match);
        case 'create': return 'neue Aufgabe „' + a.title + '“' + (a.project ? ' in ' + byId(D.projects, a.project) : '');
        case 'webhook': return 'Webhook ' + a.url.replace(/^https:\/\//, '').slice(0, 40);
        case 'chat': return 'Teams/Slack ' + (a.url || '').replace(/^https:\/\//, '').slice(0, 40);
        case 'ai': return 'KI-Kommentar';
        case 'related': return 'für ' + RELATIONS[a.relation] + ': ' + actionsText(a.actions);
        case 'if': return a.branches.map(function (b, i) { return (i ? 'sonst wenn ' : 'wenn ') + condsText(b.conditions, b.match) + ': ' + actionsText(b.actions); }).join(' · ') +
          (a.else && a.else.length ? ' · sonst: ' + actionsText(a.else) : '');
      }
      return a.type;
    }
    function actionsText(actions) { return actions.length ? actions.map(actionText).join(', ') : 'nichts'; }
    function triggerText(t) {
      if (t.type === 'moved' && t.column) return 'nach „' + byId(D.buckets, t.column) + '“ verschoben';
      if (t.type === 'due_soon') return 'Frist in ' + t.days + ' Tag' + (t.days === 1 ? '' : 'en');
      if (t.type === 'schedule') return (t.every === 'hourly' ? 'stündlich' : t.every === 'weekly' ? 'jeden ' + WEEKDAYS[t.weekday] + ' ' + t.time : 'täglich ' + t.time) + ' für „' + t.jql + '“';
      return D.triggers[t.type] || t.type;
    }

    function renderList() {
      list.innerHTML = '';
      if (!D.rules.length) list.appendChild(el('li', 'auto-empty', 'Noch keine Regeln. Eine Regel reagiert auf ein Ereignis und erledigt dann Routinearbeit – zum Beispiel „Wenn nach Erledigt verschoben, dann Ersteller benachrichtigen“.'));
      D.rules.forEach(function (rule) {
        const li = el('li', 'auto-item' + (rule.enabled ? '' : ' off'));
        li.innerHTML = '<div class="auto-item-head"><label class="auto-switch" title="An/aus"><input type="checkbox"' + (rule.enabled ? ' checked' : '') + '><span></span></label>' +
          '<strong>' + esc(rule.name) + '</strong>' +
          '<span class="auto-item-tools"><button type="button" class="btn ghost small" data-edit>Bearbeiten</button><button type="button" class="icon-btn" data-del title="Löschen">×</button></span></div>' +
          '<div class="auto-chips">' +
          '<span class="auto-chip trigger">' + ICON.trigger + ' ' + esc(triggerText(rule.trigger)) + '</span>' +
          (rule.conditions.length ? '<span class="auto-chip cond">' + ICON.cond + ' ' + esc(condsText(rule.conditions, rule.match)) + '</span>' : '') +
          rule.actions.map(function (a) {
            const k = a.type === 'if' || a.type === 'related' ? 'if' : a.type === 'condition' ? 'cond' : 'action';
            return '<span class="auto-chip ' + k + '">' + (a.type === 'related' ? ICON.related : ICON[k === 'if' ? 'if' : k === 'cond' ? 'cond' : 'action']) + ' ' + esc(actionText(a)) + '</span>';
          }).join('') +
          (rule.trigger.type === 'incoming' && rule.trigger.token
            ? '<details class="auto-hook"><summary>Webhook-Adresse anzeigen</summary><code>POST ' + esc(D.hook_url) + '?rule=' + rule.id + '</code><code>X-Hook-Token: ' + esc(rule.trigger.token) + '</code><code>{"keys": ["' + esc(D.project_code) + '-1"]}  oder  {"jql": "…"}</code></details>'
            : '') +
          '</div>' +
          '<div class="auto-meta">' + (rule.run_count ? rule.run_count + '× ausgeführt' + (rule.last_run ? ' · zuletzt ' + esc(rule.last_run) : '') : 'noch nicht ausgeführt') +
          (rule.last_error ? ' · <span class="auto-err">Fehler: ' + esc(rule.last_error) + '</span>' : '') + '</div>';
        li.querySelector('input').addEventListener('change', async function (e) {
          try { await api('automation.toggle', { id: rule.id, enabled: e.target.checked }); rule.enabled = e.target.checked; li.classList.toggle('off', !rule.enabled); }
          catch (err) { toast(err.message, 'error'); e.target.checked = !e.target.checked; }
        });
        li.querySelector('[data-edit]').addEventListener('click', function () { openEditor(rule); });
        li.querySelector('[data-del]').addEventListener('click', async function () {
          if (!(await askConfirm('Regel löschen', '„' + rule.name + '“ endgültig löschen?', 'Löschen'))) return;
          try { await api('automation.delete', { id: rule.id }); D.rules = D.rules.filter(function (r) { return r !== rule; }); renderList(); }
          catch (err) { toast(err.message, 'error'); }
        });
        list.appendChild(li);
      });
      const log = $('#autoLog');
      log.innerHTML = D.log.length ? D.log.map(function (l) {
        return '<li class="' + (l.ok ? '' : 'auto-err') + '"><span class="auto-log-at">' + esc(l.at) + '</span> <b>' + esc(l.rule) + '</b>' + (l.key ? ' · ' + esc(l.key) : '') + ' – ' + esc(l.message) + '</li>';
      }).join('') : '<li class="muted">Noch nichts.</li>';
    }

    // ---------- Editor-Bausteine ----------
    function condEditor(conds, match, required) {
      const box = el('div', 'auto-conds');
      const head = el('div', 'auto-match', '<span>trifft zu, wenn</span><select data-match>' + opt('all', 'alle', match) + opt('any', 'irgendeine', match) + '</select><span>der Bedingungen passen</span>');
      const rows = el('div', 'auto-rows');
      const add = el('button', 'btn ghost small auto-add', '+ Bedingung');
      add.type = 'button';
      box.append(head, rows, add);
      const sync = function () { head.hidden = rows.children.length < 2; };
      const addRow = function (c) { rows.appendChild(condRow(c, sync)); sync(); };
      add.addEventListener('click', function () { addRow(); });
      (conds || []).forEach(addRow);
      if (required && !rows.children.length) addRow();
      sync();
      box.getValue = function () {
        return { match: head.querySelector('[data-match]').value, conditions: Array.prototype.map.call(rows.children, function (r) { return r.getValue(); }) };
      };
      return box;
    }

    function condRow(c, onRemove) {
      c = c || { field: 'column', op: 'is', value: '' };
      const row = el('div', 'auto-row');
      row.innerHTML = '<select data-f>' + Object.keys(D.fields).map(function (k) { return opt(k, D.fields[k], c.field); }).join('') + '</select>' +
        '<select data-op>' + opt('is', 'ist', c.op) + opt('not', 'ist nicht', c.op) + '</select><span class="auto-val"></span>' +
        '<button type="button" class="icon-btn auto-x" title="Entfernen">×</button>';
      const fill = function (value) {
        const f = row.querySelector('[data-f]').value;
        const box = row.querySelector('.auto-val');
        row.querySelector('[data-op]').hidden = f === 'title' || f === 'jql';
        if (f === 'title') { box.innerHTML = '<input data-val maxlength="80" placeholder="Text" value="' + esc(value || '') + '">'; return; }
        if (f === 'jql') { box.innerHTML = '<input data-val maxlength="500" placeholder="z. B. priority = high AND labels = Kunde" value="' + esc(value || '') + '">'; return; }
        row.querySelector('[data-op]').hidden = f === 'title' || f === 'jql' || f === 'stale';
        if (f === 'stale') { box.innerHTML = '<label class="auto-inline">mehr als <input type="number" data-val min="1" max="365" value="' + esc(value || '7') + '"> Tage</label>'; return; }
        let o = '';
        if (f === 'column') o = opts(D.buckets, value);
        if (f === 'label') o = opts(D.labels, value);
        if (f === 'assignee') o = opt('none', 'niemand', value) + opts(D.users, value);
        if (f === 'actor') o = opt('automation', 'Zeitplan (keine Person)', value) + opts(D.users, value);
        if (f === 'priority') o = prioOpts(value);
        if (f === 'type') o = opt('task', 'Aufgabe', value) + opt('story', 'Story', value) + opt('epic', 'Epic', value);
        if (f === 'due') o = opt('set', 'gesetzt', value) + opt('overdue', 'überschritten', value) + opt('today', 'heute', value);
        if (f === 'checklist') o = opt('open', 'hat offene Punkte', value) + opt('complete', 'fertig', value) + opt('none', 'leer', value);
        if (f === 'children') o = opt('all_done', 'alle erledigt', value) + opt('open', 'noch offene', value) + opt('none', 'keine', value);
        box.innerHTML = '<select data-val>' + o + '</select>';
      };
      fill(c.value);
      row.querySelector('[data-f]').addEventListener('change', function () { fill(''); });
      row.querySelector('.auto-x').addEventListener('click', function () { row.remove(); if (onRemove) onRemove(); });
      row.getValue = function () {
        const f = row.querySelector('[data-f]').value;
        return { field: f, op: (f === 'title' || f === 'jql' || f === 'stale') ? 'is' : row.querySelector('[data-op]').value, value: row.querySelector('[data-val]').value };
      };
      return row;
    }

    function stepCard(kind, title, body) {
      const card = el('div', 'auto-step ' + kind);
      card.innerHTML = '<div class="auto-step-head"><span class="auto-ico">' + ICON[kind] + '</span><span class="auto-step-title"></span>' +
        '<span class="auto-step-tools"><button type="button" class="icon-btn" data-up title="Nach oben">↑</button><button type="button" class="icon-btn" data-down title="Nach unten">↓</button>' +
        '<button type="button" class="icon-btn" data-rm title="Entfernen">×</button></span></div>';
      card.querySelector('.auto-step-title').append(title);
      card.appendChild(body);
      const head = card.firstElementChild;
      head.querySelector('[data-rm]').addEventListener('click', function () { card.remove(); });
      head.querySelector('[data-up]').addEventListener('click', function () { if (card.previousElementSibling) card.parentNode.insertBefore(card, card.previousElementSibling); });
      head.querySelector('[data-down]').addEventListener('click', function () { if (card.nextElementSibling) card.parentNode.insertBefore(card.nextElementSibling, card); });
      return card;
    }

    function actionCard(a) {
      a = a || { type: 'move' };
      const sel = el('select', 'auto-type');
      sel.innerHTML = Object.keys(D.actions).filter(function (k) { return k !== 'if' && k !== 'condition' && k !== 'related'; }).map(function (k) { return opt(k, D.actions[k], a.type); }).join('');
      const body = el('div', 'auto-step-body');
      const card = stepCard('action', sel, body);
      const fill = function (a) {
        const t = sel.value;
        const people = function (selv, extra) { return '<select data-who>' + extra + opts(D.users, selv) + '</select>'; };
        let h = '';
        if (t === 'move') h = '<select data-col>' + opts(D.buckets, a.column) + '</select>';
        if (t === 'assign') h = people(a.who, opt('creator', 'Ersteller', a.who) + opt('actor', 'wer es ausgelöst hat', a.who) + opt('none', 'niemand', a.who));
        if (t === 'priority') h = '<select data-prio>' + prioOpts(a.value) + '</select>';
        if (t === 'add_label' || t === 'remove_label') h = '<select data-label>' + opts(D.labels, a.label) + '</select>';
        if (t === 'due') h = '<label class="auto-inline">heute + <input type="number" data-days min="0" max="365" value="' + esc(String(a.days == null ? 3 : a.days)) + '"> Tage</label>';
        if (t === 'comment') h = '<textarea data-text rows="2" maxlength="2000" placeholder="Text (Markdown)">' + esc(a.text || '') + '</textarea>';
        if (t === 'checklist') h = '<textarea data-items rows="3" maxlength="3000" placeholder="Ein Punkt pro Zeile">' + esc(a.items || '') + '</textarea>';
        if (t === 'notify') h = people(a.who, opt('assignee', 'Bearbeiter', a.who) + opt('creator', 'Ersteller', a.who) + opt('watchers', 'Beobachter', a.who)) +
          '<input data-text maxlength="400" placeholder="Text (optional)" value="' + esc(a.text || '') + '">';
        if (t === 'watch') h = '<select data-user>' + opts(D.users, a.user) + '</select>';
        if (t === 'email') h = '<select data-who>' + opt('assignee', 'an Bearbeiter', a.who) + opt('creator', 'an Ersteller', a.who) + opt('watchers', 'an Beobachter', a.who) +
          opts(D.users.map(function (u) { return { id: u.id, name: 'an ' + u.name }; }), a.who) + opt('address', 'an andere Adresse …', a.who) + '</select>' +
          '<input data-to type="text" maxlength="400" placeholder="name@beispiel.de, …" value="' + esc(a.to || '') + '"' + (a.who === 'address' ? '' : ' hidden') + '>' +
          '<input data-subject maxlength="200" placeholder="Betreff (leer: [{key}] {title})" value="' + esc(a.subject || '') + '">' +
          '<textarea data-text rows="3" maxlength="5000" placeholder="Text (leer: Kurzinfo zur Aufgabe). Link zur Aufgabe wird angehängt.">' + esc(a.text || '') + '</textarea>';
        if (t === 'create') h = '<input data-title maxlength="200" placeholder="Titel, z. B. Rechnung für {key} schreiben" value="' + esc(a.title || '') + '">' +
          '<select data-project>' + opt(0, 'in diesem Projekt', a.project || 0) + opts(D.projects, a.project) + '</select>' +
          '<select data-col>' + opt(0, 'erste Spalte', a.column || 0) + opts(D.buckets, a.column) + '</select>' +
          '<select data-who>' + opt('none', 'ohne Bearbeiter', a.who) + opt('actor', 'Bearbeiter: Auslösende', a.who) + opt('assignee', 'Bearbeiter: wie diese Aufgabe', a.who) +
            opt('creator', 'Bearbeiter: Ersteller', a.who) + opts(D.users.map(function (u) { return { id: u.id, name: 'Bearbeiter: ' + u.name }; }), a.who) + '</select>' +
          '<select data-link>' + opt('none', 'nicht verknüpfen', a.link) + opt('depends_on', 'diese Aufgabe wartet auf die neue', a.link) +
            opt('blocks', 'die neue wartet auf diese', a.link) + opt('child', 'als Aufgabe ins Epic (wenn Epic)', a.link) + '</select>' +
          '<textarea data-text rows="2" maxlength="5000" placeholder="Beschreibung (optional, Platzhalter möglich)">' + esc(a.text || '') + '</textarea>';
        if (t === 'webhook') h = '<input data-url type="url" maxlength="500" placeholder="https://…" value="' + esc(a.url || '') + '">' +
          '<span class="hint">POST mit JSON: Regel, Ereignis, Auslösende und die Aufgabe (Schlüssel, Titel, Spalte, Priorität, Bearbeiter, Frist, Link). Nur https, keine internen Adressen.</span>';
        if (t === 'chat') h = '<input data-url type="url" maxlength="1000" placeholder="https://… (Teams-Workflow oder Slack-Webhook)" value="' + esc(a.url || '') + '">' +
          '<textarea data-text rows="2" maxlength="2000" placeholder="Nachricht (Platzhalter möglich)">' + esc(a.text || '') + '</textarea>' +
          '<span class="hint">Teams: in „Workflows“ einen Webhook anlegen und dessen Adresse eintragen. Slack: Incoming Webhook. Der Link zur Aufgabe kommt automatisch dazu. Nur https, keine internen Adressen.</span>';
        if (t === 'ai') h = '<textarea data-prompt rows="2" maxlength="4000" placeholder="Anweisung an die KI, z. B. Fasse die Aufgabe in 3 Stichpunkten zusammen: {title} – {description}">' + esc(a.prompt || '') + '</textarea>' +
          '<span class="hint">Die Antwort wird als Kommentar von „Automatik“ gespeichert, höchstens 50 je Regel und Tag. Endpunkt in inc/local.php: ai_url, ai_model, ai_key (OpenAI-kompatibel). Platzhalter: {key} {title} {description} {column} {assignee} {due} {requester}.</span>';
        body.innerHTML = h;
        body.hidden = h === '';
        if (t === 'create') {
          const projSel = body.querySelector('[data-project]');
          const syncCol = function () { body.querySelector('[data-col]').hidden = projSel.value !== '0'; };
          projSel.addEventListener('change', syncCol);
          syncCol();
        }
        if (t === 'email') {
          const whoSel = body.querySelector('[data-who]');
          whoSel.addEventListener('change', function () { body.querySelector('[data-to]').hidden = whoSel.value !== 'address'; });
        }
      };
      fill(a);
      sel.addEventListener('change', function () { fill({}); });
      const v = function (s) { const e = body.querySelector(s); return e ? e.value : ''; };
      card.getValue = function () {
        return { type: sel.value, column: Number(v('[data-col]') || 0), who: v('[data-who]'), value: v('[data-prio]'), label: Number(v('[data-label]') || 0),
          days: v('[data-days]'), text: v('[data-text]'), items: v('[data-items]'), user: Number(v('[data-user]') || 0),
          to: v('[data-to]'), subject: v('[data-subject]'), title: v('[data-title]'), project: Number(v('[data-project]') || 0),
          link: v('[data-link]'), url: v('[data-url]'), prompt: v('[data-prompt]') };
      };
      return card;
    }

    function conditionCard(a) {
      a = a || { match: 'all', conditions: [] };
      const conds = condEditor(a.conditions, a.match, true);
      const card = stepCard('cond', document.createTextNode('Weiter nur wenn …'), conds);
      card.getValue = function () { const c = conds.getValue(); return { type: 'condition', match: c.match, conditions: c.conditions }; };
      return card;
    }

    function ifCard(a, depth) {
      a = a || { branches: [{ match: 'all', conditions: [], actions: [] }], else: [] };
      const body = el('div', 'auto-if');
      const card = stepCard('if', document.createTextNode('Wenn / Sonst'), body);
      const branchesBox = el('div', 'auto-branches');
      const tools = el('div', 'auto-if-tools');
      const addElseIf = el('button', 'btn ghost small', '+ Sonst wenn'); addElseIf.type = 'button';
      const addElse = el('button', 'btn ghost small', '+ Sonst'); addElse.type = 'button';
      tools.append(addElseIf, addElse);
      let elseBox = null;
      body.append(branchesBox, tools);
      const relabel = function () {
        Array.prototype.forEach.call(branchesBox.children, function (b, i) { b.querySelector('.auto-branch-label').textContent = i ? 'Sonst wenn' : 'Wenn'; });
      };
      const addBranch = function (b) {
        b = b || { match: 'all', conditions: [], actions: [] };
        const br = el('div', 'auto-branch');
        const head = el('div', 'auto-branch-head', '<span class="auto-branch-label"></span><button type="button" class="icon-btn" title="Zweig entfernen">×</button>');
        const conds = condEditor(b.conditions, b.match, true);
        const flow = flowEditor(b.actions, depth + 1, 'dann');
        br.append(head, conds, flow);
        head.querySelector('button').addEventListener('click', function () { if (branchesBox.children.length > 1) { br.remove(); relabel(); } });
        br.getValue = function () { const c = conds.getValue(); return { match: c.match, conditions: c.conditions, actions: flow.getValue() }; };
        branchesBox.appendChild(br);
        relabel();
      };
      const setElse = function (actions) {
        if (elseBox) return;
        elseBox = el('div', 'auto-branch else');
        const head = el('div', 'auto-branch-head', '<span class="auto-branch-label">Sonst</span><button type="button" class="icon-btn" title="Sonst entfernen">×</button>');
        const flow = flowEditor(actions || [], depth + 1, 'dann');
        elseBox.append(head, flow);
        elseBox.getValue = flow.getValue;
        head.querySelector('button').addEventListener('click', function () { elseBox.remove(); elseBox = null; addElse.hidden = false; });
        body.insertBefore(elseBox, tools);
        addElse.hidden = true;
      };
      (a.branches || []).forEach(addBranch);
      if (!branchesBox.children.length) addBranch();
      if (a.else && a.else.length) setElse(a.else);
      addElseIf.addEventListener('click', function () { addBranch(); });
      addElse.addEventListener('click', function () { setElse([]); });
      card.getValue = function () {
        return { type: 'if', branches: Array.prototype.map.call(branchesBox.children, function (b) { return b.getValue(); }), else: elseBox ? elseBox.getValue() : [] };
      };
      return card;
    }

    function relatedCard(a, depth) {
      a = a || { relation: 'children', actions: [] };
      const sel = el('select', 'auto-type');
      sel.innerHTML = Object.keys(RELATIONS).map(function (k) { return opt(k, 'Für ' + RELATIONS[k], a.relation); }).join('');
      const flow = flowEditor(a.actions && a.actions.length ? a.actions : [{ type: 'move' }], depth + 1, 'dann jeweils');
      const card = stepCard('related', sel, flow);
      card.classList.add('if');
      card.getValue = function () { return { type: 'related', relation: sel.value, actions: flow.getValue() }; };
      return card;
    }

    function flowEditor(actions, depth, label) {
      const box = el('div', 'auto-flow' + (depth ? ' nested' : ''));
      const steps = el('div', 'auto-steps');
      const add = el('div', 'auto-add-row');
      const mk = function (text, fn) { const b = el('button', 'btn ghost small', text); b.type = 'button'; b.addEventListener('click', fn); add.appendChild(b); };
      mk('+ Aktion', function () { steps.appendChild(actionCard()); });
      if (depth < 2) mk('+ Wenn / Sonst', function () { steps.appendChild(ifCard(null, depth)); });
      if (depth < 2) mk('+ Verbundene Aufgaben', function () { steps.appendChild(relatedCard(null, depth)); });
      mk('+ Weiter nur wenn', function () { steps.appendChild(conditionCard()); });
      if (label) box.appendChild(el('div', 'auto-flow-label', label));
      box.append(steps, add);
      (actions || []).forEach(function (a) {
        steps.appendChild(a.type === 'if' ? ifCard(a, depth) : a.type === 'related' ? relatedCard(a, depth) : a.type === 'condition' ? conditionCard(a) : actionCard(a));
      });
      box.getValue = function () { return Array.prototype.map.call(steps.children, function (s) { return s.getValue(); }); };
      return box;
    }

    // ---------- Dialog ----------
    const trig = form.elements.trigger;
    const trigCol = form.elements.trigger_column;
    trig.innerHTML = Object.keys(D.triggers).map(function (k) { return opt(k, D.triggers[k], ''); }).join('');
    const sched = $('#autoSchedule');
    function syncTrigger() {
      trigCol.hidden = trig.value !== 'moved';
      form.querySelector('[data-days]').hidden = trig.value !== 'due_soon';
      sched.hidden = trig.value !== 'schedule';
      form.elements.sched_weekday.hidden = form.elements.sched_every.value !== 'weekly';
      form.elements.sched_time.hidden = form.elements.sched_every.value === 'hourly';
      $('#autoTriggerHint').textContent = {
        manual: 'Die Regel erscheint im ⋯-Menü jeder Aufgabe unter „Automatik ausführen“. Jedes Projektmitglied kann sie starten.',
        incoming: 'Nach dem Speichern steht hier in der Liste die Adresse mit Schlüssel. Ein anderes System ruft sie mit Aufgaben-Schlüsseln oder JQL auf.',
        schedule: 'Läuft zur eingestellten Zeit für alle Aufgaben, die zur JQL passen (höchstens 200). Zuverlässig auch nachts nur mit Cronjob (cron.php).',
        due_soon: 'Prüft täglich; je Aufgabe einmal am Tag.', overdue: 'Prüft täglich; je Aufgabe einmal am Tag.'
      }[trig.value] || '';
    }
    form.elements.sched_every.addEventListener('change', syncTrigger);
    trig.addEventListener('change', syncTrigger);
    let topConds = null;
    let topFlow = null;

    function openEditor(rule) {
      editId = rule ? rule.id : 0;
      $('#autoDialogTitle').textContent = rule ? 'Regel bearbeiten' : 'Neue Regel';
      form.elements.name.value = rule ? rule.name : '';
      trig.value = rule ? rule.trigger.type : 'moved';
      trigCol.innerHTML = opt('', 'in irgendeine Spalte', '') + opts(D.buckets, rule && rule.trigger.column ? rule.trigger.column : '');
      form.elements.trigger_days.value = rule && rule.trigger.days != null ? rule.trigger.days : 1;
      const tr = rule ? rule.trigger : {};
      form.elements.sched_every.value = tr.every || 'daily';
      form.elements.sched_time.value = tr.time || '08:00';
      form.elements.sched_weekday.value = String(tr.weekday || 1);
      form.elements.sched_jql.value = tr.jql || '';
      $('#autoTestOut').innerHTML = '';
      syncTrigger();
      const condSlot = $('#autoCondSlot');
      condSlot.innerHTML = '';
      topConds = condEditor(rule ? rule.conditions : [], rule ? rule.match : 'all', false);
      condSlot.appendChild(topConds);
      const flowSlot = $('#autoFlowSlot');
      flowSlot.innerHTML = '';
      topFlow = flowEditor(rule ? rule.actions : [{ type: 'move' }], 0, '');
      flowSlot.appendChild(topFlow);
      dialog.showModal();
    }
    $('#autoNew').addEventListener('click', function () { openEditor(null); });

    function collect() {
      const c = topConds.getValue();
      return {
        id: editId, name: form.elements.name.value || 'Test', match: c.match, conditions: c.conditions,
        trigger: { type: trig.value, column: trig.value === 'moved' ? Number(trigCol.value || 0) : 0, days: Number(form.elements.trigger_days.value || 0),
          every: form.elements.sched_every.value, time: form.elements.sched_time.value, weekday: Number(form.elements.sched_weekday.value), jql: form.elements.sched_jql.value },
        actions: topFlow.getValue()
      };
    }
    $('#autoTestBtn').addEventListener('click', async function () {
      const out = $('#autoTestOut');
      const payload = collect();
      payload.key = $('#autoTestKey').value.trim();
      out.innerHTML = '<span class="muted">Teste …</span>';
      try {
        const res = await api('automation.test', payload);
        out.innerHTML = '<ul>' + res.steps.map(function (s) { return '<li>' + esc(s) + '</li>'; }).join('') + '</ul>' +
          '<p class="hint">Nur eine Vorschau – nichts wurde geändert oder verschickt.</p>';
      } catch (err) {
        out.innerHTML = '<p class="auto-err">' + esc(err.message) + '</p>';
      }
    });

    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      const payload = collect();
      payload.name = form.elements.name.value;
      const submit = form.querySelector('button[type=submit]');
      submit.disabled = true;
      try {
        await api('automation.save', payload);
        toast('Regel gespeichert');
        window.location.reload();
      } catch (err) {
        toast(err.message, 'error');
        submit.disabled = false;
      }
    });
    renderList();
  })();

  (function initApiTokens() {
    const form = $('#tokenForm');
    if (!form) return;
    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      const submit = form.querySelector('button[type=submit]');
      submit.disabled = true;
      try {
        const res = await api('token.create', {
          name: form.elements.name.value, scope: form.elements.scope.value,
          days: Number(form.elements.days.value), password: form.elements.password.value
        });
        form.reset();
        $('#tokenValue').textContent = res.token;
        $('#tokenNew').hidden = false;
        toast('Schlüssel erstellt');
      } catch (err) {
        toast(err.message, 'error');
      } finally {
        submit.disabled = false;
      }
    });
    const copy = $('#tokenCopy');
    if (copy) copy.addEventListener('click', async function () {
      const el = $('#tokenValue');
      const text = el.textContent;
      // Text markieren: dann klappt notfalls Strg+C, auch wenn der Browser die Zwischenablage sperrt
      const range = document.createRange();
      range.selectNodeContents(el);
      const sel = window.getSelection();
      sel.removeAllRanges();
      sel.addRange(range);
      let ok = false;
      try { await navigator.clipboard.writeText(text); ok = true; } catch (e) { ok = false; }
      if (!ok) {
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
      }
      toast(ok ? 'Kopiert' : 'Kopieren ist hier gesperrt – der Schlüssel ist markiert, drück Strg+C.', ok ? 'ok' : 'error');
    });
    document.querySelectorAll('[data-token-revoke]').forEach(function (btn) {
      btn.addEventListener('click', async function () {
        if (!(await askConfirm('Schlüssel widerrufen', 'Programme mit diesem Schlüssel verlieren sofort den Zugriff.', 'Widerrufen'))) return;
        try {
          await api('token.revoke', { id: Number(btn.dataset.tokenRevoke) });
          btn.closest('li').remove();
          toast('Widerrufen');
        } catch (err) { toast(err.message, 'error'); }
      });
    });
  })();

  window.addEventListener('message', function (event) {
    if (event.origin !== window.location.origin || !event.data) return;
    if (event.data.type === 'kanban-sketch-saved' && currentTicketId) {
      loadSketches(currentTicketId);
    }
    if (event.data.type === 'kanban-sketch-close') {
      const dialog = $('#sketchDialog');
      if (dialog && dialog.open) {
        sketchAllowClose = true;
        dialog.close();
      }
      if (sketchFromCard) {
        sketchFromCard = false;
        window.setTimeout(function () { window.location.reload(); }, 150);
      }
    }
  });

  const sketchDialog = $('#sketchDialog');

  if (sketchDialog) {
    let sketchCloseCount = 0;
    let sketchCloseTimer = null;
    sketchDialog.addEventListener('cancel', function (event) {
      event.preventDefault();
    });
    sketchDialog.addEventListener('close', function () {
      if (!sketchAllowClose) {
        // Nur "Fertig" darf schließen: alles andere sofort rückgängig machen.
        sketchCloseCount++;
        if (sketchCloseTimer) window.clearTimeout(sketchCloseTimer);
        sketchCloseTimer = window.setTimeout(function () { sketchCloseCount = 0; }, 8000);
        try {
          fetch('api.php?action=diag.log', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': boot.csrf },
            body: JSON.stringify({
              event: 'sketch-closed-unexpected',
              detail: JSON.stringify({
                count: sketchCloseCount,
                ticket: currentTicketId,
                focus: document.hasFocus(),
                userAgent: navigator.userAgent
              })
            })
          });
        } catch (e) { /* ignore */ }
        window.setTimeout(function () {
          try {
            if (!sketchDialog.open && sketchCloseCount <= 2) {
              sketchDialog.showModal();
            } else if (!sketchDialog.open) {
              toast('Das Zeichenfenster schließt sich unerwartet. Bitte die Seite neu laden.', 'error');
            }
          } catch (e) { /* ignore */ }
        }, 60);
        return;
      }
      sketchAllowClose = false;
      const frame = $('#sketchFrame');
      if (frame) frame.src = 'about:blank';
    });
  }

  const testMailBtn = $('#sendTestMail');
  if (testMailBtn) {
    testMailBtn.addEventListener('click', async function () {
      testMailBtn.disabled = true;
      try {
        const result = await api('notify.test', {});
        toast('Testmail an ' + result.email + ' gesendet');
      } catch (err) {
        toast(err.message, 'error');
      } finally {
        testMailBtn.disabled = false;
      }
    });
  }

  const newCalendar = $('#newCalendar');
  if (newCalendar) {
    newCalendar.addEventListener('click', async function () {
      newCalendar.disabled = true;
      try {
        const result = await api('calendar.token', { regenerate: true });
        const input = $('#calendarUrl');
        if (input) input.value = result.url;
        const mineInput = $('#calendarMineUrl');
        if (mineInput) mineInput.value = result.url_mine || (result.url + '&assignee=me');
        const copy = $('#copyCalendar');
        if (copy) copy.disabled = false;
        const copyMine = $('#copyCalendarMine');
        if (copyMine) copyMine.disabled = false;
        newCalendar.textContent = 'Neu erzeugen';
        toast('Kalender-Links erzeugt');
      } catch (err) {
        toast(err.message, 'error');
      } finally {
        newCalendar.disabled = false;
      }
    });
  }

  document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-copy]');
    if (button) copyText($(button.dataset.copy).value, 'Link kopiert');
  });

  /* ---------------- Liste ----------------
     Ein Klick auf Status, Person, Priorität, Datum, Labels oder Epic öffnet die Auswahl, der Stift am Titel ein Textfeld.
     Mit den Pfeiltasten geht es von Feld zu Feld. Angehakte Aufgaben lassen sich zusammen ändern. */

  (function initList() {
    const bulkForm = $('#bulkEditForm');
    if (!bulkForm) return;

    const cells = {
      title: editTitle,
      status: function (cell, row) {
        openPop(cell, bucketMenuHTML(row.dataset.bucket), async function (value) {
          const bucket = bucketById(value);
          if (row.dataset.type !== 'epic' && !(await wipAllows(bucket.name, bucket.task_count + 1, bucket.wip_limit))) return;
          try {
            await moveTask(Number(row.dataset.id), bucket.id, row.dataset.key + ': jetzt in „' + bucket.name + '“');
          } catch (err) {
            toast(err.message, 'error');
          }
          refreshPage();
        });
      },
      assignee: pickPerson,
      priority: function (cell, row) {
        openPop(cell, PRIORITIES.map(function (prio) {
          return '<button type="button" data-pick="' + prio[0] + '"' + (prio[0] === row.dataset.prio ? ' aria-current="true"' : '') + '>' +
            '<b class="pop-sign" style="--c:' + prio[3] + '">' + prio[2] + '</b><span>' + prio[1] + '</span></button>';
        }).join(''), function (value) { setPriority(row, value); });
      },
      due: function (cell, row) { pickDay(cell, row, 'due_date'); },
      start_date: function (cell, row) { pickDay(cell, row, 'start_date'); },
      repeat: function (cell, row) {
        const save = function (rule) {
          updateCard(row, 'repeat', rule, rule ? 'Wiederholung „' + repeatLabel(rule) + '“' : 'wiederholt sich nicht mehr');
        };
        openPop(cell, repeatChoices(row.dataset.repeat).map(function (choice) {
          return '<button type="button" data-pick="' + choice[0] + '"' + (choice[0] === row.dataset.repeat ? ' aria-current="true"' : '') + '><span>' + esc(choice[1]) + '</span></button>';
        }).join(''), function (value) {
          if (value === 'own') askInterval(cell, save); else save(value);
        });
      },
      epic: function (cell, row) {
        const epics = boot.epics || [];
        const current = Number(row.dataset.epic);
        openPop(cell, popFilterHTML(epics, 'Epic suchen …') + epics.map(function (epic) {
          return '<button type="button" data-pick="' + epic.id + '"' + (epic.id === current ? ' aria-current="true"' : '') + '>' + ICON.crown + '<span>' + esc(epic.title) + '</span></button>';
        }).join('') + '<button type="button" data-pick="0"' + (current ? '' : ' aria-current="true"') + '><span>Kein Epic</span></button>', function (value) {
          const epic = epics.find(function (item) { return item.id === Number(value); });
          updateCard(row, 'epic_id', Number(value) || null, epic ? 'gehört jetzt zu „' + epic.title + '“' : 'gehört zu keinem Epic mehr');
        });
      },
      labels: function (cell, row) {
        const labels = boot.labels || [];
        const id = Number(row.dataset.id);
        const old = row.dataset.labels.split(',').map(Number).filter(Boolean);
        const send = async function (ids) {
          await api('ticket.labels.set', { ticket_id: id, label_ids: ids });
          syncTicket(id);
        };
        openPop(cell, popFilterHTML(labels, 'Label suchen …') + labels.map(function (label) {
          return '<button type="button" role="menuitemcheckbox" data-pick="' + label.id + '" aria-checked="' + (old.indexOf(label.id) !== -1) + '">' +
            '<i class="pop-dot" style="--c:' + esc(label.color) + '"></i><span>' + esc(label.name) + '</span></button>';
        }).join('') || '<p class="hint">Dieses Projekt hat noch keine Labels.</p>', async function (ids) {
          if (ids.length === old.length && ids.every(function (labelId) { return old.indexOf(labelId) !== -1; })) return;
          try {
            await send(ids);
            offerUndo(row.dataset.key + ': Labels geändert', function () { return send(old); });
          } catch (err) {
            toast(err.message, 'error');
          }
          refreshPage();
        });
      }
    };

    function editTitle(pen, row) {
      const link = $('.search-title', row);
      const field = document.createElement('input');
      let open = true;
      field.className = 'list-title';
      field.maxLength = 200;
      field.value = row.dataset.title;
      field.setAttribute('aria-label', 'Titel');
      const close = function (save) {
        if (!open) return; // Entfernen nimmt dem Feld den Fokus und käme hier noch einmal an
        open = false;
        const title = field.value.trim();
        const focused = document.activeElement === field;
        field.parentNode.classList.remove('is-editing');
        field.remove();
        if (focused) link.focus({ preventScroll: true });
        if (save && title && title !== row.dataset.title) {
          link.textContent = title; // gleich zeigen, der Server folgt
          updateCard(row, 'title', title, 'neuer Titel');
        } else if (pagePending) {
          refreshPage();
        }
      };
      field.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' && event.key !== 'Escape') return;
        event.preventDefault();
        close(event.key === 'Enter');
      });
      field.addEventListener('blur', function () { close(true); });
      link.parentNode.classList.add('is-editing');
      link.before(field);
      field.select();
    }

    document.addEventListener('click', function (event) {
      const cell = event.target.closest('[data-cell]');
      if (cell) cells[cell.dataset.cell](cell, cell.closest('tr'));
    });

    document.addEventListener('keydown', function (event) {
      const cell = event.target.closest('.search-table tbody td');
      if (!cell || event.target.matches('.list-title') || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
      const row = cell.parentNode;
      const usable = function (root) { return $$('a, button, input', root).filter(function (el) { return el.offsetParent; }); };
      let next = null;
      if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        const all = usable(row);
        next = all[all.indexOf(event.target) + (event.key === 'ArrowLeft' ? -1 : 1)];
      } else if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
        const other = event.key === 'ArrowUp' ? row.previousElementSibling : row.nextElementSibling;
        next = other && (usable(other.cells[cell.cellIndex])[0] || $('.search-title', other));
      } else {
        return;
      }
      event.preventDefault();
      if (next) next.focus();
    });

    /* Mehrere zusammen */
    let checked = [];

    function checkedRows() {
      return $$('.search-check:checked').map(function (check) { return check.closest('tr'); });
    }

    function showChecked() {
      const all = $('#searchSelectAll');
      checked = checkedRows().map(function (row) { return Number(row.dataset.id); });
      $('#bulkBar').hidden = !checked.length;
      $$('[data-bulk-count]').forEach(function (el) { el.textContent = String(checked.length); });
      if (!all) return;
      all.checked = checked.length > 0 && checked.length === $$('.search-check').length;
      all.indeterminate = checked.length > 0 && !all.checked;
    }

    function checkRows(ids) {
      $$('.search-check').forEach(function (check) { check.checked = ids.indexOf(Number(check.value)) !== -1; });
      showChecked();
    }

    document.addEventListener('change', function (event) {
      if (!event.target.matches('#searchSelectAll, .search-check')) return;
      if (event.target.id) $$('.search-check').forEach(function (check) { check.checked = event.target.checked; });
      showChecked();
    });
    afterSwap.push(function () {
      checkRows(checked);
      highlightTerms();
    });

    /* Knopf sperren, ausführen, dann ist die Auswahl weg und die Liste frisch */
    async function runBulk(button, run) {
      button.disabled = true;
      try {
        const text = await run();
        if (text) toast(text);
        checkRows([]);
        refreshPage();
        return true;
      } catch (err) {
        toast(err.message, 'error');
        return false;
      } finally {
        button.disabled = false;
      }
    }

    enhanceUserSelect(bulkForm.elements.assignee_id);
    bulkForm.elements.due_mode.addEventListener('change', function (event) { $('#bulkDueWrap').hidden = event.target.value !== 'set'; });
    $('#bulkClear').addEventListener('click', function () { checkRows([]); });
    $('#bulkEditOpen').addEventListener('click', function () {
      bulkForm.reset();
      bulkForm.elements.assignee_id.dispatchEvent(new Event('kanban:refresh'));
      $('#bulkDueWrap').hidden = true;
      $('#bulkDialog').showModal();
    });

    bulkForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const rows = checkedRows();
      if (!rows.length) return;
      const fields = bulkForm.elements;
      const payload = { ids: checked, fields: {}, add_label_ids: [], remove_label_ids: [] };

      const bucket = bucketById(fields.bucket_id.value);
      if (bucket) {
        const moving = rows.filter(function (row) { return row.dataset.type !== 'epic' && Number(row.dataset.bucket) !== bucket.id; }).length;
        if (moving && !(await wipAllows(bucket.name, bucket.task_count + moving, bucket.wip_limit))) return;
        payload.fields.bucket_id = bucket.id;
      }
      if (fields.assignee_id.value !== '') payload.fields.assignee_id = Number(fields.assignee_id.value) || null;
      if (fields.priority.value !== '') payload.fields.priority = fields.priority.value;
      if (fields.due_mode.value === 'set' && !fields.due_date.value) {
        toast('Bitte ein Frist-Datum wählen.', 'error');
        return;
      }
      if (fields.due_mode.value !== '') payload.fields.due_date = fields.due_mode.value === 'set' ? fields.due_date.value : null;
      if (fields.epic_id.value !== '') payload.fields.epic_id = Number(fields.epic_id.value) || null;
      if (fields.add_label_id.value !== '') payload.add_label_ids = [Number(fields.add_label_id.value)];
      if (fields.remove_label_id.value !== '') payload.remove_label_ids = [Number(fields.remove_label_id.value)];
      if (!Object.keys(payload.fields).length && !payload.add_label_ids.length && !payload.remove_label_ids.length) {
        toast('Keine Änderung gewählt.', 'error');
        return;
      }
      const done = await runBulk($('button[type=submit]', bulkForm), async function () {
        const result = await api('bulk.update', payload);
        return tasks(result.updated) + ' aktualisiert' + repeatText(result);
      });
      if (done) $('#bulkDialog').close();
    });

    const moveForm = $('#bulkMoveForm');
    if (moveForm) {
      $('#bulkMoveOpen').addEventListener('click', function () {
        moveForm.reset();
        $('#bulkMoveDialog').showModal();
      });
      moveForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        const done = await runBulk($('button[type=submit]', moveForm), async function () {
          const result = await api('bulk.move', { ids: checked, project_id: Number(moveForm.elements.project_id.value) });
          const sample = (result.tickets || []).slice(0, 3).map(function (t) { return t.old + ' → ' + t.new; }).join(', ');
          return tasks(result.moved) + ' verschoben' + (sample ? ': ' + sample + (result.moved > 3 ? ' …' : '') : '');
        });
        if (done) $('#bulkMoveDialog').close();
      });
    }

    $('#bulkArchive').addEventListener('click', async function (event) {
      const button = event.currentTarget;
      if (!(await askConfirm(tasks(checked.length) + ' archivieren?', 'Unter „Archiv und Papierkorb“ lassen sie sich zurückholen.', 'Archivieren', 'primary'))) return;
      runBulk(button, async function () { return tasks((await api('bulk.archive', { ids: checked })).archived) + ' archiviert'; });
    });
    if ($('#bulkDelete')) $('#bulkDelete').addEventListener('click', async function (event) {
      const button = event.currentTarget;
      const ids = checked;
      if (!(await askConfirm(tasks(ids.length) + ' löschen?', 'Im Papierkorb bleiben sie noch 30 Tage und lassen sich zurückholen.', 'Löschen'))) return;
      runBulk(button, async function () {
        const result = await api('bulk.delete', { ids: ids });
        offerUndo(tasks(result.deleted) + ' im Papierkorb', function () { return api('trash.restore', { ids: ids }); });
      });
    });

    /* Spalten: Ein Häkchen blendet per CSS ein und aus, gemerkt wird je Person in diesem Browser */
    const columnBoxes = $$('[data-col-toggle]');

    function shownColumns() {
      const cols = columnBoxes.filter(function (box) { return box.checked; }).map(function (box) { return box.dataset.colToggle; });
      const link = $('#searchExport');
      link.href = link.dataset.base + '&export=csv&cols=' + encodeURIComponent(cols.join(','));
      return cols;
    }
    shownColumns();

    function saveColumns() {
      const known = columnBoxes.map(function (box) { return box.dataset.colToggle; });
      try {
        localStorage.setItem('kanban-search-cols-' + me.id, JSON.stringify({ v: 2, cols: shownColumns(), known: known }));
      } catch (err) { /* gilt dann nur für diese Seite */ }
    }

    $('#searchColumnPicker').addEventListener('change', function (event) {
      if (!columnBoxes.some(function (box) { return box.checked; })) {
        event.target.checked = true;
        toast('Mindestens eine Spalte anzeigen.', 'error');
      }
      saveColumns();
    });
    $('#searchColumnPicker').addEventListener('click', function (event) {
      const all = event.target.closest('[data-cols-all]');
      if (!all && !event.target.closest('[data-cols-reset]')) return;
      columnBoxes.forEach(function (box) { box.checked = !!all || box.defaultChecked; });
      saveColumns();
    });
    document.addEventListener('click', function (event) {
      const picker = $('#searchColumnPicker[open]');
      if (picker && !picker.contains(event.target)) picker.open = false;
    });

    $('#searchPerPage').addEventListener('change', function (event) {
      window.location.href = event.target.dataset.base + '&per=' + encodeURIComponent(event.target.value);
    });
  })();

  const jqlForm = $('#jqlForm');
  if (jqlForm) {
    jqlForm.addEventListener('submit', function () {
      const input = $('#jqlInput');
      const hidden = $('#jqlEncoded');
      if (!input || !hidden) return;
      hidden.value = base64Url(input.value);
    });
  }

  attachJqlAutocomplete($('#jqlInput'));
  attachJqlAutocomplete($('#filterDialog textarea[name="jql"]'));
  attachJqlAutocomplete($('#laneDialog textarea[name="jql"]'));

  /* ---------------- Eigene Zeilen (JQL) verwalten ---------------- */
  (function initLaneDialog() {
    const dialog = $('#laneDialog');
    const form = $('#laneForm');
    if (!dialog || !form) return;
    const reset = function () {
      form.reset();
      form.elements.id.value = '';
    };
    document.addEventListener('click', function (event) {
      if (event.target.closest('#laneManage')) { reset(); dialog.showModal(); }
    });
    $('#laneNew').addEventListener('click', function () { reset(); form.elements.name.focus(); });
    dialog.addEventListener('click', async function (event) {
      const edit = event.target.closest('[data-lane-edit]');
      if (edit) {
        form.elements.id.value = edit.dataset.id;
        form.elements.name.value = edit.dataset.name || '';
        form.elements.jql.value = edit.dataset.jql || '';
        form.elements.name.focus();
        return;
      }
      const del = event.target.closest('[data-lane-delete]');
      if (del) {
        if (!(await askConfirm('Zeile löschen?', 'Die Zeile „' + (del.dataset.name || '') + '“ wird entfernt. Die Aufgaben bleiben, sie landen in einer anderen Zeile.', 'Löschen'))) return;
        try { await api('lane.delete', { id: Number(del.dataset.id) }); window.location.reload(); } catch (err) { toast(err.message, 'error'); }
        return;
      }
      const move = event.target.closest('[data-lane-move]');
      if (move) {
        try { await api('lane.move', { id: Number(move.dataset.laneMove), up: move.dataset.up === '1' }); window.location.reload(); } catch (err) { toast(err.message, 'error'); }
      }
    });
    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      const name = form.elements.name.value.trim();
      const jql = form.elements.jql.value.trim();
      if (!name || !jql) { toast('Name und JQL angeben.', 'error'); return; }
      const submit = form.querySelector('button[type=submit]');
      submit.disabled = true;
      try {
        await api('lane.save', { id: Number(form.elements.id.value) || null, name: name, jql_b64: base64Url(jql) });
        toast('Zeile gespeichert');
        window.setTimeout(function () { window.location.reload(); }, 300);
      } catch (err) {
        toast(err.message, 'error');
        submit.disabled = false;
      }
    });
  })();

  const projectDialog = $('#projectDialog');
  if (projectDialog) {
    const form = $('form', projectDialog);
    const fields = form.elements;
    let ownCode = false;
    const suggest = function (name) {
      const replacements = { 'Ä': 'AE', 'Ö': 'OE', 'Ü': 'UE', 'ä': 'AE', 'ö': 'OE', 'ü': 'UE', 'ß': 'SS' };
      let value = String(name || '').replace(/[ÄÖÜäöüß]/g, function (ch) { return replacements[ch] || ch; });
      value = value.toUpperCase().replace(/[^A-Z0-9]/g, '');
      if (!value) return '';
      if (!/^[A-Z]/.test(value)) value = 'P' + value;
      value = value.slice(0, 4);
      return value.length < 2 ? value.padEnd(2, 'X') : value;
    };
    const open = function () {
      form.reset();
      ownCode = false;
      // eine Farbe, die noch kein Projekt hat
      const used = boot.projects.map(function (project) { return project.color.toLowerCase(); });
      fields.color.value = palette.find(function (color) { return !used.includes(color.toLowerCase()); }) || palette[0];
      renderSwatches($('.swatches', projectDialog), fields.color);
      projectDialog.showModal();
    };
    fields.short_code.addEventListener('input', function () { ownCode = fields.short_code.value !== ''; });
    fields.name.addEventListener('input', function () {
      if (!ownCode) fields.short_code.value = suggest(fields.name.value);
    });
    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      event.submitter.disabled = true;
      try {
        const made = await api('project.create', { name: fields.name.value, short_code: fields.short_code.value, color: fields.color.value });
        toastAfterReload('Projekt „' + fields.name.value.trim() + '“ angelegt');
        window.location.href = made.url;
      } catch (err) {
        toast(err.message, 'error');
        event.submitter.disabled = false;
      }
    });
    $('[data-new-project]').addEventListener('click', open);
    if (projectDialog.hasAttribute('data-show')) {
      window.history.replaceState(null, '', 'index.php?view=projects'); // neu laden öffnet es nicht noch einmal
      open();
    }
  }

  Array.prototype.forEach.call(document.querySelectorAll('[data-settings-user-search]'), function (input) {
    const form = input.closest('form');
    if (!form) return;
    const box = form.querySelector('[data-settings-suggest]');
    if (!box) return;
    const options = $$('.settings-user-option', box);
    const empty = box.querySelector('.settings-user-empty');
    const apply = function () {
      const query = input.value.trim().toLowerCase();
      let visible = 0;
      options.forEach(function (option) {
        const matches = !query || (option.dataset.userKey || '').indexOf(query) !== -1;
        option.hidden = !matches;
        if (matches) visible++;
      });
      if (empty) empty.hidden = visible > 0;
    };
    input.addEventListener('input', apply);
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') {
        event.preventDefault();
        apply();
      }
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll('[data-tcal-filter]'), function (filter) {
    const scope = filter.closest('section') || document;
    const search = filter.querySelector('[data-tcal-search]');
    const suggest = filter.querySelector('[data-tcal-suggest]');
    const chipsBox = filter.querySelector('[data-tcal-chips]');
    const addBtn = filter.querySelector('[data-tcal-add-user]');
    const summary = scope.querySelector('[data-tcal-summary]');
    const items = $$('.tcal-suggest-item', suggest);
    const selected = new Map();

    $$('.tcal-filter-chip[data-user-id]', chipsBox).forEach(function (chip) {
      selected.set(String(chip.dataset.userId), { label: chip.dataset.userLabel || '', color: chip.dataset.userColor || '' });
    });

    const hideSuggest = function () { suggest.hidden = true; };
    const filterSuggest = function () {
      const query = search.value.trim().toLowerCase();
      let visible = 0;
      items.forEach(function (item) {
        const matches = !query || (item.dataset.userKey || '').indexOf(query) !== -1;
        item.hidden = !matches;
        if (matches) visible++;
      });
      let empty = suggest.querySelector('.tcal-suggest-empty');
      if (!visible) {
        if (!empty) {
          empty = document.createElement('div');
          empty.className = 'tcal-suggest-empty';
          empty.textContent = 'Kein Benutzer gefunden.';
          suggest.appendChild(empty);
        }
        empty.hidden = false;
      } else if (empty) {
        empty.hidden = true;
      }
    };
    const showSuggest = function () {
      suggest.hidden = false;
      filterSuggest();
    };

    const parseDate = function (value) { return new Date(value + 'T00:00:00Z'); };
    const formatDate = function (date) { return date.toISOString().slice(0, 10); };

    const applyFilter = function () {
      const cal = scope.querySelector('[data-tcal]');
      const bars = $$('.tcal-bar', cal);
      const counts = {};
      const visibleIds = new Set();
      bars.forEach(function (bar) {
        const assignee = String(bar.dataset.assignee || '0');
        const show = selected.size === 0 || selected.has(assignee);
        bar.hidden = !show;
        if (!show) return;
        visibleIds.add(bar.dataset.eventId);
        let start = bar.dataset.start || '';
        let end = bar.dataset.end || '';
        if (!start || !end) return;
        if (start > end) start = end;
        let cursor = parseDate(start);
        const limit = parseDate(end);
        let guard = 0;
        while (cursor <= limit && guard < 500) {
          const date = formatDate(cursor);
          counts[date] = (counts[date] || 0) + 1;
          cursor.setUTCDate(cursor.getUTCDate() + 1);
          guard++;
        }
      });

      $$('.tcal-cell[data-date]', cal).forEach(function (cell) {
        const count = counts[cell.dataset.date] || 0;
        cell.classList.toggle('has-conflict', count > 1);
        const badge = cell.querySelector('.tcal-conflict');
        if (badge) {
          badge.hidden = count <= 1;
          badge.textContent = String(count);
        }
        const dot = cell.querySelector('[data-event-dot]');
        if (dot) dot.hidden = count === 0;
      });

      $$('.tcal-mobile-item', cal).forEach(function (item) {
        const assignee = String(item.dataset.assignee || '0');
        item.hidden = selected.size > 0 && !selected.has(assignee);
      });

      if (summary) {
        const month = cal.dataset.month || '';
        const year = Number(month.slice(0, 4));
        const monthNumber = Number(month.slice(5, 7));
        const monthStart = month + '-01';
        const monthEnd = month + '-' + String(new Date(Date.UTC(year, monthNumber, 0)).getUTCDate()).padStart(2, '0');
        let monthEvents = 0;
        visibleIds.forEach(function (id) {
          const bar = cal.querySelector('.tcal-bar[data-event-id="' + id + '"]:not([hidden])');
          if (!bar) return;
          const start = bar.dataset.eventStart || '';
          const end = bar.dataset.eventEnd || '';
          if (start && end && start <= monthEnd && end >= monthStart) monthEvents++;
        });
        let conflictDays = 0;
        Object.keys(counts).forEach(function (date) {
          if (date.indexOf(month) === 0 && counts[date] > 1) conflictDays++;
        });
        summary.textContent = monthEvents + ' Zeiträume · ' + (conflictDays === 1 ? '1 Tag' : conflictDays + ' Tage') + ' mit Überschneidungen';
      }
    };

    const makeChip = function (id, label, color) {
      const chip = document.createElement('span');
      chip.className = 'tcal-filter-chip';
      chip.dataset.userId = String(id);
      chip.dataset.userLabel = label;
      chip.dataset.userColor = color;
      chip.style.setProperty('--c', color);
      const dot = document.createElement('span');
      dot.className = 'tcal-chip-dot';
      const text = document.createElement('span');
      text.textContent = label;
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.dataset.tcalRemove = '';
      remove.setAttribute('aria-label', label + ' entfernen');
      remove.textContent = '×';
      chip.appendChild(dot);
      chip.appendChild(text);
      chip.appendChild(remove);
      chipsBox.appendChild(chip);
    };

    const addUser = function (id, label, color) {
      id = String(id);
      if (selected.has(id)) {
        search.focus();
        return;
      }
      selected.set(id, { label: label, color: color });
      makeChip(id, label, color);
      search.value = '';
      hideSuggest();
      search.focus();
      applyFilter();
    };

    chipsBox.addEventListener('click', function (event) {
      const button = event.target.closest('[data-tcal-remove]');
      if (!button) return;
      const chip = button.closest('.tcal-filter-chip');
      if (!chip) return;
      selected.delete(String(chip.dataset.userId));
      chip.remove();
      applyFilter();
    });

    suggest.addEventListener('click', function (event) {
      const item = event.target.closest('.tcal-suggest-item');
      if (!item) return;
      addUser(item.dataset.userId, item.dataset.userLabel, item.dataset.userColor);
    });

    search.addEventListener('input', function () {
      showSuggest();
      filterSuggest();
    });
    search.addEventListener('focus', showSuggest);
    search.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') event.preventDefault();
      if (event.key === 'Escape') {
        hideSuggest();
        search.blur();
      }
    });
    if (addBtn) {
      addBtn.addEventListener('click', function () {
        showSuggest();
        search.focus();
      });
    }
    document.addEventListener('click', function (event) {
      if (!filter.contains(event.target)) hideSuggest();
    });

    afterSwap.push(applyFilter);
    applyFilter();
  });

  /* ---------------- Kalender: Aufgaben verschieben ----------------
     Einen Balken auf einen anderen Tag ziehen, an seinen Enden nur Start oder Frist. Auch die Aufgaben neben dem
     Kalender lassen sich auf einen Tag ziehen. Mit dem Finger erst lange drücken, dann ziehen. */

  (function initCalendarDrag() {
    if (!$('[data-tcal]')) return;
    const label = document.createElement('div');
    label.className = 'tcal-drag';
    let held = null;  // Aufgabe unter der gedrückten Maus; bewegt wird sie erst, wenn held.moving
    let hold = 0;

    function take(el, edge, x, y) {
      const data = el.dataset;
      held = {
        el: el, edge: edge, x: x, y: y, fromX: x, fromY: y, day: dayAt(x, y) || data.eventEnd, plan: null, moving: false,
        id: Number(data.open || data.ticket), project: Number(data.project), key: data.key,
        start: data.eventStart, due: data.eventEnd, hasStart: data.only !== 'due', hasDue: data.only !== 'start'
      };
    }

    function dayAt(x, y) {
      const cell = document.elementsFromPoint(x, y).find(function (el) { return el.matches('.tcal-cell'); });
      return cell ? cell.dataset.date : '';
    }

    /* Neuer Zeitraum, wenn auf diesem Tag losgelassen wird */
    function planFor(day) {
      if (held.edge === 'start') return [day < held.due ? day : held.due, held.due];
      if (held.edge === 'due') return [held.start, day > held.start ? day : held.start];
      const days = daysBetween(held.day, day);
      return [addDays(held.start, days), addDays(held.due, days)];
    }

    function lift() {
      held.moving = true;
      label.innerHTML = '<b>' + esc($('.tcal-bar-label, .cli-title', held.el).textContent.trim()) + '</b><span></span>';
      label.style.setProperty('--c', getComputedStyle(held.el).getPropertyValue('--c'));
      document.body.appendChild(label);
      document.body.classList.add('cal-dragging');
      $$('[data-event-start][data-key="' + held.key + '"]').forEach(function (el) { el.classList.add('is-moving'); });
      follow();
    }

    function follow() {
      if (!held || !held.moving) return;
      if (held.y < 80) window.scrollBy(0, -9);
      else if (held.y > window.innerHeight - 60) window.scrollBy(0, 9);
      const day = dayAt(held.x, held.y);
      held.plan = day ? planFor(day) : null;
      $$('.tcal-cell').forEach(function (cell) {
        cell.classList.toggle('is-drop', !!held.plan && cell.dataset.date >= held.plan[0] && cell.dataset.date <= held.plan[1]);
      });
      label.lastChild.textContent = held.plan ? rangeLabel(held.plan[0], held.plan[1]) : 'auf einen Tag ziehen';
      label.style.left = Math.max(8, Math.min(window.innerWidth - label.offsetWidth - 8, held.x + 14)) + 'px';
      label.style.top = Math.max(8, held.y - label.offsetHeight - 12) + 'px';
      window.requestAnimationFrame(follow);
    }

    async function drop(save) {
      const item = held;
      held = null;
      window.clearTimeout(hold);
      if (!item || !item.moving) return;
      label.remove();
      document.body.classList.remove('cal-dragging');
      // Auf das Loslassen folgt noch ein Klick, der die Aufgabe öffnen würde
      const swallow = function (event) { event.preventDefault(); event.stopPropagation(); };
      window.addEventListener('click', swallow, true);
      window.setTimeout(function () { window.removeEventListener('click', swallow, true); }, 60);

      const plan = save && item.plan;
      if (plan && (plan[0] !== item.start || plan[1] !== item.due)) {
        const long = plan[0] !== plan[1];
        const send = async function (start, due) {
          await api('ticket.update', { id: item.id, start_date: start, due_date: due }, item.project);
          syncTicket(item.id);
        };
        try {
          await send(item.hasStart || long ? plan[0] : null, item.hasDue || long ? plan[1] : null);
          offerUndo(item.key + ': ' + rangeLabel(plan[0], plan[1]), function () {
            return send(item.hasStart ? item.start : null, item.hasDue ? item.due : null);
          });
        } catch (err) {
          toast(err.message, 'error');
        }
        await refreshPage();
      }
      if (held) return; // schon die nächste in der Hand
      $$('.is-moving, .tcal-cell.is-drop').forEach(function (el) { el.classList.remove('is-moving', 'is-drop'); });
    }

    document.addEventListener('pointerdown', function (event) {
      if (event.pointerType === 'touch' || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey) return;
      const el = event.target.closest('[data-event-start]');
      if (!el) return;
      const edge = event.target.closest('[data-edge]');
      take(el, edge ? edge.dataset.edge : '', event.clientX, event.clientY);
    });
    window.addEventListener('pointermove', function (event) {
      if (!held || held.touch) return;
      if (!event.buttons) { drop(false); return; } // außerhalb des Fensters losgelassen
      held.x = event.clientX;
      held.y = event.clientY;
      if (!held.moving && Math.hypot(held.x - held.fromX, held.y - held.fromY) > 5) {
        held.el.setPointerCapture(event.pointerId);
        lift();
      }
    });
    window.addEventListener('pointerup', function () { if (held && !held.touch) drop(true); });
    window.addEventListener('pointercancel', function () { if (held && !held.touch) drop(false); });
    window.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape' || !held || !held.moving) return;
      event.preventDefault();
      event.stopPropagation();
      drop(false);
    }, true);

    document.addEventListener('touchstart', function (event) {
      drop(false);
      const el = event.touches.length === 1 && event.target.closest('[data-event-start]');
      if (!el) return;
      take(el, '', event.touches[0].clientX, event.touches[0].clientY);
      held.touch = true;
      hold = window.setTimeout(function () {
        if (navigator.vibrate) navigator.vibrate(15);
        lift();
      }, 350);
    }, { passive: true });
    document.addEventListener('touchmove', function (event) {
      if (!held || !held.touch) return;
      held.x = event.touches[0].clientX;
      held.y = event.touches[0].clientY;
      if (held.moving) event.preventDefault();
      else if (Math.hypot(held.x - held.fromX, held.y - held.fromY) > 9) drop(false); // normales Scrollen
    }, { passive: false });
    document.addEventListener('touchend', function (event) {
      if (held && held.moving) event.preventDefault();
      drop(true);
    }, { passive: false });
    document.addEventListener('touchcancel', function () { drop(false); });
    document.addEventListener('contextmenu', function (event) {
      if (held && held.touch) event.preventDefault();
    });
  })();

  const saveSearchDialog = $('#saveSearchDialog');
  const saveSearchForm = $('#saveSearchForm');
  const saveSearchOpen = $('#saveSearchOpen');
  if (saveSearchDialog && saveSearchForm && saveSearchOpen) {
    saveSearchOpen.addEventListener('click', function () {
      saveSearchForm.reset();
      saveSearchDialog.showModal();
      window.setTimeout(function () {
        const nameInput = $('#saveSearchName');
        if (nameInput) nameInput.focus();
      }, 30);
    });

    saveSearchForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const nameInput = $('#saveSearchName');
      const jqlInput = $('#saveSearchJql');
      const name = nameInput ? nameInput.value.trim() : '';
      const jql = jqlInput ? jqlInput.value.trim() : '';
      if (!name || !jql) {
        toast('Name und JQL angeben.', 'error');
        return;
      }
      const submit = saveSearchForm.querySelector('button[type=submit]');
      if (submit) submit.disabled = true;
      try {
        await api('saved_search.save', { name: name, jql_b64: base64Url(jql) });
        toast('Suche gespeichert');
        window.setTimeout(function () { window.location.href = projectUrl('searches'); }, 400);
      } catch (err) {
        toast(err.message, 'error');
        if (submit) submit.disabled = false;
      }
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll('[data-saved-delete]'), function (button) {
    button.addEventListener('click', async function () {
      const proceed = await askConfirm(
        'Gespeicherte Suche löschen',
        'Suche „' + (button.dataset.name || '') + '“ für alle Benutzer löschen?',
        'Löschen'
      );
      if (!proceed) return;
      button.disabled = true;
      try {
        await api('saved_search.delete', { id: Number(button.dataset.id) });
        toast('Gespeicherte Suche gelöscht');
        window.setTimeout(function () { window.location.reload(); }, 400);
      } catch (err) {
        toast(err.message, 'error');
        button.disabled = false;
      }
    });
  });

  const filterDialog = $('#filterDialog');
  const filterForm = $('#filterForm');
  if (filterDialog && filterForm) {
    const filterId = $('#filterId');

    const resetFilterForm = function () {
      filterForm.reset();
      if (filterId) filterId.value = '';
      if (filterForm.elements.name) filterForm.elements.name.focus();
    };

    document.addEventListener('click', function (event) {
      if (!event.target.closest('#filterManage')) return;
      filterForm.reset();
      if (filterId) filterId.value = '';
      filterDialog.showModal();
      window.setTimeout(function () {
        if (filterForm.elements.name) filterForm.elements.name.focus();
      }, 30);
    });

    const filterNew = $('#filterNew');
    if (filterNew) filterNew.addEventListener('click', resetFilterForm);

    Array.prototype.forEach.call(document.querySelectorAll('[data-filter-edit]'), function (button) {
      button.addEventListener('click', function () {
        filterForm.reset();
        if (filterId) filterId.value = button.dataset.id || '';
        filterForm.elements.name.value = button.dataset.name || '';
        filterForm.elements.jql.value = button.dataset.jql || '';
        filterForm.elements.name.focus();
      });
    });

    Array.prototype.forEach.call(document.querySelectorAll('[data-filter-delete]'), function (button) {
      button.addEventListener('click', async function () {
        const proceed = await askConfirm(
          'Filter löschen',
          'Filter „' + (button.dataset.name || '') + '“ für alle Benutzer löschen?',
          'Löschen'
        );
        if (!proceed) return;
        button.disabled = true;
        try {
          await api('filter.delete', { id: Number(button.dataset.id) });
          toast('Filter gelöscht');
          window.setTimeout(function () { window.location.reload(); }, 400);
        } catch (err) {
          toast(err.message, 'error');
          button.disabled = false;
        }
      });
    });

    filterForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const name = filterForm.elements.name.value.trim();
      const jql = filterForm.elements.jql.value.trim();
      if (!name || !jql) {
        toast('Name und JQL angeben.', 'error');
        return;
      }
      const id = filterId ? Number(filterId.value) || 0 : 0;
      const submit = filterForm.querySelector('button[type=submit]');
      if (submit) submit.disabled = true;
      try {
        await api('filter.save', { id: id || null, name: name, jql_b64: base64Url(jql) });
        toast('Filter gespeichert');
        window.setTimeout(function () { window.location.reload(); }, 400);
      } catch (err) {
        toast(err.message, 'error');
        if (submit) submit.disabled = false;
      }
    });
  }

  const ticketParam = ticketIdFromUrl(new URL(window.location.href)) || Number(boot.ticket || 0);
  if (ticketParam > 0) {
    window.setTimeout(function () { openTicket(ticketParam); }, 250);
  } else if (pageUrl !== window.location.href) {
    const wantsNew = boardEl && new URL(window.location.href).searchParams.has('new'); // Kurzbefehl der installierten App
    window.history.replaceState(null, '', pageUrl);
    if (wantsNew) openCreateTicket({});
  }

  $$('dialog.dialog').forEach(function (dialog) {
    dialog.addEventListener('click', function (event) {
      if (event.target !== dialog || dialog.id === 'sketchDialog') return;
      if (dialog.id === 'ticketDialog') closeTicket(); else dialog.close();
    });
  });

  const ticketDialog = $('#ticketDialog');
  if (ticketDialog) {
    ticketDialog.addEventListener('cancel', function (event) {
      if (event.target !== ticketDialog) return;
      event.preventDefault();
      closeTicket();
    });
    ticketDialog.addEventListener('close', function () {
      if (ticketDialog.open) return; // nur zwischen Leiste und Fenster gewechselt
      const id = currentTicketId;
      currentTicketId = null;
      ticketRun++;
      ticketListeners.abort();
      $('#ticketBody').innerHTML = '';
      document.body.classList.remove('panel-open');
      window.history.replaceState(null, '', pageUrl);
      markOpenCard(null);
      if (ticketFrom) Object.assign(boot, ticketFrom);
      ticketFrom = null;
      if (dirtyTicket && !boardEl && !softPage) window.location.reload();
      dirtyTicket = false;
      const card = boardEl && $('.card[data-id="' + id + '"]', boardEl);
      if (card && (document.activeElement === document.body || !document.activeElement)) card.focus({ preventScroll: true });
    });
    // Die Leiste ist kein Fenster, Esc schließt sie deshalb nicht von selbst
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape' || event.defaultPrevented || !ticketDialog.open || modalOpen()) return;
      event.preventDefault();
      if (!$('#ticketMoreMenu').hidden) $('#ticketMore').click();
      else if (event.target.matches('#ticketBody textarea')) event.target.blur();
      else closeTicket();
    });
    window.addEventListener('resize', function () {
      if (document.body.classList.contains('panel-open')) holdColumns();
    });
  }

  window.addEventListener('popstate', async function (event) {
    const state = event.state || {};
    const ticketId = state.ticket || ticketIdFromUrl(new URL(window.location.href));
    if (ticketId > 0) {
      openTicket(ticketId, false, state.project);
    } else if (currentTicketId) {
      const id = currentTicketId;
      if (!(await closeTicket())) window.history.pushState(ticketState(id), '', ticketShortPath(id));
    } else if (boardEl && pageAddress() !== pageUrl) {
      loadBoard(window.location.href, true);
    }
  });
})();

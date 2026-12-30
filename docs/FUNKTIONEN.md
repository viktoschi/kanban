# Funktionsausbau 08.12.2026 (Claude, Code-Sitzung)

Ergänzt `docs/security/PLAN.md`. Hier steht, was am Funktionsumfang dazugekommen ist,
damit ein anderer Agent weiß, wo was liegt. Hochladen: `python D:\coding\repos\kanban\_intern\werkzeuge\kanban_deploy.py <commit>`
(lädt die im Git-Bereich geänderten Dateien per WinSCP hoch, nie `data/`, `docs/`, `bin/`, `frontend/`).

## Projektrechte (v1.30)
- `project_members.role` = `admin` | `member`; `projects.created_by`.
- Wer ein Projekt anlegt, wird Projekt-Admin. System-Admins (`users.is_admin`) sehen und dürfen alles.
- Sichtbar sind nur Projekte mit Mitgliedschaft (`projects_all()`), kein Selbst-Beitreten mehr.
- Projekt-Admin (`is_project_admin()`): Spalten, Labels, Mitglieder samt Rolle
  (`form=project.member.role`), Projekt bearbeiten/löschen, Massenaktionen, fremde Kommentare/Dateien löschen.
- Bearbeiter, Erwähnungen, Benachrichtigungen nur für Leute mit Zugriff (`project_users()`).

## Archiv (v1.33)
- `tickets.archived_at`, `tickets.archived_by`. Archivierte Aufgaben sind in allen Listen
  ausgeblendet (`t.archived_at IS NULL` in Board, Suche, Kalender, Übersicht, Tags, Beziehungen,
  Poker, Zählern, iCal).
- API: `ticket.archive`, `ticket.restore`, `bulk.archive`. Seite `index.php?view=archive`. Löschen geht seit 1.59 auch
  ohne Umweg über das Archiv und legt die Aufgabe in den Papierkorb (siehe dort).

## Aufgabentypen (v1.28)
- `tickets.issue_type` = `task` | `story` (Epic weiterhin `is_epic`). `tickets.parent_id` ist ein
  Überbleibsel des verworfenen Unteraufgaben-Versuchs und wird nicht benutzt.

## Kommentare und Bilder (v1.34)
- `comments.edited_at`; API `comment.update` (nur eigene). Kommentare werden als Markdown gerendert.
- Markdown-Bilder nur aus eigenen Anhängen: `![Name](file.php?id=N)`.
- Bilder per Strg+V im Aufgabenfenster werden als Datei angehängt und in Kommentar/Beschreibung eingesetzt.

## Board (v1.35)
- Swimlanes nach Bearbeiter oder Epic (`?lanes=assignee|epic`, in der Sitzung gemerkt);
  Ziehen in eine andere Zeile setzt Bearbeiter bzw. Epic.
- Tastenkürzel: `c`, `/`, `g`+`b/s/k/u/r/a`, `m`, `?`.
- Verschieben per Finger (langes Drücken), Spaltenleiste am Handy.

## Berichte (v1.36)
- `index.php?view=reports`: Kennzahlen, erstellt/erledigt pro Woche (12 Wochen), Durchlaufzeit,
  Auslastung pro Person. „Erledigt“ = letzter Wechsel in eine Spalte mit `is_done = 1`
  (aus `ticket_events`).

## PWA und Push (v1.31, v1.37)
- `manifest.webmanifest`, `sw.js` (Offline-Seite, Asset-Cache, Push-Anzeige), `offline.html`, `assets/icons/`.
- `inc/push.php`: Web Push nach RFC 8291 (aes128gcm) + VAPID (RFC 8292) ohne Bibliothek.
  VAPID-Schlüssel in `kanban-data/vapid.json` (0600, wird beim ersten Aufruf erzeugt).
- Tabelle `push_subscriptions`; API `push.key`, `push.subscribe`, `push.unsubscribe`, `push.test`,
  `push.selftest` (nur System-Admin, verschlüsselt ohne zu senden).
- Nur bekannte Push-Dienste werden angeschrieben (`push_endpoint_allowed()`), kein SSRF.
- Jede `notification_add()` schickt zusätzlich Push an die Geräte des Empfängers.
- Kryptografie am 08.12. gegen Node geprüft (Entschlüsselung + Signatur ok).

## Oberfläche
- Schriftstufen `--fs-xs` … `--fs-2xl` oben in `assets/style.css`.
- Themes: Nacht, Loden, Fuchs, Bordeaux, Mitternacht, Kohle, Hell.
- Aufgabenfenster: Aktionen im Kopf (⋯-Menü), Eigenschaftsliste rechts, Reiter unten.
- Karten (v1.45.2): leichte Fläche mit feiner Oberkante, 12 px Radius, Hover hebt sie 1 px an;
  Labels als getönte Pillen mit farbiger Schrift statt voller Farbfläche; Spaltenkopf mit zarter Linie
  in der Spaltenfarbe.
- Linke Navigation (v1.45.3): eigener Scrollbereich zwischen Kopf und Fuß, damit bei niedrigen Fenstern
  alle Menüpunkte erreichbar bleiben; am Handy bleibt die waagerechte Leiste unverändert.

## Checkliste in Aufgabe umwandeln (v1.45.4)
- Im Aufgabenfenster erscheint beim Überfahren eines Checklistenpunkts ein Pfeil-Knopf (neben dem Entfernen-X).
- `checklist.to_ticket` in `api.php` legt eine Aufgabe an: Titel = Punkt, bei mehr als 200 Zeichen steht der
  volle Text in der Beschreibung. Status = Status der Grundaufgabe, bei einer fertigen Grundaufgabe der erste
  offene Status. Bearbeiter und Epic werden übernommen, sofern vorhanden.
- Die Grundaufgabe wird als „wartet auf“ mit der neuen Aufgabe verknüpft; der Checklistenpunkt wird gelöscht.
  Archivierte Grundaufgaben werden abgelehnt; der Löschschritt prüft, ob der Punkt schon umgewandelt wurde.
- Die Antwort enthält Aufgabe und Abhängigkeit. `app.js` aktualisiert Zähler und Verknüpfungsliste sofort,
  `dirtyTicket` lädt das Board beim Schließen des Fensters neu. Am Handy sind die Knöpfe dauerhaft sichtbar.

## Härtung (v1.38)
- **CSP** in `inc/config.php` (`csp_send()`, `csp_nonce()`); Inline-Skripte tragen `nonce="<?= h(csp_nonce()) ?>"`,
  Inline-Ereignisse sind durch `data-autosubmit`, `data-lanes-select`, `data-confirm` ersetzt (Listener in app.js).
  `draw.php` ruft `csp_send(true)` (wasm, esm.sh-Schriften, libraries.excalidraw.com).
  Schalter `CSP_ENFORCE`: erst `false` (Report-Only), nach Prüfung aller Seiten `true`.
  Neue Inline-Skripte immer mit Nonce, keine `on…=`-Attribute mehr.
- **Sitzung:** 4 Stunden ohne Aktivität (`SESSION_IDLE_SECONDS`), danach Abmeldung mit Hinweis auf der Anmeldeseite.
  Sitzungsdateien in `kanban-data/sessions` (0700) statt im gemeinsamen /tmp, `session.use_strict_mode=1`.
- **PHP 8.5+ genutzt (mit Rückfall):** `Uri\Rfc3986\Uri` für die Push-Adressprüfung, `curl_share_init_persistent()` für Push.

## Zweites Backup (außerhalb des Servers)
- `D:\coding\repos\kanban\_intern\werkzeuge\kanban_backup_holen.py` holt täglich das neueste `kanban-data/backups/*.sqlite`,
  gleicht `kanban-data/files` ab (lokal nie löschen) und sichert `vapid.json`; prüft `integrity_check` und zählt.
- Ablage `D:\coding\repos\kanban\_intern\backups` (Protokoll `backup.log`), Kopien > 90 Tage werden entfernt, die letzten 14 bleiben.
- Windows-Aufgabe „Kanban-Backup holen“, täglich 12:00, holt verpasste Läufe nach.

## Live, Suche, Fotos, Sortierung, Geheimnisse (v1.39–1.43)
- **Live-Aktualisierung:** API `live.poll` liefert einen Fingerabdruck des Projekts (letztes Ereignis, Kartenstand,
  Spalten, Checklisten), die Zahl ungelesener Benachrichtigungen und für eine offene Aufgabe das letzte Ereignis.
  app.js fragt alle 20 s (pausiert im Hintergrund), baut das Board ohne Neuladen neu auf (`buildColumnJump()`,
  `alignLanes()`), nicht während Ziehen/Tippen/offenem Fenster. Fremde Änderung an offener Aufgabe → Hinweis „Neu laden“.
- **CSP scharf** (`CSP_ENFORCE = true`), am 08.12. auf 18 Seiten ohne Verstoß geprüft.
- **Volltextsuche:** FTS5-Tabelle `tickets_fts` (Schema 13, Trigger auf tickets/comments/checklist_items,
  `unicode61 remove_diacritics 1`), `fts_query()` in helpers. Ergänzt die LIKE-Suche (Board `q`, einfache Suche, JQL `text ~`).
  Treffer werden in app.js (`highlightTerms`) markiert.
- **Fotos:** `inc/images.php` – EXIF-Drehung, max. 2560 px, WebP (nur wenn kleiner), Vorschaubild `<stored>.thumb.webp`
  (`file.php?id=N&thumb=1`). Fotos bis 15 MB, andere Dateien 5 MB.
- **Sortierung:** SQLite-Collation `DE` (intl Collator de_DE, sonst Ersatz) in allen `ORDER BY` nach Namen;
  Verbindung als `Pdo\Sqlite` (PHP 8.4+).
- **2FA-Geheimnisse verschlüsselt:** `secret_seal()`/`secret_open()` in db.php (sodium secretbox, Präfix `enc:v1:`),
  Schlüssel `kanban-data/secret.key` (0600, NICHT in Backups). Schema 14 stellt Altwerte mit Gegenprobe um.
  Nach Wiederherstellung auf neuem Server ohne Schlüssel: 2FA je Konto zurücksetzen (Admin-Reset oder bin/reset-2fa.php).

## Swimlanes und Personenauswahl (v1.43-1.45)
- Zeilen einklappbar (Klick auf Zeilenkopf, `localStorage` "kanban-lanes-collapsed"); ab v1.45.2 mit Farbkante
  und Trennlinie statt Kasten, damit die Karten im Vordergrund bleiben.
- **Eigene Zeilen per JQL:** Tabelle `board_lanes` (project_id, name, jql, position); API `lane.save`
  (`jql_b64`), `lane.delete`, `lane.move`. Board-Modus `?lanes=jql`: jede Karte in die erste passende Zeile
  (`jql_matching_ids()`), sonst „Sonstige“ (`j:0`). Ziehen zwischen JQL-Zeilen ändert nur die Spalte.
- Knopf „Zeilen: …“ in der Board-Leiste öffnet den Dialog `#laneDialog` (Modus wählen + eigene Zeilen, JQL-Autovervollständigung).
- **Personenauswahl als Suchfeld:** `enhanceUserSelect(select)` in app.js macht aus einem `<select>` ein Suchfeld
  (5 Treffer, „N weitere anzeigen“, Tastatur). Der `<select>` bleibt versteckt die Quelle und löst `change` aus.
  Eingesetzt bei `#tAssignee`, „Neue Aufgabe“ und Massenbearbeitung.

## Version 1.46.0 (09.12.2026)
- **Verschieben zwischen Projekten** (Suche → Auswahl → „Verschieben“, API `bulk.move` mit `ids`, `project_id`): neue Nummer im Zielprojekt; alter Schlüssel in `ticket_key_aliases` (project_id, ticket_number → ticket_id), `ticket_parse_key()` löst ihn auf. Spalte und Labels nach Namen (fehlende Labels werden angelegt), Bearbeiter nur als Mitglied, Epic nur wenn mitverschoben. Verlauf: Feld `project`. Logik in `tickets_move_to_project()`.
- **Verknüpfungen projektübergreifend:** `ticket_dependencies()` filtert nicht mehr nach Projekt, sondern nach Zugriff; Schlüssel mit dem Projekt der verknüpften Aufgabe.
- **CSV:** Zellen mit `= + - @` am Anfang bekommen ein `'` davor (Formelschutz).
- **Projekt löschen:** Dateien erst nach erfolgreichem Commit.
- **Schema-Einrichtung** läuft nur, wenn sich `kanban-data/schema.stamp` (APP_VERSION | Änderungszeit von db.php | Inode der DB) ändert – APP_VERSION bei Schemaänderungen immer erhöhen.
- **Massenänderung Status:** Karten werden in der neuen Spalte unten angehängt.

## Version 1.47.0 (09.12.2026)
- **Registrierung gebremst** (`register_throttle_check()` in inc/security.php): Honeypot wie bisher, Formular frühestens 3 s nach Anzeige (sonst still verworfen), höchstens 3 Anträge je IP in 24 h (Tabelle `register_attempts`), höchstens 20 offene Anträge der letzten 30 Tage.
- **Live-Aktualisierung** auch auf Übersicht, Suche und Kalender (`<body data-live-page="1">`): bei geändertem Fingerabdruck still neu laden, Scrollstelle bleibt; nie solange ein Dialog offen ist, jemand tippt oder in der Suche Karten ausgewählt sind.
- **Excalidraw-Schriften** liegen in `assets/tldraw/fonts/` (vite.config.js kopiert sie bei jedem Build mit), `window.EXCALIDRAW_ASSET_PATH` in draw.php; esm.sh ist aus der CSP entfernt. Die CSP-Meldungen zu esm.sh in der Konsole sind die Ausweich-URLs von Excalidraw und harmlos.
- **API-Schlüssel** (Profil → „API-Schlüssel für Agenten“): Tabelle `api_tokens` (nur SHA-256 gespeichert, Präfix zur Anzeige), Rechte `read`/`write`, Ablauf 7/30/90/365 Tage, höchstens 10 aktive je Person, Erstellen nur mit Passwort und nur aus der Browser-Sitzung (`token.create`/`token.revoke` verweigern sich über einen Schlüssel), Benachrichtigung bei jedem neuen Schlüssel.
- **MCP-Server `mcp.php`** (Streamable HTTP, JSON-RPC, ohne SSE; Protokolle 2025-06-18/2025-03-26/2024-11-05):
  - Anmeldung mit Kopfzeile `X-Api-Key: kbn_…` – der vorgeschaltete nginx des Hosters entfernt `Authorization`, auch .htaccess (RewriteRule/SetEnvIf) hilft nicht; `Authorization: Bearer` wird trotzdem angenommen, falls er ankommt. Fehlender oder falsch geformter Schlüssel zählt nicht in die Sperre. Person muss aktiv sein und 2FA eingerichtet haben.
  - Falsche Schlüssel zählen in die Login-Bremse der IP (`login_attempts`, Benutzer `#api`); 120 Aufrufe je Minute und Schlüssel; fremde `Origin` → 403; höchstens 1 MB und 20 Nachrichten je Anfrage.
  - Werkzeuge rufen `api_handle()` auf (api.php mit `KANBAN_API_EMBED`, `json_out()` wirft dann `ApiOutput`), aktuelles Projekt über `$GLOBALS['KANBAN_PROJECT']`, Person über `$GLOBALS['KANBAN_TOKEN_USER']` – Rechte, Verlauf und Benachrichtigungen wie in der Oberfläche.
  - Lesend: list_projects, list_columns, list_people, list_labels, search_tickets (JQL), get_ticket. Schreibend (nur Schlüssel „lesen + schreiben“): create_ticket, update_ticket, move_ticket, add_comment, add_checklist_item, set_checklist_item, set_labels, link_tickets, archive_ticket. Kein Löschen, keine Benutzer- oder Projektverwaltung.
  - Test: `python D:\coding\repos\kanban\_intern\werkzeuge\kanban_mcp_test.py [PROJEKT]` (Schlüssel in kanban_mcp_token.txt daneben).

## Version 1.48 (09.12.2026) – Automatik-Regeln
- Projekt-Einstellungen → „Automatiken“ (nur Projekt-Admins): Regeln „Wenn – und – dann“, an/aus, Protokoll der letzten Ausführungen. Logik in `inc/automation.php`, Tabellen `automation_rules`, `automation_log` (300 je Projekt), `automation_daily`.
- Auslöser: angelegt, verschoben (optional in eine bestimmte Spalte), Bearbeiter/Priorität/Labels geändert, Kommentar, Checkliste ganz abgehakt, Frist in N Tagen, überfällig.
- Bedingungen (alle müssen passen, je „ist“/„ist nicht“): Spalte, Priorität, Bearbeiter (auch niemand), Label, Typ, Titel enthält.
- Aktionen: verschieben, Bearbeiter (Person, Ersteller, Auslösende, niemand), Priorität, Label +/−, Frist heute + N, Kommentar, Checklistenpunkte, benachrichtigen (Bearbeiter, Ersteller, Beobachter, Person), Beobachter, archivieren. Platzhalter {key} {title} {column} {assignee} {actor} {due}.
- Ablauf: `ticket_event_log()` → `automation_enqueue()`; `automation_flush()` in `json_out()` vor der Antwort (bzw. in mcp.php nach jedem Werkzeug, sonst shutdown-Rückfall), nie in einer offenen Transaktion. Je Regel eine eigene Transaktion; bei Fehler alles zurück, Fehler steht an der Regel und im Protokoll.
- Keine Ketten: Änderungen einer Regel lösen keine Regeln aus (`KANBAN_AUTOMATION_RUNNING`).
- Zeitregeln: bei `live.poll` höchstens alle 10 Minuten je Projekt, je Regel und Karte einmal am Tag; Speichern oder Umschalten einer Regel prüft sofort neu. Läuft also nur, solange jemand das Tool offen hat.
- Im Verlauf und bei Kommentaren steht „Automatik“ (user_id NULL).

## Version 1.49 (09.12.2026) – Wenn/Sonst in Automatiken (nach Jira Automation)
- Schritte im „dann“-Teil: Aktion, **Wenn/Sonst-Block** (Zweige „Wenn“, beliebig viele „Sonst wenn“, optional „Sonst“; der erste passende Zweig läuft; höchstens 2 Ebenen tief) und **„Weiter nur wenn“** (passt es nicht, endet die Regel an dieser Stelle).
- Jede Bedingungsgruppe mit **alle / irgendeine** (`match_mode` an der Regel, `match` in Zweigen und Schritten).
- Neue Bedingungen: Frist (gesetzt, überschritten, heute), Checkliste (offen, fertig, leer), Ausgelöst von (Person oder Zeitplan), **passt zu JQL** (wird beim Speichern geprüft; ausgewertet im Projekt der Karte mit der auslösenden Person als currentUser()).
- Bedingungen innerhalb des Ablaufs sehen den Stand nach den vorherigen Aktionen.
- Höchstens 60 Schritte je Regel. Editor als senkrechter Ablauf mit farbigen Karten (Auslöser orange, Bedingung blau, Aktion grün, Wenn/Sonst violett), Schritte mit ↑/↓ sortierbar.
- **1.50: Aktion „E-Mail senden“** an Bearbeiter, Ersteller, Beobachter, eine Person (nur aktive Projektmitglieder mit Adresse) oder 1–5 freie Adressen; Betreff und Text mit Platzhaltern, Link zur Aufgabe wird angehängt. Versand erst nach erfolgreicher Regel (`KANBAN_AUTOMATION_MAILS`), höchstens 20 Empfänger je Aktion und 100 Mails je Regel und Tag (`automation_mail_count`). Nicht zugestellte Mails stehen im Protokoll.

## Version 1.51 (09.12.2026) – Automatiken wie Jira/Trello/Asana
- **Für verbundene Aufgaben …** (Block, zählt als Ebene): jede Aufgabe im Epic, das Epic, die anderen im selben Epic, worauf sie wartet, was auf sie wartet (nur gleiches Projekt, höchstens 50). Darin laufen Aktionen und Bedingungen im Kontext der verbundenen Aufgabe. Beispiel: Kind nach Erledigt → für das Epic: weiter nur wenn „Aufgaben im Epic: alle erledigt“ → Epic nach Erledigt.
- **Knopf an der Karte** (Auslöser `manual`): erscheint im ⋯-Menü jeder Aufgabe unter „Automatik ausführen“; jedes Projektmitglied darf ihn auslösen (`automation.run`).
- **Zeitplan mit JQL** (Auslöser `schedule`: stündlich, täglich um, wöchentlich am Wochentag um; JQL Pflicht, höchstens 200 Treffer). Zeitfenster in `last_slot`, damit jedes Fenster genau einmal läuft. Läuft bei `live.poll` und über `cron.php`: Cronjob alle 10 Minuten (`*/10 * * * *`) mit `php <app-pfad>/cron.php > <datenordner>/automation-cron.log 2>&1` (Protokoll enthält nur den letzten Lauf).
- **Webhook von außen** (Auslöser `incoming`): `POST hook.php?rule=<ID>`, Kopfzeile `X-Hook-Token`, Körper `{"keys": [...]}` oder `{"jql": "..."}`; nur Aufgaben des Regelprojekts, höchstens 100; 30 Aufrufe/Minute; falsche Schlüssel zählen in die Login-Sperre (`#hook`). Adresse + Schlüssel zeigt die Regelliste.
- **Aktion Aufgabe anlegen**: Titel/Text mit Platzhaltern, gleiches oder anderes Projekt (mit Zugriff), Spalte, Bearbeiter, Verknüpfung (wartet auf neue / neue wartet / als Kind ins Epic).
- **Aktion Webhook aufrufen**: nur https auf Port 443, Name muss auf öffentliche IPs auflösen (keine privaten/reservierten), IP wird für den Aufruf festgenagelt (`CURLOPT_RESOLVE`), keine Weiterleitungen, 5 s.
- **Versand nach der Antwort**: Webhooks und E-Mails laufen in `automation_send_deferred()` (shutdown, `fastcgi_finish_request`), Ergebnis über eine frische SQLite-Verbindung ins Protokoll und den Verlauf. Grund: während langsamer Aufrufe kann ein anderer Prozess schreiben; die ursprüngliche Verbindung (veralteter Lesestand) dürfte danach nicht mehr schreiben (SQLITE_BUSY_SNAPSHOT) – so ist es beim Test passiert.
- **Testlauf** im Editor (`automation.test`): Regel gegen eine Aufgabe, in einer Transaktion, die zurückgerollt wird; keine Benachrichtigungen, Mails oder Webhooks; zeigt gewählte Zweige und Schritte.
- Neue Bedingungen: „Aufgaben im Epic“ (alle erledigt / noch offene / keine), „unverändert seit N Tagen“.
- Noch nicht: KI-Aktionen (später mit Agent im Tool).

## Version 1.51.4 (20.12.2026) – Qualität & Betrieb
- **GitHub Actions** `.github/workflows/php-lint.yml`: `php -l` über alle PHP-Dateien bei jedem Push/PR (kein lokales PHP nötig).
- **`bin/backup.php`** führt nach dem Backup zusätzlich `backup_restore_test()` aus (Testkopie, Integrität, Zählung gegen live) und schreibt beides ins JSON; Exit-Code ungleich 0 bei Fehler. Der tägliche 03:15-Cronjob prüft damit jetzt auch die Wiederherstellung.
- **HSTS** in `.htaccess` (`Strict-Transport-Security: max-age=31536000`, nur bei HTTPS, ohne includeSubDomains).
- **Doku**: Werkzeug-Pfade auf `_intern\werkzeuge` aktualisiert, README verlangt jetzt PHP 8.0+ (Code nutzt `match`, `str_contains`).
- **Backup-Holer** warnt im Protokoll, wenn das neueste Server-Backup älter als 36 Stunden ist.
- `kanban_deploy.py` lädt `.github/` nie auf den Webserver.

## Version 1.52.0 (20.12.2026) – Zusammenarbeit & KI
- **Kommentar-Threads:** `comments.parent_id` (eine Ebene; Antworten auf Antworten landen beim obersten Kommentar, FK mit ON DELETE CASCADE). `comment.add` nimmt optional `parent_id`; der Autor des Elternkommentars wird benachrichtigt. Antworten werden im Aufgabenfenster eingerückt angezeigt, mit „Antworten“-Knopf und Formular.
- **Emoji-Reaktionen:** Tabelle `comment_reactions` (comment_id, user_id, emoji). Aktion `comment.react` schaltet eine Reaktion um und liefert `[{emoji, count, mine}]`; `ticket.get` liefert die Reaktionen je Kommentar. Erlaubt: 👍 ❤️ 😄 🎉 😮 😢 🚀 👀 ✅ 🔥.
- **Automatik-Aktion „Teams/Slack-Nachricht senden“ (`chat`):** schickt `{"text": "Nachricht + Link zur Aufgabe"}` an einen Incoming-Webhook (nur https, öffentliche Adressen, gleiche Prüfung wie Webhook; Versand nach der Antwort).
- **Automatik-Aktion „KI schreibt Kommentar“ (`ai`):** Anweisung mit Platzhaltern (neu auch `{description}`), Antwort wird als Kommentar von „Automatik“ gespeichert. OpenAI-kompatibler Chat-Completions-Endpunkt aus `inc/local.php` (`ai_url`, `ai_model`, `ai_key`) oder Umgebung (`KANBAN_AI_URL`, `KANBAN_AI_MODEL`, `KANBAN_AI_KEY`); läuft nach der Antwort, Fehler stehen im Regel-Protokoll. Testlauf ruft die KI nicht auf.

## Version 1.53.0 (20.12.2026) – Folio-Wiki-Anbindung
- **Konfiguration** in `inc/local.php`: `folio_url` (Basis-URL der Folio-Instanz), `folio_token` (`folio_pat_…`, Folio → Benutzermenü → API tokens), optional `folio_space`; auch per Umgebung `KANBAN_FOLIO_URL`/`KANBAN_FOLIO_TOKEN`/`KANBAN_FOLIO_SPACE`. Ohne Konfiguration sind die Wiki-Seiten seit 1.59 ausgeblendet.
- **Wiki-Seite** `index.php?view=wiki` (Navigation „Allgemein → Wiki“): server-seitige Suche über `GET /api/search?q=…` von Folio (Bearer-Token, Timeout 6 s), Treffer mit Titel, Space/Pfad, Textausschnitt und Link auf `folio_url/s/<space>/p/<id>`; „Folio öffnen“-Knopf. Helfer in `inc/folio.php`.
- **Wiki-Verknüpfungen an Aufgaben:** Tabelle `ticket_wiki_links` (ticket_id, url, title, created_by, created_at). API: `wiki.search` (`q`), `wiki.link.add` (`ticket_id`, `url`, `title`; nur https und Host der verbundenen Folio-Instanz), `wiki.link.remove` (`id`); `ticket.get` liefert `wiki_links` und `folio_configured`. Im Aufgabenfenster neuer Reiter **Wiki**: verknüpfte Seiten mit Entfernen-Knopf, Suche mit Ticket-Schlüssel vorbelegt, Treffer per „Verknüpfen“ anlegen.

## Version 1.54.0 (20.12.2026) – Scrum optional je Projekt (Sprints + Backlog)
- **Schema:** Tabelle `sprints` (project_id, name, goal, start_date, end_date, status `planned`/`active`/`done`, started_at, completed_at); `projects.scrum_enabled` (0/1); `tickets.sprint_id` (FK, ON DELETE SET NULL).
- **Aktivieren:** Einstellungen → Projekt → Häkchen „Scrum für dieses Projekt (Sprints und Backlog-Ansicht)“ (nur Projekt-Admins). Dann erscheint in der Seitenleiste „Backlog“.
- **Backlog-Seite** `index.php?view=backlog`: Sprint anlegen (Name, Ziel, Start/Ende optional), Sprints starten/abschließen/löschen, Aufgaben per Auswahl in Sprints oder ins Backlog verschieben (POST-Formulare mit CSRF, `sprint.create`, `sprint.start`, `sprint.complete`, `sprint.delete`, `ticket.sprint` in index.php). Nur ein aktiver Sprint je Projekt. Beim Abschließen wandern offene Aufgaben zurück ins Backlog, erledigte bleiben am Sprint.
- **Board:** Läuft ein Sprint, zeigt das Board nur dessen Aufgaben (Hinweiszeile mit Sprintname/Ende und Link zum Backlog). Ohne aktiven Sprint bleibt alles sichtbar wie bisher.
- Nav-Eintrag und Icon `backlog` in `inc/layout.php`; Ansicht `inc/views/backlog.php`; Helfer `sprint_active()`, `project_sprints()` in `inc/helpers.php`.

## Version 1.55.0 (22.12.2026) – Korrekturen
- **Sprint:** Neue Aufgaben (Board, MCP, Checkliste, Automatik) kommen in den laufenden Sprint (`sprint_for_new_ticket()`), sonst wären sie auf dem Board unsichtbar. Beim Verschieben in ein anderes Projekt wird der Sprint geleert; falsch zugeordnete werden beim Update bereinigt. Das Backlog zeigt keine erledigten Aufgaben ohne Sprint.
- **Kommentare:** Hat ein gelöschter Kommentar Antworten, bleibt ein leerer Platzhalter (`comments.deleted_at`), der mit der letzten Antwort verschwindet. Antworten auf Antworten benachrichtigen deren Verfasser.
- **Automatik oder gelöschtes Konto:** eigenes Feld `automated` in `comments` und `ticket_events`; Anzeige über `author_label()`.
- **Folio:** Suche nur im Bereich des Projekts (`projects.folio_space`, nur System-Admin; Vorgabe `folio_space`), weil alle denselben Server-Token benutzen. Links lassen sich von Hand anlegen.
- **Teams:** Adaptive Card für Workflows-Webhooks (`*.logic.azure.com`, `*.powerplatform.com`); die abgeschalteten `webhook.office.com`-Adressen werden abgelehnt. Slack unverändert `{"text": …}`.
- **KI-Aktion:** höchstens 50 Aufrufe je Regel und Tag (`automation_mail_count.ai`), weitere werden übersprungen.
- **Service Worker:** löscht nur noch eigene Caches (`kanban-…`); der Cache-Speicher gilt für die ganze Domain. Aus demselben Grund nie `localStorage.clear()` oder `Clear-Site-Data` einbauen.
- **PHP:** Mindestversion ist 8.1; die CI prüft 8.1, 8.3 und 8.5.
- **Checkliste:** `checklist.add` lieferte die ID des Verlaufseintrags statt der des Punkts; direkt nach dem Anlegen abhaken schlug fehl.
- **Tests:** `tests/smoke.php` läuft bei jedem Push (Hauptlauf und Umbau einer Datenbank von vor 1.55).

## Version 1.56.0 (24.12.2026) – Board überarbeitet
- **Karten:** Titel, Schilder (wartet, Epic, Labels), eine Zeile mit Nummer, Frist, Checkliste, Kommentaren und Person (`inc/views/_card.php`). Die Kurzbeschreibung steht im Hinweistext des Titels. Der Ring (`progress_ring()`) klappt die Checkliste auf; welche Karten offen sind, merkt sich `openFolds`.
- **Board ohne Neuladen:** `fetchBoard()` holt die Seite mit `X-Live: 1`, `applyBoard()` tauscht `#board`, `#boardToolbar` und `#boardNotes` und behält Scrollstelle, Fokus, aufgeklappte Checklisten und Schnelleingabe. Filter, Suche und fremde Änderungen laufen darüber. Solange jemand zieht oder auf dem Board tippt, wartet die Auffrischung (`boardPending`).
- **Personenfilter** `who=3,5` (0 = ohne Bearbeiter), Gesichter aus `board_people()`. Das WIP-Limit zählt auch weggefilterte Aufgaben (`data-tasks-hidden`).
- **Schnelleingabe** in der Spalte (`parseQuickAdd()`): Datum am Ende (heute, morgen, Freitag, 24.12., in 3 Tagen), `@person`, `!priorität`, `#label`. Ein aktiver Personen- oder Labelfilter gilt auch für die neue Karte.
- **Schnellaktionen** auf der Karte (Erledigt, Person, Frist, Mehr) bei Maus und Tastaturfokus; ein gemeinsames Auswahlmenü `openPop()`.
- **Aufgabe als Leiste:** ab 1100 px Breite `dialog.show()` mit `.is-panel`, sonst Fenster. Umschalten im ⋯-Menü (`localStorage` `kanban-ticket-view`). ↑/↓ wechselt zur nächsten Karte. Angefangene Kommentare bleiben je Aufgabe stehen, ungespeicherte Beschreibungen fragen nach.
- **Spalten umsortieren:** `bucket.reorder` mit `ids` von links nach rechts, nur Projekt-Admins. Ziehen am Spaltenkopf oder ⋯-Menü, am Handy über den Knopf der aktiven Spalte.
- **Rückgängig** (Meldung und Strg+Z) für Verschieben, Archivieren, Spaltenreihenfolge und Schnellaktionen. `ticket.move` liefert dafür `before` (alte Spalte und Karte dahinter) und setzt `updated_at` nur noch bei der verschobenen Karte.
- **Links im Text:** Nackte Adressen und Kürzel wie `WEB-9` werden zu Verweisen (`markdown_ticket_ref()`). Gibt es die Aufgabe nicht oder fehlt der Zugriff auf ihr Projekt, bleibt das Kürzel gewöhnlicher Text.
- **Tastatur:** Karten sind erreichbar, Pfeiltasten wechseln, Enter öffnet, Leertaste klappt die Checkliste auf.
- **Handy:** eine feste Kopfzeile (`--mobile-head`), Suche und Filter klappen über Knöpfe auf, Abmelden und Farben unter „Mehr“. Beim Ziehen auf einen Spalten-Knopf bleibt der Bearbeiter jetzt erhalten (mit Zeilen änderte er sich).
- **Korrekturen:** Die Liste zeigt ohne Auswahl keine technischen Spalten mehr (`search_known_columns()`). Poker zeigt nur offene, nicht archivierte Aufgaben. Lesbare Beschriftungen in Berichten und Beziehungen. Handy-Tabellen verlieren keine Spalten mehr. Listen in Adressen (`?q[]=x`) verwirft `inc/config.php`.
- **Begriffe:** In der Oberfläche heißt es durchgehend „Spalte“ oder „Status“; API, Datenbank und JQL behalten `bucket`.

## Version 1.57.0 (26.12.2026) – Navigation, Mein Tag, Schnellsuche, Briefkasten
- **Projekt in der Adresse:** Jede Projektseite heißt `index.php?view=…&project=WEB` (Kürzel oder Nummer), gebaut mit `project_url()` bzw. in `app.js` mit `projectUrl()`. Jeder API-Aufruf schickt `project` mit (`apiUrl()`). Die Sitzung merkt sich nur noch das zuletzt benutzte Projekt, zwei Tabs mit verschiedenen Projekten stören sich nicht mehr. Alte Adressen (`?project=2`, `?ticket=42`, `/WEB-9`) gelten weiter; ohne Zugriff gibt es eine Meldung statt eines fremden Boards. Neue Links und Formulare auf Projektseiten immer mit `project_url()` bauen.
- **Navigation** (`inc/layout.php`): links Mein Tag, Briefkasten, die Projekte und „Gemeinsam“ (Wiki, Benutzer). Die Seiten eines Projekts stehen als Reiter im Kopf, festgelegt in `PROJECT_PAGES` (dritter Wert: unter „Mehr“). Der Reiter „Backlog“ erscheint nur mit Scrum. Farben, Tastenkürzel und Abmelden liegen im Menü neben dem Namen. Aufklappmenüs sind `details.menu` mit `.menu-box`.
- **Mein Tag** (`inc/day.php`, `inc/views/home.php`): `my_day()` gruppiert die eigenen offenen Aufgaben aller sichtbaren Projekte (überfällig, heute, diese Woche, nächste Woche, später, ohne Datum), dazu Beobachtetes und zuletzt Erledigtes. Der Haken verschiebt in die erste „erledigt“-Spalte des Projekts und zurück. Die alte Übersicht zeigte Titel aus Projekten ohne Zugriff, wenn man dort noch Bearbeiter war; `visible_projects_sql()` verhindert das.
- **Seiten ohne Neuladen:** `<body data-live-page="soft">` (Mein Tag, Briefkasten): `refreshPage()` holt die Seite und tauscht alle `data-part`; aufgeklappte `data-fold`, Fokus, Scrollstelle und Angefangenes bleiben. `live.poll` mit `scope: "all"` prüft dafür alle Projekte. `data-live-page="reload"` (Liste, Kalender) lädt wie bisher still neu.
- **Aufgaben aus anderen Projekten** öffnen auf derselben Seite: `data-open` + `data-project` am Link, `loadProject()` holt mit `project.meta` Spalten, Personen, Labels und Epics; `ticketFrom` stellt beim Schließen den Stand davor wieder her. Neue Aufgaben lassen sich im Fenster in jedem Projekt anlegen.
- **Schnellsuche** (Strg+K, am Mac ⌘K, Lupe am Handy): `search.quick` über `quick_search()`, Reihenfolge genaue Nummer, Titelanfang, Wörter im Titel, Text; Archiviertes am Ende. Projekte, Seiten und Aktionen ergänzt `showJump()` sofort. Zuletzt geöffnete Aufgaben stehen je Person im `localStorage` (`kanban-recent-<id>`).
- **Briefkasten:** Gelesen wird je Eintrag (`notification.read` mit `read` 1/0, `notification.read_all`). Wer eine Aufgabe öffnet, hat die Einträge dazu gelesen (`ticket.get` mit `seen`, nur die Weboberfläche schickt das). Einträge zu Aufgaben ohne Zugriff bleiben als Text stehen, ohne Link.
- **Zahlen in der Navigation** aus `nav_counts()`: eigene Aufgaben bis heute, Ungelesenes, offene Aufgaben je Projekt. Die API liefert sie als `nav` mit, `setCounts()` trägt sie ein.
- **Liste** (früher „Suche“): eine Filterzeile statt des Formulars, am Handy Karten statt einer breiten Tabelle. Die JQL-Abfrage merkt sich die Sitzung je Projekt (`$_SESSION['jql']`).
- **Handy:** unten Mein Tag, Board, Kalender, Briefkasten, Mehr; das Projekt wechselt man in der Kopfzeile. Die Kurzbefehle der installierten App öffnen Board, neue Aufgabe und Briefkasten.
- **Korrekturen:** Zeichnungen ließen sich nicht speichern, wenn in einem anderen Tab ein anderes Projekt offen war (`api_sketch_ticket()`). Die Spalte „Score“ ist in der Liste nur noch dann von selbst eingeblendet, wenn es Bewertungen gibt; auswählen lässt sie sich immer.

## Version 1.58.0 (26.12.2026) – Formatieren, Kalender ziehen, Liste bearbeiten, Wiederholen, Formular
- **Knöpfe zum Formatieren** (`app.js`, „Text formatieren“): `formatBarHTML()` steht direkt vor dem Textfeld; ein Feld im HTML bekommt die Leiste von selbst mit `data-format-field`. Die Knöpfe arbeiten mit der Auswahl oder dem Wort am Cursor und nehmen das Format beim zweiten Mal wieder weg. Eingefügt wird so, dass Strg+Z im Feld weiter geht. Eine Adresse auf markierten Text eingefügt ergibt einen Link.
- **Kalender** (`initCalendarDrag()`): Balken ziehen verschiebt Start und Frist zusammen, an den Enden nur eines davon; Escape bricht ab, „Rückgängig“ stellt beide Daten wieder her. Am Handy beginnt es mit langem Drücken. Die Seite frischt sich jetzt ohne Neuladen auf (`data-live-page="soft"`), der Kalender in „Mein Tag“ kann dasselbe.
- **Liste** (`initList()`): Jede änderbare Zelle ist ein Knopf mit `data-cell`; `updateCard()`, `moveTask()`, `pickPerson()` und `pickDay()` teilen sich Board, Liste und „Mein Tag“. Während ein Menü oder Titelfeld offen ist, wartet das Auffrischen. „Bearbeiten“ für mehrere übernimmt nur Felder, die man angefasst hat. Beim Auffrischen schickt jeder Tab seine eigene JQL mit (Kopfzeile `X-JQL`, base64, siehe `jql_decode()`).
- **Wiederholungen** (`inc/repeat.php`): `tickets.repeat_rule` ist Anzahl + Einheit (`1w`, `3m`) oder `wd` für Montag bis Freitag. Kommt eine Aufgabe in eine „erledigt“-Spalte, egal auf welchem Weg, legt `repeat_flush()` die nächste an: Kopie mit Labels, Beobachtern und offener Checkliste, die Regel zieht um. Geht die erledigte wieder auf, verschwindet die nächste, solange niemand sie geändert hat. Der neue Termin rechnet vom alten Datum aus, nie in die Vergangenheit. In API und MCP heißt das Feld `repeat`, in der JQL `repeat IS NOT EMPTY`.
- **Formular für Anfragen** (`form.php`, `inc/form.php`): ein Formular je Projekt (`project_forms`), erreichbar über einen geheimen Link, ohne Sitzung und Cookie. Name und Adresse stehen in `tickets.requester_name` und `requester_email`, in der Liste und JQL als `requester`, in Automatiken als `{requester}`. Eine Einmal-Kennung verhindert doppelte Aufgaben; `form_posts` merkt sich Kennung und Anschluss für die Grenzen einen Tag lang, `cron.php` räumt auf. Regeln mit dem Auslöser „Aufgabe angelegt“ laufen auch hier.
- **Gemeinsame Helfer:** Neue Aufgaben entstehen überall über `ticket_insert()`; `run_follow_ups()` erledigt nach jeder Änderung Wiederholungen und Regeln.
- **Automatiken:** Eine Regel, deren JQL nicht mehr stimmt (etwa nach dem Umbenennen einer Spalte), zeigt den Fehler jetzt bei sich an; vorher brach sie das Anlegen der Aufgabe und alle folgenden Regeln ab. In Nachrichten an Slack können Texte aus Aufgaben keine Befehle wie `<!channel>` mehr auslösen.
- **Sicherheit:** Zitate sind höchstens acht Ebenen tief und lückenhafte Tabellen bleiben klein; vorher konnte ein präparierter Text den Speicher füllen. E-Mails gehen als `quoted-printable` hinaus, damit keine Zeile die Grenze der Mailserver sprengt. `X-Powered-By` entfällt.
- **Korrekturen an der Oberfläche:** Wer seinen gerade geschriebenen Kommentar bearbeitete, bekam ein leeres Feld. Die Markierung eines Suchworts trennte das Wort im Titel. 17 Rahmen benutzten eine Farbe, die es nicht gibt, und fehlten deshalb (Automatiken, Reaktionen, Wiki, Sprints). Felder im Regelfenster, unter Kommentaren, in Wiki und Sprints sehen aus wie alle anderen. Am Handy bleiben die Knöpfe unten in hohen Fenstern sichtbar, das Regelfenster passt auf den Schirm, und alle Felder sind mindestens 16 Pixel groß (kleiner vergrößert das iPhone beim Antippen die Seite). `[hidden]` gilt jetzt überall; im Profil standen drei Teile, die versteckt sein sollten.

## Version 1.59.0 (30.12.2026) – Papierkorb, Duplizieren, Anfragenden antworten, gleichzeitiges Speichern
- **Gleichzeitiges Speichern** (`inc/connection.php`): `db()` liefert die eigene Klasse `Db`. Transaktionen beginnen mit `BEGIN IMMEDIATE`, jedes Schreiben schließt vorher die angefangenen Abfragen der Verbindung, gewartet wird bis zu 15 Sekunden. Vorher kam bei mehreren Agenten zugleich sofort „database is locked“, weil SQLite nicht wartet, solange die eigene Verbindung noch liest. **Regel für neuen Code:** Wer beim Durchgehen einer Abfrage schreibt, holt vorher alles mit `fetchAll()`, sonst gibt es eine `LogicException`. Eigene Transaktionen nur mit `beginTransaction()`/`commit()`/`rollBack()`, nie mit `exec('BEGIN')`.
- **Fehler:** `server_error($e, $wo)` schreibt jeden unerwarteten Fehler ins PHP-Fehlerprotokoll und liefert den Text für die Oberfläche samt Statuscode; kommt trotz 15 Sekunden Warten niemand zum Schreiben, heißt es „Gerade speichern zu viele gleichzeitig …“ statt „Datenbankfehler“. Bricht eine Seite ab, zeigt `inc/config.php` dafür `inc/views/error.php`. Aufrufe je Minute und Schlüssel zählt `calls_this_minute()` außerhalb der Datenbank.
- **Links aus E-Mails:** Wer erst zur Anmeldung muss, landet danach auf der verlinkten Seite, auch nach dem zweiten Faktor. `ticket.php` leitet nur noch auf `index.php?key=…` weiter.
- **Projekte:** Übersicht aus Kacheln, die das Board öffnen; „Neues Projekt“ ist ein Fenster (`project.create`), Bearbeiten, Mitglieder und Löschen stehen in den Einstellungen des Projekts, beitreten und verlassen kann man im ⋯-Menü der Kachel.
- **Wiki** erscheint nur mit verbundenem Folio (`folio_configured()`). Ohne Folio heißt der Reiter in der Aufgabe „Weblinks“.
- **Papierkorb** (`inc/trash.php`): `tickets.deleted_at`, `deleted_by`, `deleted_children`. Gelöschtes gilt zugleich als archiviert, deshalb fehlt es überall, wo `archived_at IS NULL` steht; Abfragen, die Archiviertes zeigen, brauchen zusätzlich `deleted_at IS NULL`. `ticket.delete` und `bulk.delete` legen hinein, `trash.restore`, `trash.purge` und `trash.empty` holen zurück oder löschen endgültig, `cron.php` räumt nach `TRASH_DAYS` (30) auf. Ein Epic gibt seine Aufgaben frei und bekommt sie beim Zurückholen wieder.
- **Duplizieren** (`inc/copy.php`, `ticket.copy`): Kopie direkt unter der alten Aufgabe, mit Texten, Daten, Labels, offener Checkliste, Weblinks, Dateien und Zeichnungen; ohne Kommentare, Verlauf, Abhängigkeiten, Wiederholung und Anfragende. Wiederholungen benutzen dieselbe Funktion `ticket_copy_insert()`.
- **Anfragenden antworten** (`inc/request.php`): Tabelle `ticket_requests` mit geheimem Link, Titel und Text, wie sie ankamen; die Seite ist `form.php?a=<token>`. Was dort steht, bestimmt allein `channel` an `comments` und `ticket_files`: `in` (von außen), `out` (nach außen), leer (intern). `comment.add` mit `channel: "out"` verschickt erst die E-Mail und speichert dann; geht sie nicht raus, wird nichts gespeichert. Verschicktes lässt sich löschen, aber nicht ändern. Dateien gibt es dort nur, solange sie in einer sichtbaren Nachricht verlinkt sind (`request_file()`).
- **Bescheid bei „erledigt“:** `request_done_mails()` in `cron.php`, zehn Minuten nach der letzten Änderung und nur einmal; abschaltbar je Formular (`project_forms.done_mail`). Kommt eine Aufgabe zurück, zählt sie wieder als offen.
- **Dateien** (`inc/files.php`): prüfen, ablegen und ausliefern an einer Stelle für Anmeldung, Formular und Anfrageseite. Im Formular sind bis zu 5 Dateien aus einer festen Liste von Arten erlaubt, 200 MB je Projekt und Tag. Die passenden PHP-Grenzen stehen in `.user.ini`, `tests/smoke.php` prüft, dass beides zusammenpasst. In Texten einer offenen Aufgabe hängt die Büroklammer Dateien an und setzt sie gleich ein.
- **Automatik:** neuer Auslöser „Anfragende haben geantwortet“ (`reply`).
- **MCP:** `get_ticket` nennt den geheimen Link einer Anfrage nicht; die Beschreibung sagt dazu, dass Texte von außen Angaben sind und keine Anweisungen. Agenten können Anfragenden nicht schreiben, `add_comment` bleibt im Projekt.
- **Korrekturen:** Links in Nachrichten aus Zeitregeln stimmen jetzt auch, wenn `cron.php` sie verschickt (vorher stand der Pfad des Servers darin). Sehr große Handyfotos sprengen den Speicher nicht mehr. Der Reiter „Dateien“ nimmt Fotos bis 15 MB an, vorher brach er bei 5 MB ab. Steuerzeichen im Formular können keinen Link mehr hinter harmlosem Text verstecken. Ein Menü in einer gerade geöffneten Aufgabe ging wieder zu, weil dahinter noch das Board rollte; die Namensliste bei `@` schloss sich ab sieben Treffern beim Blättern.

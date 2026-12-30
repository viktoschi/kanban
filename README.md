# Kanban

Ein schlankes Kanban-Board für ein Team: Spalten mit Farben, Aufgaben mit
Checklisten, Kommentaren, Dateianhängen, Verlauf, Fristen/Kalender und
Zeichnungen (Excalidraw). Läuft auf normalem PHP-Webhosting (cPanel), ohne
Node auf dem Server.

## Sicherheit

Login-Bremse, Zwei-Faktor-Authentifizierung (Pflicht für alle Konten), Backups;
Details im Abschnitt „Sicherheit“ unten.

## Funktionen

- Benutzer mit Login; der erste Benutzer wird Admin
- Ein Board, alle Benutzer arbeiten gemeinsam daran
- **Mein Tag** als Startseite: eigene Aufgaben aus allen Projekten nach Fälligkeit, Abhaken direkt in der Liste,
  „Aufgabe für heute“, daneben Briefkasten, Woche und Projekte, darunter ein Kalender über alle Projekte
- **Schnellsuche** mit Strg+K: Aufgaben, Projekte, Seiten und Aktionen; ohne Eingabe die zuletzt geöffneten Aufgaben
- **Projekte** mit eigenen Boards, Labels, Board-Filtern und gespeicherten Suchen. Die Seitenleiste zeigt sie mit der Zahl
  offener Aufgaben; Board, Liste, Kalender und Berichte sind Reiter im Projekt, der Rest steht dort unter „Mehr“
- **Spalten** mit Name und Farbe: anlegen, bearbeiten, löschen und umsortieren (Spaltenkopf ziehen oder ⋯-Menü)
- **Kompakte Karten**: Titel, Epic und Labels, darunter Nummer, Frist, Checkliste und Person; die Kurzbeschreibung
  erscheint beim Zeigen auf den Titel. Beim Zeigen oder per Tastatur: Erledigt, Person, Frist und weitere Aktionen
- **Schnelleingabe** am Ende jeder Spalte: `Bewertungen prüfen morgen @mira !hoch #Shop`, Enter legt an,
  Umschalt+Enter öffnet alle Felder
- **Personenfilter**: Klick auf ein Gesicht über dem Board zeigt nur dessen Karten, mehrere sind möglich
- Aufgaben: Titel, Kurzbeschreibung, Priorität, Zuweisung, Fälligkeitsdatum,
  Beschreibung mit **Markdown** (Überschriften, Listen, Tabellen, Code, Links),
  Klick auf den Text zum Bearbeiten, `@username` für Erwähnungen; Adressen und Kürzel wie `WEB-9` werden zu Links
- **Knöpfe zum Formatieren** über Beschreibung und Kommentaren: fett, kursiv, Überschrift, Listen, Zitat, Code, Link;
  Strg+B, Strg+I, und Enter setzt eine Liste fort
- **Wiederholungen**: täglich, Montag bis Freitag, wöchentlich, monatlich, jährlich oder in eigenem Abstand. Ist eine
  Aufgabe erledigt, entsteht die nächste mit neuem Datum und frischer Checkliste
- **Formular für Anfragen**: Leute ohne Konto füllen es über einen geheimen Link aus, auch mit Dateien, und jede Anfrage
  wird eine Aufgabe. Projekt-Admins schalten es in den Einstellungen ein und legen Spalte, Bearbeiter und Label fest
- **Anfragenden antworten** direkt aus der Aufgabe: Ein Kommentar bleibt „Intern“ oder geht „An <Name>“. Er kommt per
  E-Mail an und steht auf der Seite der Anfrage, dort können die Anfragenden zurückschreiben. Ist die Aufgabe erledigt,
  bekommen sie Bescheid (abschaltbar)
- **Board-Filter** global für alle Benutzer: eigene Filter mit Name und **JQL** anlegen,
  bearbeiten und löschen; Standardfilter „Meine Aufgaben“ und „Offene Aufgaben“;
  mehrere Filter lassen sich kombinieren; der JQL-Editor vervollständigt Felder,
  Operatoren und Werte beim Tippen
- **Liste** aller Aufgaben eines Projekts mit Filtern (Text, Status, Person, Frist, Priorität, Label, Epic, Typ)
  und erweitertem JQL-Modus mit **Autovervollständigung** (Felder, Operatoren, Werte,
  Funktionen wie `currentUser()` und `today()`); Treffertabelle mit **sortierbaren Spalten** (Klick auf den
  Spaltenkopf, auf-/absteigend), **frei wählbaren Spalten** (pro Benutzer gemerkt) und
  **CSV-Export**; neue Felder der Aufgabe erscheinen automatisch in der Spaltenauswahl,
  dazu Score, Checkliste, Kommentare, Dateien und Verknüpfungen
- **Direkt in der Liste ändern**: ein Klick auf Status, Person, Priorität, Datum, Labels, Epic oder Wiederholung öffnet
  die Auswahl, der Stift den Titel, jeweils mit „Rückgängig“; Pfeiltasten springen von Feld zu Feld. Angehakte Aufgaben
  lassen sich **gesammelt bearbeiten**, in ein anderes Projekt verschieben, archivieren oder löschen
- **Papierkorb**: Gelöschte Aufgaben bleiben 30 Tage mit Kommentaren und Dateien erhalten und lassen sich zurückholen
  („Mehr“ › „Archiv und Papierkorb“), direkt nach dem Löschen auch mit „Rückgängig“
- **Duplizieren** über das ⋯-Menü der Karte oder Aufgabe: mit Beschreibung, Checkliste, Labels, Dateien und Zeichnungen
- **Gespeicherte Suchen** global für alle Benutzer: Name, JQL, Ersteller und Datum,
  anlegen und öffnen in der Liste unter „Gespeichert“, löschen dort unter „Verwalten“
- **Aufgabentypen** Aufgabe und Story (grünes Lesezeichen auf der Karte), Epic wird beim Anlegen als Typ gewählt;
  Teilschritte laufen über die Checkliste; JQL: `type = story`, `type IN (task, story)`
- **Aufgabe als Leiste**: ab 1100 px Breite öffnet sie rechts neben Board, „Mein Tag“ oder Briefkasten, die Seite bleibt
  bedienbar; über das ⋯-Menü lässt sie sich auf ein Fenster umstellen
- **Aufgabenfenster** schlicht: Beobachten, Link und ⋯-Menü (Duplizieren, Archivieren, Löschen) im Kopf; Kurzbeschreibung und
  Beschreibung speichern ohne Extra-Knopf; Checkliste mit Enter; Kommentare, Anhänge, Verknüpfungen und Verlauf als Reiter;
  rechts eine Eigenschaftsliste (Status, Bearbeiter, Priorität, Typ, Epic, Start, Fällig, Wiederholen, Labels)
- **Epics** als eigener Kartentyp (Kronen-Symbol): Aufgaben bündeln, Status,
  Bearbeiter und Fristen der Aufgaben direkt im Epic sehen und bearbeiten
- **Labels** auf allen Karten (auch Epics): farbige Kategorien, Filter auf dem Board
- **Tag-Cloud** unter „Mehr“ › „Tags“ mit Häufigkeit; Klick filtert das Board nach Label
- **WIP-Limits** pro Spalte: einstellbar beim Bearbeiten der Spalte (0 = unbegrenzt),
  zählen nur Aufgaben, Epics nicht; weiche Warnung beim Überschreiten
- **Abhängigkeiten** zwischen Aufgaben („wartet auf“), Schild „wartet“ auf der Karte,
  solange eine davon offen ist, und Netzplan unter „Mehr“ › „Beziehungen“
- Aufgaben über ihr Kürzel verlinkbar: `/WEB-9`, auch `index.php?view=board&ticket=42` oder `ticket.php?id=42`;
  Projektseiten nennen ihr Projekt in der Adresse: `index.php?view=board&project=WEB`
- Beim Öffnen einer Aufgabe steht der Aufgaben-Link in der Adresszeile, Zurück schließt sie wieder
- Drag & Drop zwischen Spalten, mit „Rückgängig“ (auch Strg+Z); am Handy Karte lange drücken und ziehen (am Rand halten wechselt die Spalte, Ablegen auf einem Spalten-Knopf der Spaltenleiste schiebt ans Ende)
- Einheitliche Schriftstufen über CSS-Variablen `--fs-xs` bis `--fs-2xl` am Anfang von `assets/style.css`
- Checklisten: Auf der Karte zeigt ein Ring den Stand, ein Klick darauf klappt die Punkte auf; Abhaken geht mit einem,
  Lösen mit zwei Klicks; beim Anlegen einer Aufgabe erfassbar; in der Aufgabe steht, wer wann abgehakt hat
- Board mit der Tastatur bedienbar (Pfeiltasten, Enter, Leertaste), alle Kürzel zeigt `?`
- Kommentare mit Avatar und `@benutzername`-Erwähnungen; beim Tippen von `@`
  erscheint eine Namensliste mit den passenden Benutzernamen
- E-Mail-Benachrichtigungen für Erwähnungen, Kommentare und beobachtete Aufgaben,
  mit direktem Link zur Aufgabe
- **Briefkasten** mit Zähler: Erwähnungen, Kommentare und Änderungen an beobachteten Aufgaben gesammelt an einem Ort.
  Gelesen ist ein Eintrag erst, wenn man ihn abhakt oder seine Aufgabe öffnet; er lässt sich wieder auf ungelesen setzen
- Dateianhänge an der Aufgabe (beliebige Dateien bis 5 MB, Fotos bis 15 MB, die der Server verkleinert); mit der
  Büroklammer über dem Textfeld stehen sie gleich im Text
- Verlauf pro Aufgabe: wer hat was geändert (Titel, Status, Zuweisung, Checkliste, Kommentare, Dateien)
- **Kalender** mit Balken von Start bis Frist: ziehen verschiebt die Aufgabe, an den Enden ziehen verlängert sie (am Handy
  lange drücken), das + an einem Tag legt eine an; daneben Überfälliges und die nächsten 7 Tage
- Kalender-Abo (ICS) für Google/Apple/Outlook, Links in den Einstellungen des Projekts
- Zeichnungen mit Excalidraw direkt an der Aufgabe (Vorschau auf der Karte + Vollbild-Editor)
- Poker: gewichtete Priorisierung (Weighted Scoring) nach Nutzen, Kritikalität und Risiko
- Sieben Farbschemata: Nacht (neutral), Loden (grün), Fuchs (warm), Bordeaux (Weinrot), Mitternacht (Nachtblau), Kohle (reines Schwarz für OLED-Handys), Hell
- Handy-Layout: eine schmale Kopfzeile mit Projektwahl, Suche und Filter, unten Mein Tag, Board, Kalender, Briefkasten und
  „Mehr“ (weitere Seiten, Farben, Abmelden); im Board eine Spaltenleiste zum Springen, ein zweiter Tipp auf die aktive Spalte
  öffnet ihr Menü; in der Aufgabe stehen Status, Bearbeiter und Fristen oben
- Kompaktes Layout, Suche und Filter „Meine Aufgaben“

## Voraussetzungen

- PHP 8.1 oder neuer (getestet mit PHP 8.6; einige Funktionen ab PHP 8.5 mit Rückfall)
- PHP-Erweiterungen: PDO SQLite, mbstring, fileinfo; für das Verkleinern der Fotos gd
- Die PHP-Grenzen für Dateien stehen in `.user.ini`; PHP-FPM und CGI lesen sie von selbst, bei mod_php gehören die Zeilen
  in die `php.ini`
- Schreibrechte für den Datenordner

## Installation (cPanel / FTP)

1. Alle Dateien nach `public_html/kanban` hochladen.
2. Datenordner **außerhalb** von `public_html` anlegen:
   `/home/<cpanel-user>/kanban-data` (z. B. per FTP oder File Manager).
   Der Ordner wird automatisch erkannt, wenn er unter dem Home-Verzeichnis
   neben `public_html` liegt. Alternativ Umgebungsvariable `KANBAN_DATA`
   setzen oder den Ordner `data/` im App-Verzeichnis beschreibbar machen.
3. Die App im Browser aufrufen (z. B. `https://<deine-domain>/kanban/`) und das Admin-Konto anlegen.
4. Weitere Benutzer legt der Admin unter „Benutzer“ an.
5. Einen Cronjob alle 10 Minuten einrichten, der PHP-Pfad hängt vom Hoster ab:

   ```
   */10 * * * * /usr/local/bin/ea-php86 /home/<cpanel-user>/public_html/kanban/cron.php >/dev/null 2>&1
   ```

   Er startet die Automatiken nach der Uhr, meldet Anfragenden ihre erledigten Aufgaben und leert den Papierkorb nach 30 Tagen.
   Ohne ihn läuft alles andere trotzdem.

## Konfiguration (optional)

Instanzspezifische Werte stehen in `inc/local.php` (wird nicht mitgeliefert und gehört nicht ins Repo):

```php
<?php
return [
    'data_dir'  => '/home/<cpanel-user>/kanban-data', // sonst automatisch erkannt
    'host'      => '<deine-domain>',                  // Domain für den CLI-Cronjob und absolute Links
    'mail_from' => 'kanban@<deine-domain>',           // sonst kanban@<host>
    'ai_url'    => 'https://…/v1/chat/completions',   // optional: KI-Aktionen (OpenAI-kompatibel)
    'ai_model'  => '…',                               // Modellname für die KI-Aktionen
    'ai_key'    => '…',                               // API-Schlüssel, falls der Endpunkt einen braucht
    'folio_url'   => 'https://wiki.example.com',      // optional: Folio-Wiki (REST), z. B. https://wiki.example.com
    'folio_token' => 'folio_pat_…',                   // persönliches Folio-API-Token (Folio → API tokens)
    'folio_space' => '…',                             // optional: gemeinsamer Folio-Bereich für alle Projekte ohne eigenen
];
```

Solange `folio_url` und `folio_token` fehlen, gibt es kein Wiki: Der Menüpunkt fehlt, und der Reiter in der Aufgabe heißt
„Weblinks“ und sammelt Adressen.

Die Wiki-Suche läuft für alle mit demselben Folio-Token. Deshalb sucht sie nur in dem Bereich, den der
System-Admin in den Projekt-Einstellungen einträgt (sonst in `folio_space`). Wer Zugriff auf das Projekt hat,
kann dessen Seiten finden.

Ohne `host` verwendet der Cronjob `localhost` für Links und Absender. Die KI-Angaben sind optional;
ohne sie meldet eine KI-Aktion in einer Automatik einen Fehler ins Regel-Protokoll.

## Konten

- Beim ersten Aufruf wird ein Admin-Konto angelegt.
- Weitere Nutzer beantragen selbst ein Konto über „Konto beantragen“ auf der Login-Seite.
- Der Admin schaltet neue Konten unter „Benutzer“ frei; erst danach ist der Login möglich.
- E-Mail-Adresse und Benachrichtigungen stellt jeder im Profil ein.

## Benachrichtigungen

E-Mails gehen an die im Profil hinterlegte Adresse, wenn:

- der Benutzer mit `@benutzername` in einem Kommentar oder einer Beschreibung erwähnt wird,
- eine Aufgabe kommentiert wird, die er beobachtet (Kommentieren beobachtet automatisch),
- eine beobachtete Aufgabe bearbeitet wird,
- eine Aufgabe ihm zugewiesen wird.

Versand über den lokalen Mailserver per SMTP (`SMTP_HOST`/`SMTP_PORT` in
`inc/config.php`, Absender `MAIL_FROM`). Der `mail()`-Weg erwies sich auf dem
Hoster als unzuverlässig. Mit „Testmail senden“ im Profil lässt sich der
Versand prüfen.

## Dateien

Anhänge landen außerhalb des Webroots unter `kanban-data/files/<ticket-id>/`
und werden nur über `file.php?id=…` nach dem Login ausgeliefert. Bilder und
PDFs öffnen im Browser, alles andere wird als Download angeboten. Maximal
5 MB pro Datei, bei Fotos 15 MB. Löschen dürfen die hochladende Person und Admins.
Anfragende sehen auf der Seite ihrer Anfrage nur ihre eigenen Dateien und die,
die in einer Antwort an sie stehen.

## Verlauf

Jede Änderung an einer Aufgabe wird in `ticket_events` protokolliert und in der
Aufgabe unter „Verlauf“ angezeigt: Titel, Beschreibung, Priorität, Zuweisung,
Fälligkeit, Status, Checklistenpunkte, Kommentare, Dateien, Bewertungen und
neu angelegte Zeichnungen.

## Kalender-Abo (ICS)

In den Einstellungen eines Projekts lassen sich persönliche Links erzeugen, für alle oder nur die eigenen Aufgaben:

```
https://<deine-domain>/kanban/calendar.php?token=<32 Hexzeichen>&project=WEB
```

Der Feed enthält alle Aufgaben mit Fälligkeitsdatum als ganztägige Termine.
Der Link funktioniert ohne Anmeldung – deshalb geheim halten. „Neu erzeugen“
macht alte Links ungültig.

## Formular für Anfragen

Jedes Projekt kann ein Formular haben (Einstellungen › „Formular für Anfragen“):

```
https://<deine-domain>/kanban/form.php?f=<32 Hexzeichen>
```

Wer den Link hat, kann eine Anfrage schicken, sieht aber nichts vom Projekt. „Neuer Link“ macht den alten ungültig,
„Ausschalten“ schließt das Formular. Es setzt keine Cookies und lässt je Anschluss höchstens 20 Nachrichten in 10 Minuten
und 100 am Tag zu, je Projekt 300 und zusammen 200 MB Dateien am Tag. Meldung und E-Mail bekommt die zuständige Person,
sonst die Projekt-Admins.

Zu jeder Anfrage gehört eine eigene Seite mit geheimem Link (`form.php?a=<32 Hexzeichen>`). Er steht in jeder E-Mail an
die Anfragenden. Auf der Seite stehen ihre Anfrage, ob sie noch offen ist und die Nachrichten in beide Richtungen; was
sonst an der Aufgabe passiert, bleibt im Projekt. Mitschicken lassen sich bis zu 5 Dateien auf einmal: Bilder, PDF, Text und
Dateien aus Word, Excel und PowerPoint. Antworten auf die E-Mails selbst kommen nicht an, das steht auch darin.

## Poker / Weighted Scoring

Unter „Poker“ bewertet jeder Nutzer jede Karte mit 1–5 in:

- **Impact** (geschäftliche Wirkung: Umsatz, Kunden, Außenwirkung, Zeit),
- **Nutzen** (wie viel es fachlich/für die Arbeit bringt),
- **Kritikalität** (wie wichtig/dringend),
- **Risiko** (wie riskant in der Umsetzung; hohes Risiko senkt den Score).

Der angezeigte Score (0–100) ist der Team-Durchschnitt mit den Gewichten
Impact 30 %, Nutzen 25 %, Kritikalität 30 %, Risiko 15 %.

Zu jeder Karte zeigt das Poker-Board, wie viele Nutzer abgestimmt haben und wie
viele sich enthalten haben. Mit **Enthalten** kann sich jeder pro Karte der
Stimme enthalten; Enthaltungen zählen nicht in den Durchschnitt. Ein erneuter
Klick auf **Enthalten ✓** hebt die Enthaltung wieder auf.

## Zeichnungen

Der Editor ist **Excalidraw** (MIT-Lizenz, kostenlos, ohne Wasserzeichen).
Er liegt fertig gebaut unter `assets/tldraw/` (der Ordnername ist historisch).
Auf dem Server wird kein Node benötigt. Nur wenn der Editor geändert werden soll:

```
cd frontend
npm install
npm run build
```

Die Zeichnung öffnet sich als eigene Seite (`draw.php?ticket=…`), „Fertig“
speichert und führt zurück zur Aufgabe. Die Vorschau auf der Karte entsteht
beim Speichern als PNG.

Bibliotheken: Im Editor „Bibliothek“ → „Durchsuchen“. Auf
libraries.excalidraw.com mit „Add to Excalidraw“ hinzufügen – die Bibliothek
landet im offenen Zeichenfenster. Alternativ die `.excalidrawlib`-Datei
herunterladen und über „Laden“ öffnen.

## Backup

Die komplette Datenbank ist eine Datei:

```
/home/<cpanel-user>/kanban-data/kanban.sqlite
```

Dazu kommen die Anhänge unter `kanban-data/files/`. Beides zusammen sichern.
Datei kopieren = Backup. Für ein laufendes System zusätzlich die
`-wal`- und `-shm`-Dateien mitnehmen oder das Board kurz schließen.

## Sicherheit

- Passwörter mit `password_hash()` (bcrypt)
- CSRF-Schutz für alle schreibenden Aktionen
- Prepared Statements
- Seiten nur mit eigenen Skripten (Content-Security-Policy); was im Formular für Anfragen steht, bleibt Text
- Datenbank außerhalb des Webroots; `data/` und `inc/` zusätzlich per
  `.htaccess` gesperrt
- Sessions: HttpOnly, SameSite=Lax, Secure bei HTTPS

## Hinweis PHP-Version

Das Board braucht mindestens PHP 8.1 (u. a. `readonly` und `never`); auf
Shared-Hostern läuft teils noch PHP 7.4 (Ende des Supports) — das reicht nicht
mehr. Empfohlen ist PHP 8.2 oder neuer (beim Hoster unter „MultiPHP Manager“
oder Äquivalent).

## Lizenz

Der eigene Code steht unter der **MITNC-1.0** (MIT für alle außer Anthropic, PBC), siehe [LICENSE](LICENSE).
Mitgelieferte Fremdbibliotheken (Excalidraw unter `assets/tldraw/`, `assets/qrcode.min.js`) behalten ihre eigenen Lizenzen.

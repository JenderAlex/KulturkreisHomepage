# Kulturkreis Bösel | Saterland | Friesoythe

Eine statische Website ohne Backend oder zusätzliche Build-Abhängigkeiten. Im Repository waren zunächst keine Seiten, Veranstaltungsdaten oder Vereins-/Kontaktdaten vorhanden; bis zur Ergänzung durch den Betreiber zeigt die Website deshalb keine erfundenen Inhalte an. Die Referenzwebsite war während der Umsetzung nicht abrufbar.

## Lokal starten

Voraussetzung ist Python 3 oder ein anderer einfacher HTTP-Server. Im Projektverzeichnis:

```sh
python3 -m http.server 8000
```

Anschließend <http://localhost:8000> öffnen. Ein HTTP-Server ist erforderlich, damit der Browser `events.json` laden kann.

## Veranstaltungen und EVENTIM.Light

Veranstaltungen zentral in [`events.json`](events.json) als JSON-Array pflegen. Vergangene Veranstaltungen werden ab dem Folgetag automatisch ausgeblendet (deutsche Zeit) und die Liste wird nach Datum sortiert; alte Einträge müssen also nicht gelöscht werden. Unterstützte Felder:

| Feld | Zweck |
| --- | --- |
| `title` | Titel |
| `date` | Datum im ISO-Format `YYYY-MM-DD` |
| `time` | Uhrzeit, z. B. `20:00` |
| `venue` | Veranstaltungsort |
| `description` | Beschreibung |
| `image` | Relativer Bildpfad innerhalb dieses Repositories |
| `imageAlt` | Optionaler Alternativtext zum Bild |
| `category` | Optionale Kategorie |
| `ticketUrl` | Verifizierte HTTPS-URL zum EVENTIM.Light-Shop oder zum konkreten Event |
| `presalePrice` | Optionaler Vorverkaufspreis in Euro, als Zahl (z. B. `15` oder `12.5`, wird als „15,00 €“ angezeigt) oder als Text (z. B. `"ermäßigt 10 €"`) |
| `boxOfficePrice` | Optionaler Preis an der Abendkasse, gleiches Format wie `presalePrice`. Leere oder fehlende Preise werden nicht angezeigt |
| `status` | Optionaler, manuell gepflegter Hinweis, z. B. zum Vorverkauf oder „Abgesagt“ |
| `soldOut` | `true` kennzeichnet die Veranstaltung als ausverkauft: rotes „Ausverkauft“-Banner, Preise und Ticketbutton werden ausgeblendet |
| `soldOutNote` | Optionaler Text bei ausverkauften Veranstaltungen, z. B. „Restkarten eventuell an der Abendkasse“ |

Beispiel für einen **zu ersetzenden Datensatz** (keine echten Veranstaltungsdaten oder Ticketadresse):

```json
[
  {
    "title": "Veranstaltungstitel ergänzen",
    "date": "JJJJ-MM-TT",
    "time": "Uhrzeit ergänzen",
    "venue": "Veranstaltungsort ergänzen",
    "description": "Beschreibung ergänzen",
    "image": "",
    "category": "",
    "presalePrice": "",
    "boxOfficePrice": "",
    "ticketUrl": "",
    "status": ""
  }
]
```

Vor der Veröffentlichung alle Beispieldaten durch bestätigte Informationen ersetzen. Ohne `ticketUrl` wird kein Ticketbutton angezeigt; es wird keine EVENTIM.Light-URL erfunden. Die Website bindet weder EVENTIM-Skripte noch iFrames ein. Der Ticketkauf, die Zahlungsabwicklung und die Ticketausstellung verbleiben beim externen Anbieter. Ein accountbezogener Einbettungscode oder API-Zugang wurde nicht bereitgestellt; beides wird daher nicht vorausgesetzt.

## GitHub Pages veröffentlichen

Der Workflow [`.github/workflows/pages.yml`](.github/workflows/pages.yml) veröffentlicht die Dateien aus dem Repository-Root direkt über GitHub Pages. Es gibt keinen Build-Schritt. Nach dem Push auf `main` (oder einem manuellen Workflow-Start):

1. Repository-Einstellungen → **Pages** öffnen und als Quelle **GitHub Actions** auswählen.
2. Im Actions-Tab den Workflow **Deploy to GitHub Pages** prüfen.
3. Die bereitgestellte `github.io`-Adresse im Pages-Bereich öffnen.

Bei einem anderen Standardbranch den Push-Filter in `pages.yml` anpassen. Alle Asset- und Datenpfade sind relativ gehalten, damit sie sowohl an der Domainwurzel als auch unter einer GitHub-Pages-Projektadresse funktionieren. Die Website hat keine Unterseiten-Routen und benötigt daher keine Rewrite-Regeln.

## STRATO-Domain und HTTPS

Eine konkrete Domain ist nicht angegeben; daher ist keine `CNAME`-Datei mit erfundenem oder beispielhaftem Domainnamen enthalten.

1. Zuerst die Domain in den GitHub-Kontoeinstellungen verifizieren, um eine mögliche Domainübernahme zu verhindern.
2. Im Repository unter **Settings → Pages → Custom domain** die echte gewünschte Domain (z. B. `www.<ihre-domain>`) eintragen und speichern, **bevor** DNS-Einträge gesetzt werden. Bei einer Projektseite wird die Domain hier am Repository konfiguriert, nicht als Projektpfad.
3. Unter STRATO in den DNS-Einstellungen für `www` einen **CNAME** auf `jenderalex.github.io` setzen. Für die Domain ohne `www` (Apex/root, meist Host `@`) je einen **A-Record** auf `185.199.108.153`, `185.199.109.153`, `185.199.110.153` und `185.199.111.153` setzen. Optional kann IPv6 mit den vier GitHub-**AAAA-Records** eingerichtet werden (siehe offizielle Anleitung). Standard- oder widersprüchliche Apex-Einträge entfernen; keine Wildcard-DNS-Einträge verwenden.
4. DNS kann bis zu 24 Stunden zur Verteilung benötigen. Nach erfolgreicher DNS-Prüfung **Enforce HTTPS** aktivieren; GitHub kann bis zu 24 Stunden für das Zertifikat benötigen.
5. Falls die Domain geändert wird, GitHub Pages die Domainzuordnung aktualisieren lassen. Bei diesem Actions-Deployment wird keine `CNAME`-Datei erzeugt oder benötigt; GitHub verwaltet die Domain über die Repository-Einstellungen.

Offizielle Details: [GitHub Pages: custom domains](https://docs.github.com/en/pages/configuring-a-custom-domain-for-your-github-pages-site) und [STRATO: DNS-Einstellungen](https://www.strato.de/faq/domains/).

## Vor dem Livegang

- Reale Vereins-, Kontakt- und Veranstaltungsinformationen ergänzen; sie sind im Repository nicht vorhanden.
- Verifizierte EVENTIM.Light-Shop- oder Event-URLs sowie rechtmäßig verwendbare Bilder eintragen.
- Die endgültige Domain in GitHub Pages einrichten und die STRATO-DNS-Ziele anhand der GitHub-Anleitung kontrollieren.
- Rechtliche Angaben wie Impressum und Datenschutzhinweise prüfen und bereitstellen.

## Mitgliedsunterlagen und Spenden-GiroCode

Die PDFs in `dokumente/` (Beitrittserklärung mit SEPA-Lastschriftmandat) und der
QR-Code `images/girocode-spende.svg` werden mit `tools/build_member_docs.py`
erzeugt. Vereinsangaben (z. B. Gläubiger-ID, Beiträge, Spendenkonto) stehen oben
im Skript. Nach einer Änderung neu erzeugen mit:

    pip install reportlab
    python3 tools/build_member_docs.py

## Formulare (Kontakt und Mitgliedsantrag) über Strato

Die Website selbst liegt bei GitHub Pages. Die beiden Formulare schicken ihre
Daten an ein kleines PHP-Skript auf dem Strato-Webspace
(`https://kulturkreis-friesoythe.de/send.php`). Das Skript leitet die
Angaben per E-Mail an das Vereinspostfach weiter und speichert nichts.
Die Dateien dafür liegen in [`server/formular/`](server/formular/). Sie werden
**nicht** auf GitHub Pages veröffentlicht, sondern einmalig bei Strato hochgeladen.

### Einrichtung bei Strato (einmalig)

1. **Postfach anlegen:** Im Strato-Kundenbereich unter *E-Mail* das Postfach
   anlegen, an das die Formulare gehen sollen, z. B. `info@kulturkreis-fbs.de`.
2. **Adressen prüfen:** In `server/formular/config.php` `sender` und
   `recipients` auf diese Adresse(n) setzen. Der Absender muss eine Adresse
   der eigenen Domain im Strato-Paket sein.
3. **Domain zuordnen:** Unter *Domains → Domainverwaltung* die Domain
   `kulturkreis-friesoythe.de` auf den Ordner `/formular` des Webspace zeigen
   lassen (eine bisherige Weiterleitung entfernen). **Nicht**
   `kulturkreis-fbs.de` oder `www` ändern – die zeigen weiter auf GitHub.
   Die `.htaccess` leitet alle Aufrufe außer `send.php` auf
   `www.kulturkreis-fbs.de` weiter, alte Links auf Unterseiten bleiben erhalten.
4. **SSL aktivieren:** Unter *SSL verwalten* das inklusive SSL-Zertifikat der
   Domain `kulturkreis-friesoythe.de` zuweisen. Ohne HTTPS blockieren Browser
   das Absenden. (Subdomains wie `formular.…` deckt das inklusive Zertifikat
   nicht ab, deshalb wird eine eigene Domain verwendet.)
5. **Dateien hochladen:** Den Inhalt von `server/formular/` (`send.php`,
   `config.php`, `index.php`, `.htaccess`) per SFTP oder mit dem
   Strato-Dateimanager in den Ordner `/formular` laden.
6. **PHP-Version:** Im Strato-Kundenbereich PHP 8.1 oder neuer einstellen.
7. **Testen:** `https://kulturkreis-friesoythe.de/kontakt.html` aufrufen – es
   muss auf `https://www.kulturkreis-fbs.de/kontakt.html` weiterleiten.
   Dann auf der Website je einmal das Kontaktformular und den
   Mitgliedsantrag absenden. Es muss die Danke-Seite erscheinen und die
   E-Mail im Postfach ankommen. Mit „Antworten“ schreibt man direkt an die
   Person, die das Formular ausgefüllt hat.

### Eingangsbestätigung

Wer ein Formular abschickt, bekommt automatisch eine Bestätigung an die
angegebene E-Mail-Adresse (abschaltbar mit `send_confirmation` in `config.php`):

- **Kontaktformular:** kurzer Dank, ohne den Text der Nachricht – so kann das
  Formular nicht missbraucht werden, um Werbung an fremde Adressen zu schicken.
- **Mitgliedsantrag:** Zusammenfassung der Angaben; bei SEPA-Lastschrift eine
  Kopie des Mandats mit gekürzter IBAN, bei Überweisung die Vereins-Bankverbindung.

Antworten auf die Bestätigung gehen an `info@kulturkreis-fbs.de`.

### Spam-Schutz

- Ein für Menschen unsichtbares Feld (`_gotcha`) fängt einfache Bots ab.
- Der Browser setzt beim Laden der Seite per JavaScript einen Zeitstempel
  (`_t`). Fehlt er, wurde das Formular vermutlich direkt von einem Programm
  abgeschickt, und es wird abgelehnt. Formulare, die weniger als 3 Sekunden nach
  dem Laden abgeschickt werden, gelten als automatisiert (`min_seconds` in
  `config.php`).
- Links und HTML (z. B. `http://`, `www.`, `<a href=…>`) sind in keinem Feld
  erlaubt – das ist der häufigste Inhalt von Formular-Spam.
- Nur Absendungen von der eigenen Website werden angenommen
  (`allowed_origins` in `config.php`).

Bei verstecktem Feld und zu schnellem Absenden zeigt das Skript trotzdem die
Danke-Seite an, ohne E-Mail zu verschicken. In den anderen Fällen erscheint die
Fehlerseite, die echte Besucher auf die möglichen Gründe hinweist.

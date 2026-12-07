<?php
/*
 * Nimmt die Formulare der Kulturkreis-Website entgegen und schickt sie
 * per E-Mail an das Vereinspostfach. Es wird nichts auf dem Server gespeichert.
 *
 * Formulare: "kontakt" (Kontaktformular) und "mitglied" (Mitgliedsantrag).
 */

declare(strict_types=1);

$config = require __DIR__ . '/config.php';
$siteUrl = rtrim($config['site_url'], '/');

/** Leitet nach dem Absenden auf eine Seite der Website weiter. */
function go(string $url): void
{
    header('Location: ' . $url, true, 303);
    header('Cache-Control: no-store');
    exit;
}

/** Prüft, ob die Anfrage von unserer Website kommt (Origin, sonst Referer). */
function from_allowed_origin(array $allowed): bool
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '' && !empty($_SERVER['HTTP_REFERER'])) {
        $parts = parse_url($_SERVER['HTTP_REFERER']);
        if (!empty($parts['scheme']) && !empty($parts['host'])) {
            $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        }
    }
    return $origin !== '' && in_array(rtrim($origin, '/'), $allowed, true);
}

/** Entfernt Steuerzeichen; Zeilenumbrüche nur, wenn erlaubt. */
function clean(string $value, bool $multiline): string
{
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $pattern = $multiline ? '/[^\P{C}\n\t]/u' : '/\p{C}/u';
    $value = preg_replace($pattern, $multiline ? '' : ' ', $value) ?? '';
    return trim($value);
}

/** Kodiert einen Kopfzeilen-Text sicher (UTF-8, ohne Zeilenumbrüche). */
function header_text(string $text): string
{
    $text = preg_replace('/[\r\n]+/', ' ', $text) ?? '';
    return mb_encode_mimeheader($text, 'UTF-8', 'Q', "\r\n");
}

/** Prüft eine IBAN (Format und Prüfziffer nach ISO 13616). */
function valid_iban(string $iban): bool
{
    if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) {
        return false;
    }
    if (str_starts_with($iban, 'DE') && strlen($iban) !== 22) {
        return false;
    }
    $rearranged = substr($iban, 4) . substr($iban, 0, 4);
    $numeric = '';
    foreach (str_split($rearranged) as $char) {
        $numeric .= ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
    }
    $remainder = 0;
    foreach (str_split($numeric, 7) as $chunk) {
        $remainder = (int) ($remainder . $chunk) % 97;
    }
    return $remainder === 1;
}

/** Gibt eine IBAN in Vierergruppen aus. */
function format_iban(string $iban): string
{
    return trim(chunk_split($iban, 4, ' '));
}

// Felddefinitionen: Name => [Beschriftung, Pflichtfeld, max. Länge, Art]
$forms = [
    'kontakt' => [
        'subject' => 'Kontaktanfrage über die Website',
        'thanks' => '/danke-kontakt.html',
        'fields' => [
            'name' => ['Name', true, 200, 'text'],
            'email' => ['E-Mail-Adresse', true, 254, 'email'],
            'betreff' => ['Betreff', false, 200, 'text'],
            'nachricht' => ['Nachricht', true, 5000, 'multiline'],
        ],
    ],
    'mitglied' => [
        'subject' => 'Neuer Mitgliedsantrag über die Website',
        'thanks' => '/danke-mitglied.html',
        'fields' => [
            'mitgliedschaft' => ['Art der Mitgliedschaft', true, 100, ['Einzelmitgliedschaft', 'Familienmitgliedschaft']],
            'vorname' => ['Vorname', true, 100, 'text'],
            'nachname' => ['Nachname', true, 100, 'text'],
            'strasse' => ['Straße und Hausnummer', true, 200, 'text'],
            'plz' => ['PLZ', true, 5, 'plz'],
            'ort' => ['Ort', true, 100, 'text'],
            'email' => ['E-Mail-Adresse', true, 254, 'email'],
            'telefon' => ['Telefon', true, 50, 'text'],
            'familie' => ['Weitere Personen (Familienmitgliedschaft)', false, 1000, 'multiline'],
            'nachricht' => ['Anmerkungen', false, 2000, 'multiline'],
            'zahlungsweise' => ['Zahlungsweise', true, 50, ['SEPA-Lastschrift', 'Überweisung']],
            // Die folgenden Felder sind nur bei SEPA-Lastschrift Pflicht (siehe unten).
            'kontoinhaber' => ['Kontoinhaber/in', false, 140, 'text'],
            'iban' => ['IBAN', false, 42, 'iban'],
            'bic' => ['BIC', false, 11, 'bic'],
            'bank' => ['Kreditinstitut', false, 100, 'text'],
            'sepa_mandat' => ['SEPA-Mandat', false, 20, ['erteilt']],
        ],
    ],
];

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    go($siteUrl . '/');
}

$formName = (string) ($_POST['formular'] ?? '');
if (!isset($forms[$formName])) {
    go($siteUrl . '/formular-fehler.html');
}
$form = $forms[$formName];

if (!from_allowed_origin($config['allowed_origins'])) {
    go($siteUrl . '/formular-fehler.html');
}

// Spam-Schutz: verstecktes Feld ausgefüllt oder zu schnell abgeschickt.
// Bots bekommen trotzdem die Danke-Seite, damit sie nichts merken.
if (trim((string) ($_POST['_gotcha'] ?? '')) !== '') {
    go($siteUrl . $form['thanks']);
}
// Der Zeitstempel wird nur von einem echten Browser gesetzt (JavaScript).
// Fehlt er, wurde das Formular vermutlich direkt von einem Programm abgeschickt.
$loadedAt = (int) ($_POST['_t'] ?? 0);
if ($loadedAt <= 0) {
    go($siteUrl . '/formular-fehler.html');
}
$ageMs = time() * 1000 - $loadedAt;
if ($ageMs < $config['min_seconds'] * 1000) {
    go($siteUrl . $form['thanks']);
}
if ($ageMs > 7 * 24 * 3600 * 1000) {
    go($siteUrl . '/formular-fehler.html');
}

// Felder prüfen
$values = [];
foreach ($form['fields'] as $name => [$label, $required, $maxLength, $type]) {
    $raw = $_POST[$name] ?? '';
    if (!is_string($raw)) {
        go($siteUrl . '/formular-fehler.html');
    }
    $value = clean($raw, $type === 'multiline');

    if ($value === '') {
        if ($required) {
            go($siteUrl . '/formular-fehler.html');
        }
        $values[$name] = '';
        continue;
    }
    if (mb_strlen($value) > $maxLength) {
        go($siteUrl . '/formular-fehler.html');
    }
    if ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        go($siteUrl . '/formular-fehler.html');
    }
    if ($type === 'plz' && !preg_match('/^\d{5}$/', $value)) {
        go($siteUrl . '/formular-fehler.html');
    }
    if ($type === 'iban') {
        $value = strtoupper(preg_replace('/\s+/', '', $value) ?? '');
        if (!valid_iban($value)) {
            go($siteUrl . '/formular-fehler.html');
        }
    }
    if ($type === 'bic') {
        $value = strtoupper(preg_replace('/\s+/', '', $value) ?? '');
        if (!preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $value)) {
            go($siteUrl . '/formular-fehler.html');
        }
    }
    if (is_array($type) && !in_array($value, $type, true)) {
        go($siteUrl . '/formular-fehler.html');
    }
    $values[$name] = $value;
}

// Spam-Schutz: Links und HTML sind in keinem Feld erlaubt.
// (E-Mail-Adressen sind davon nicht betroffen.)
$linkPattern = '~(https?://|www\.|<\s*a\b|href\s*=|\[url|\[link|\.(ru|cc|one|top|xyz|click|shop)\b)~i';
foreach ($form['fields'] as $name => [, , , $type]) {
    if ($type === 'email' || $values[$name] === '') {
        continue;
    }
    if (preg_match($linkPattern, $values[$name])) {
        go($siteUrl . '/formular-fehler.html');
    }
}

// Mitgliedsantrag: Bei Lastschrift sind Kontodaten und Mandat Pflicht,
// bei Überweisung werden etwaige Kontodaten verworfen.
$mandateText = '';
if ($formName === 'mitglied') {
    if ($values['zahlungsweise'] === 'SEPA-Lastschrift') {
        if ($values['kontoinhaber'] === '' || $values['iban'] === '' || $values['sepa_mandat'] !== 'erteilt') {
            go($siteUrl . '/formular-fehler.html');
        }
        $values['iban'] = format_iban($values['iban']);
        $values['sepa_mandat'] = 'online erteilt (Text siehe unten)';
        $mandateText = "SEPA-LASTSCHRIFTMANDAT (online erteilt)\n"
            . "Zahlungsempfänger: Kulturkreis Bösel-Saterland-Friesoythe e. V., Franziskusplatz 2, 26169 Friesoythe\n"
            . "Gläubiger-Identifikationsnummer: DE73ZZZ00000186544\n"
            . "Mandatsreferenz: wird mit der Aufnahmebestätigung mitgeteilt\n"
            . "Zahlungsart: wiederkehrende Zahlung (Jahresbeitrag)\n\n"
            . "Ich ermächtige den Kulturkreis Bösel-Saterland-Friesoythe e. V., Zahlungen von meinem Konto "
            . "mittels Lastschrift einzuziehen. Zugleich weise ich mein Kreditinstitut an, die vom "
            . "Kulturkreis Bösel-Saterland-Friesoythe e. V. auf mein Konto gezogenen Lastschriften einzulösen.\n"
            . "Hinweis: Ich kann innerhalb von acht Wochen, beginnend mit dem Belastungsdatum, die Erstattung "
            . "des belasteten Betrages verlangen. Es gelten dabei die mit meinem Kreditinstitut vereinbarten "
            . "Bedingungen.\n\n"
            . 'Kontoinhaber/in: ' . $values['kontoinhaber'] . "\n"
            . 'IBAN: ' . $values['iban'] . "\n"
            . 'Erteilt durch Ankreuzen im Online-Formular am ' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Berlin')))->format('d.m.Y \u\m H:i') . " Uhr\n"
            . "Diese E-Mail ist der Nachweis des Mandats und muss aufbewahrt werden, solange das Mandat\n"
            . "genutzt wird, und danach mindestens 14 Monate nach dem letzten Einzug.\n";
    } else {
        foreach (['kontoinhaber', 'iban', 'bic', 'bank', 'sepa_mandat'] as $field) {
            $values[$field] = '';
        }
    }
}

// E-Mail zusammenstellen
$lines = [];
foreach ($form['fields'] as $name => [$label]) {
    if ($values[$name] === '') {
        continue;
    }
    if (str_contains($values[$name], "\n")) {
        $lines[] = "\n" . $label . ":\n" . $values[$name] . "\n";
    } else {
        $lines[] = $label . ': ' . $values[$name];
    }
}

$now = new DateTimeImmutable('now', new DateTimeZone('Europe/Berlin'));
$body = $form['subject'] . "\n"
    . 'Eingegangen am ' . $now->format('d.m.Y \u\m H:i') . " Uhr\n"
    . str_repeat('-', 40) . "\n\n"
    . trim(implode("\n", $lines)) . "\n\n"
    . ($mandateText !== '' ? str_repeat('-', 40) . "\n" . $mandateText . "\n" : '')
    . str_repeat('-', 40) . "\n"
    . "Mit \"Antworten\" schreiben Sie direkt an die absendende Person.\n"
    . ($mandateText !== ''
        ? "Wegen des SEPA-Mandats bitte sicher aufbewahren (nicht nur im Postfach).\n"
        : "Bitte löschen Sie diese E-Mail, sobald sie nicht mehr benötigt wird.\n");

$who = $formName === 'mitglied'
    ? $values['vorname'] . ' ' . $values['nachname']
    : $values['name'];
$subject = $form['subject'] . ': ' . $who;
if ($formName === 'kontakt' && $values['betreff'] !== '') {
    $subject = 'Kontakt: ' . $values['betreff'] . ' (' . $who . ')';
}

$headers = [
    'From: ' . header_text($config['sender_name']) . ' <' . $config['sender'] . '>',
    'Reply-To: ' . $values['email'],
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
];

$sent = mail(
    $config['recipients'][$formName],
    header_text(mb_substr($subject, 0, 150)),
    $body,
    implode("\r\n", $headers),
    '-f' . $config['sender']
);

go($siteUrl . ($sent ? $form['thanks'] : '/formular-fehler.html'));

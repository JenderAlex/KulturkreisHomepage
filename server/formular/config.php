<?php
/*
 * Einstellungen für die Formulare der Kulturkreis-Website.
 *
 * Diese Datei liegt auf dem Strato-Webspace im selben Ordner wie send.php.
 * Sie enthält keine Passwörter. Nach Änderungen einfach neu hochladen.
 */

return [
    // Adresse der Website (ohne Schrägstrich am Ende). Nach dem Absenden
    // werden Besucher auf die Danke- bzw. Fehlerseite dieser Website geleitet.
    'site_url' => 'https://www.kulturkreis-fbs.de',

    // Von diesen Adressen dürfen Formulare abgeschickt werden.
    'allowed_origins' => [
        'https://www.kulturkreis-fbs.de',
        'https://kulturkreis-fbs.de',
        'https://jenderalex.github.io',
    ],

    // Absenderadresse der Benachrichtigungs-E-Mails.
    // Muss eine E-Mail-Adresse eurer Domain im Strato-Paket sein.
    'sender' => 'info@kulturkreis-fbs.de',
    'sender_name' => 'Kulturkreis Website',

    // An diese Adressen gehen die Formulare.
    'recipients' => [
        'kontakt' => 'info@kulturkreis-fbs.de',
        'mitglied' => 'info@kulturkreis-fbs.de',
    ],

    // Eingangsbestätigung per E-Mail an die Person, die das Formular abschickt.
    'send_confirmation' => true,

    // Spam-Schutz: Formulare, die schneller als in so vielen Sekunden nach dem
    // Laden der Seite abgeschickt werden, gelten als automatisiert.
    'min_seconds' => 3,
];

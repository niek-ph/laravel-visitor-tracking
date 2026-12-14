<?php

/**
 * The cookie statement and the notice. Override a line in lang/vendor/visitor-tracking/de/consent.php,
 * for example to name the own cookies of the site under "necessary".
 */
return [
    'categories' => [
        'necessary' => [
            'title' => 'Notwendig',
            'description' => 'Ohne diese Cookies funktioniert die Website nicht, etwa deine Cookie-Auswahl, die Anmeldung und die Sicherheit. Dafür ist keine Einwilligung nötig.',
        ],
        'analytics' => [
            'title' => 'Eigene Statistiken in Summen',
            'description' => 'Wir zählen Besuche und aufgerufene Seiten und ob jemand wiederkommt. Ohne deine Einwilligung nutzen wir das nur in Summen, nie pro Person, und wir teilen es mit niemandem. Deine IP-Adresse kürzen wir.',
        ],
        'functional' => [
            'title' => 'Funktional',
            'description' => 'Mit deiner Einwilligung laden wir Inhalte und Werkzeuge anderer Dienste, die du auf der Website nutzt, etwa Videos, Karten oder einen Chat. Diese Dienste setzen dafür eigene Cookies und erhalten Daten über deinen Besuch, etwa deine IP-Adresse.',
        ],
        'statistics' => [
            'title' => 'Statistiken',
            'description' => 'Mit deiner Einwilligung sehen wir uns deine Besuche auch einzeln an: welche Seiten du aufgerufen hast, woher du kamst und, wenn du dich anmeldest, zu welchem Konto das gehört. So können wir dir besser helfen und die Website verbessern. Unsere eigenen Statistiken teilen wir mit niemandem.',
        ],
        'marketing' => [
            'title' => 'Marketing',
            'description' => 'Mit deiner Einwilligung messen Werbe- und E-Mail-Dienste, welche Anzeigen und E-Mails wirken, und zeigen dir passende Werbung. Sie erhalten dafür Daten über deinen Besuch und nutzen diese auch nach ihren eigenen Datenschutzbestimmungen.',
        ],
    ],

    'own' => [
        'location' => 'Niederlande',
        'necessary' => [
            'purpose' => 'Die Website selbst.',
        ],
        'analytics' => [
            'purpose' => 'Unsere eigenen Statistiken, auf unserem eigenen Server.',
        ],
        'statistics' => [
            'purpose' => 'Deine Besuche einzeln, nur für uns.',
            'note' => 'Nutzt das Besucher-Cookie oben; es kommt kein Cookie hinzu. Widerrufst du deine Einwilligung, sehen wir uns deine Besuche nicht mehr einzeln an.',
        ],
    ],

    'items' => [
        'consent' => 'Merkt sich deine Cookie-Auswahl, mit dem Zeitpunkt und deiner Einwilligungs-ID.',
        'session' => 'Verfolgt deinen Besuch, etwa ob du angemeldet bist.',
        'xsrf' => 'Schützt Formulare vor Missbrauch durch andere Websites.',
        'visitor' => 'Ein zufälliger Code für dieses Gerät: zählt Besuche und erkennt wiederkehrende Besucher.',
    ],

    'kinds' => [
        'cookie' => 'Cookie',
        'local_storage' => 'lokaler Speicher',
        'session_storage' => 'Sitzungsspeicher',
        'indexed_db' => 'IndexedDB',
    ],

    'durations' => [
        'minutes' => ':count Minute|:count Minuten',
        'hours' => ':count Stunde|:count Stunden',
        'days' => ':count Tag|:count Tage',
        'months' => ':count Monat|:count Monate',
        'years' => ':count Jahr|:count Jahre',
        'up_to' => 'Bis zu :duration',
        'session' => 'Bis du den Browser schließt',
        'until_cleared' => 'Bis du es löschst',
    ],

    'and' => 'und',
];

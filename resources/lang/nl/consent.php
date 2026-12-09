<?php

/**
 * The cookie statement and the notice. Override a line in lang/vendor/visitor-tracking/nl/consent.php,
 * for example to name the own cookies of the site under "necessary".
 */
return [
    'categories' => [
        'necessary' => [
            'title' => 'Noodzakelijk',
            'description' => 'Zonder deze cookies werkt de website niet, zoals je cookiekeuze, inloggen en de beveiliging. Daarvoor is geen toestemming nodig.',
        ],
        'analytics' => [
            'title' => 'Eigen statistieken in totalen',
            'description' => 'We tellen bezoeken en bekeken pagina\'s, en of iemand terugkomt. Zonder je toestemming gebruiken we dat alleen in totalen, nooit per persoon, en we delen het met niemand. Je IP-adres korten we in. Voor zulke analytische cookies, met weinig gevolgen voor je privacy, is geen toestemming nodig (artikel 11.7a Telecommunicatiewet).',
        ],
        'functional' => [
            'title' => 'Functioneel',
            'description' => 'Met je toestemming laden we inhoud en hulpmiddelen van andere diensten die je op de website gebruikt, zoals video\'s, kaarten of een chat. Die diensten plaatsen daarvoor hun eigen cookies en krijgen gegevens over je bezoek, zoals je IP-adres.',
        ],
        'statistics' => [
            'title' => 'Statistieken',
            'description' => 'Met je toestemming bekijken we je bezoeken ook per persoon: welke pagina\'s je bekeek, waar je vandaan kwam en, als je inlogt, bij welk account dat hoort. Zo helpen we je beter en verbeteren we de website. Onze eigen statistieken delen we met niemand.',
        ],
        'marketing' => [
            'title' => 'Marketing',
            'description' => 'Met je toestemming meten advertentie- en e-maildiensten welke advertenties en mails werken, en laten ze je advertenties zien die bij je passen. Zij krijgen daarvoor gegevens over je bezoek en gebruiken die ook volgens hun eigen privacybeleid.',
        ],
    ],

    'own' => [
        'location' => 'Nederland',
        'necessary' => [
            'purpose' => 'De website zelf.',
        ],
        'analytics' => [
            'purpose' => 'Onze eigen statistieken, op onze eigen server.',
        ],
        'statistics' => [
            'purpose' => 'Je bezoeken per persoon, alleen voor ons.',
            'note' => 'Gebruikt de bezoekerscookie hierboven; er komt geen cookie bij. Trek je je toestemming in, dan bekijken we je bezoeken niet meer per persoon.',
        ],
    ],

    'items' => [
        'consent' => 'Onthoudt je cookiekeuze, met het moment en je toestemmings-ID.',
        'session' => 'Houdt je bezoek bij, zoals of je bent ingelogd.',
        'xsrf' => 'Beveiligt formulieren tegen misbruik door andere websites.',
        'visitor' => 'Een willekeurige code voor dit apparaat: telt bezoeken en herkent een terugkerende bezoeker.',
    ],

    'kinds' => [
        'cookie' => 'cookie',
        'local_storage' => 'lokale opslag',
        'session_storage' => 'sessieopslag',
        'indexed_db' => 'IndexedDB',
    ],

    'durations' => [
        'minutes' => ':count minuut|:count minuten',
        'hours' => ':count uur|:count uur',
        'days' => ':count dag|:count dagen',
        'months' => ':count maand|:count maanden',
        'years' => ':count jaar|:count jaar',
        'up_to' => 'Tot :duration',
        'session' => 'Tot je de browser sluit',
        'until_cleared' => 'Tot je het wist',
    ],

    'and' => 'en',
];

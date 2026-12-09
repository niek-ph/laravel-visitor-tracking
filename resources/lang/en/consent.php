<?php

/**
 * The cookie statement and the notice. Override a line in lang/vendor/visitor-tracking/en/consent.php,
 * for example to name the own cookies of the site under "necessary".
 */
return [
    'categories' => [
        'necessary' => [
            'title' => 'Necessary',
            'description' => 'The website does not work without these cookies, such as your cookie choice, logging in and security. They need no consent.',
        ],
        'analytics' => [
            'title' => 'Our own statistics in totals',
            'description' => 'We count visits and viewed pages, and whether someone comes back. Without your consent we only use this in totals, never per person, and we share it with no one. We shorten your IP address. Analytical cookies like these, with little effect on your privacy, need no consent (article 11.7a of the Dutch Telecommunications Act).',
        ],
        'functional' => [
            'title' => 'Functional',
            'description' => 'With your consent we load content and tools of other services that you use on the website, such as videos, maps or a chat. Those services set their own cookies for this and get data about your visit, such as your IP address.',
        ],
        'statistics' => [
            'title' => 'Statistics',
            'description' => 'With your consent we also look at your visits per person: which pages you viewed, where you came from and, when you log in, which account they belong to. This helps us help you and improve the website. We share our own statistics with no one.',
        ],
        'marketing' => [
            'title' => 'Marketing',
            'description' => 'With your consent, advertising and email services measure which ads and emails work, and show you ads that suit you. They get data about your visit for this, and also use it under their own privacy policy.',
        ],
    ],

    'own' => [
        'location' => 'The Netherlands',
        'necessary' => [
            'purpose' => 'The website itself.',
        ],
        'analytics' => [
            'purpose' => 'Our own statistics, on our own server.',
        ],
        'statistics' => [
            'purpose' => 'Your visits per person, for us only.',
            'note' => 'Uses the visitor cookie above; no cookie is added. When you withdraw your consent, we no longer look at your visits per person.',
        ],
    ],

    'items' => [
        'consent' => 'Remembers your cookie choice, with the moment and your consent ID.',
        'session' => 'Keeps track of your visit, such as whether you are logged in.',
        'xsrf' => 'Protects forms against misuse by other websites.',
        'visitor' => 'A random code for this device: counts visits and recognises a returning visitor.',
    ],

    'kinds' => [
        'cookie' => 'cookie',
        'local_storage' => 'local storage',
        'session_storage' => 'session storage',
        'indexed_db' => 'IndexedDB',
    ],

    'durations' => [
        'minutes' => ':count minute|:count minutes',
        'hours' => ':count hour|:count hours',
        'days' => ':count day|:count days',
        'months' => ':count month|:count months',
        'years' => ':count year|:count years',
        'up_to' => 'Up to :duration',
        'session' => 'Until you close the browser',
        'until_cleared' => 'Until you clear it',
    ],

    'and' => 'and',
];

<?php

/**
 * The cookie statement and the notice. Override a line in lang/vendor/visitor-tracking/es/consent.php,
 * for example to name the own cookies of the site under "necessary".
 */
return [
    'categories' => [
        'necessary' => [
            'title' => 'Necesarias',
            'description' => 'Sin estas cookies la web no funciona, por ejemplo tu elección de cookies, el inicio de sesión y la seguridad. No necesitan consentimiento.',
        ],
        'analytics' => [
            'title' => 'Estadísticas propias en totales',
            'description' => 'Contamos visitas y páginas vistas, y si alguien vuelve. Sin tu consentimiento solo lo usamos en totales, nunca por persona, y no lo compartimos con nadie. Acortamos tu dirección IP.',
        ],
        'functional' => [
            'title' => 'Funcionales',
            'description' => 'Con tu consentimiento cargamos contenido y herramientas de otros servicios que usas en la web, como vídeos, mapas o un chat. Esos servicios ponen sus propias cookies para ello y reciben datos sobre tu visita, como tu dirección IP.',
        ],
        'statistics' => [
            'title' => 'Estadísticas',
            'description' => 'Con tu consentimiento también vemos tus visitas de forma individual: qué páginas viste, de dónde venías y, si inicias sesión, a qué cuenta pertenecen. Así te ayudamos mejor y mejoramos la web. No compartimos nuestras estadísticas propias con nadie.',
        ],
        'marketing' => [
            'title' => 'Marketing',
            'description' => 'Con tu consentimiento, los servicios de publicidad y de correo miden qué anuncios y correos funcionan, y te muestran anuncios que encajan contigo. Para ello reciben datos sobre tu visita, que también usan según su propia política de privacidad.',
        ],
    ],

    'own' => [
        'location' => 'Países Bajos',
        'necessary' => [
            'purpose' => 'La propia web.',
        ],
        'analytics' => [
            'purpose' => 'Nuestras estadísticas propias, en nuestro propio servidor.',
        ],
        'statistics' => [
            'purpose' => 'Tus visitas de forma individual, solo para nosotros.',
            'note' => 'Usa la cookie de visitante de arriba; no se añade ninguna cookie. Si retiras tu consentimiento, dejamos de ver tus visitas de forma individual.',
        ],
    ],

    'items' => [
        'consent' => 'Recuerda tu elección de cookies, con el momento y tu ID de consentimiento.',
        'session' => 'Sigue tu visita, por ejemplo si has iniciado sesión.',
        'xsrf' => 'Protege los formularios contra el abuso por parte de otras webs.',
        'visitor' => 'Un código aleatorio para este dispositivo: cuenta visitas y reconoce a quien vuelve.',
    ],

    'kinds' => [
        'cookie' => 'cookie',
        'local_storage' => 'almacenamiento local',
        'session_storage' => 'almacenamiento de sesión',
        'indexed_db' => 'IndexedDB',
    ],

    'durations' => [
        'minutes' => ':count minuto|:count minutos',
        'hours' => ':count hora|:count horas',
        'days' => ':count día|:count días',
        'months' => ':count mes|:count meses',
        'years' => ':count año|:count años',
        'up_to' => 'Hasta :duration',
        'session' => 'Hasta que cierres el navegador',
        'until_cleared' => 'Hasta que lo borres',
    ],

    'and' => 'y',
];

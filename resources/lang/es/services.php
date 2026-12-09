<?php

/**
 * Per service its texts: label, description, identifier_label, identifier_warning, events_description
 * and visitor_linking_description for the script settings; name, company, location, purpose,
 * privacy_url, note and items for the cookie notice and statement. Override a line in
 * lang/vendor/visitor-tracking/es/services.php, or add a service of the site there.
 */
return [
    'meta' => [
        'label' => 'Píxel de Meta',
        'description' => 'Anuncios en Facebook e Instagram.',
        'identifier_label' => 'ID de píxel',
        'events_description' => 'Páginas vistas y otros eventos de la web, solo con consentimiento para marketing. Meta los usa para medir anuncios y crear públicos.',
        'visitor_linking_description' => 'Meta reconoce entonces a un visitante que vuelve aunque la cookie de Meta haya desaparecido, algo que en iPhone suele pasar tras una semana. Así la medición y los públicos son más precisos. Solo con consentimiento para marketing.',
        'name' => 'Meta (Facebook e Instagram)',
        'company' => 'Meta Platforms Ireland Ltd.',
        'location' => 'Irlanda, también tratado en Estados Unidos',
        'purpose' => 'Mide qué anuncios de Facebook e Instagram llevan a una visita o compra, y te muestra anuncios que encajan contigo.',
        'privacy_url' => 'https://www.facebook.com/privacy/policy/',
        'items' => [
            '_fbp' => 'Reconoce tu navegador para medir anuncios.',
            '_fbc' => 'Recuerda en qué anuncio hiciste clic.',
            'fr' => 'Te reconoce en Meta (en facebook.com).',
            'referrer' => 'Recuerda desde qué web llegaste, y cuándo.',
        ],
    ],

    'tiktok' => [
        'label' => 'Píxel de TikTok',
        'description' => 'Anuncios en TikTok.',
        'identifier_label' => 'ID de píxel',
        'events_description' => 'Páginas vistas y otros eventos de la web. TikTok los usa para medir anuncios y crear públicos.',
        'visitor_linking_description' => 'TikTok reconoce entonces a un visitante que vuelve aunque la cookie de TikTok haya desaparecido. Así la medición y los públicos son más precisos. Solo con consentimiento para marketing.',
        'name' => 'TikTok',
        'company' => 'TikTok Technology Limited',
        'location' => 'Irlanda, también tratado fuera de la UE',
        'purpose' => 'Mide qué anuncios de TikTok llevan a una visita o compra, y te muestra anuncios que encajan contigo.',
        'privacy_url' => 'https://www.tiktok.com/legal/page/eea/privacy-policy/es',
        'items' => [
            '_ttp' => 'Reconoce tu navegador para medir anuncios.',
            '_tt_enable_cookie' => 'Recuerda que TikTok puede usar cookies.',
            'ttcsid' => 'Agrupa las páginas de una visita.',
            'tt_session' => 'Sigue tu visita para TikTok, como tt_sessionId y tt_appInfo.',
        ],
    ],

    'klaviyo' => [
        'label' => 'Klaviyo',
        'description' => 'Correo: páginas y productos vistos.',
        'identifier_label' => 'Clave pública de API',
        'events_description' => 'Páginas y productos vistos. Klaviyo los usa para correos que encajan con el visitante.',
        'name' => 'Klaviyo',
        'company' => 'Klaviyo Inc.',
        'location' => 'Estados Unidos',
        'purpose' => 'Recuerda qué páginas y productos viste, para correos que encajan contigo. Klaviyo lo vincula a tu correo electrónico en cuanto lo conoce, por ejemplo por el boletín.',
        'privacy_url' => 'https://www.klaviyo.com/legal/privacy-notice',
        'items' => [
            '__kla_id' => 'Reconoce tu navegador en Klaviyo.',
            'onsite' => 'Reconoce tu navegador y recuerda los formularios de suscripción que viste.',
            'referrer' => 'Recuerda desde qué web llegaste.',
            'page_count' => 'Cuenta tus páginas en esta visita, para los formularios de suscripción.',
        ],
    ],

    'clarity' => [
        'label' => 'Microsoft Clarity',
        'description' => 'Mapas de calor y grabaciones de sesiones.',
        'identifier_label' => 'ID de proyecto',
        'events_description' => 'Marca las grabaciones en las que alguien da un paso importante, para que puedas filtrar por ellas.',
        'visitor_linking_description' => 'Cada visitante de tu resumen de visitantes muestra entonces su ID de Clarity. Pégalo en Clarity y verás todas sus grabaciones. Solo con consentimiento para estadísticas.',
        'name' => 'Microsoft Clarity',
        'company' => 'Microsoft Corporation',
        'location' => 'Estados Unidos',
        'purpose' => 'Grabaciones y mapas de calor de cómo se usa la web: clics, desplazamiento y movimientos del ratón, sin lo que escribes.',
        'privacy_url' => 'https://www.microsoft.com/es-es/privacy/privacystatement',
        'items' => [
            '_clck' => 'Reconoce tu navegador en una próxima visita.',
            '_clsk' => 'Une las páginas de una visita en una sola grabación.',
            'clid' => 'Reconoce tu navegador en Clarity (en clarity.ms).',
        ],
    ],

    'webwinkelkeur' => [
        'label' => 'WebwinkelKeur',
        'description' => 'La barra de reseñas con el sello de calidad.',
        'identifier_label' => 'ID de tienda',
        'name' => 'WebwinkelKeur',
        'company' => 'WebwinkelKeur B.V.',
        'location' => 'Países Bajos',
        'purpose' => 'Muestra nuestras reseñas y el sello de calidad. Tu navegador los carga desde WebwinkelKeur.',
        'privacy_url' => 'https://www.webwinkelkeur.nl/page/privacybeleid/',
        'note' => 'No pone cookies ni guarda nada en tu navegador.',
    ],
];

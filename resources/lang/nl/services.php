<?php

/**
 * Per service its texts: label, description, identifier_label, identifier_warning, events_description
 * and visitor_linking_description for the script settings; name, company, location, purpose, privacy_url, note
 * and items for the cookie notice and statement. Override a line in
 * lang/vendor/visitor-tracking/nl/services.php, or add a service of the site there.
 */
return [
    'meta' => [
        'label' => 'Meta-pixel',
        'description' => 'Advertenties op Facebook en Instagram.',
        'identifier_label' => 'Pixel-ID',
        'events_description' => 'Paginaweergaven en andere events van de website, pas na toestemming voor marketing. Meta meet er advertenties mee en maakt er doelgroepen van.',
        'visitor_linking_description' => 'Meta herkent een terugkerende bezoeker dan ook als de Meta-cookie weg is, wat op iPhones vaak na een week gebeurt. Dat maakt meting en doelgroepen nauwkeuriger. Pas na toestemming voor marketing.',
        'name' => 'Meta (Facebook en Instagram)',
        'company' => 'Meta Platforms Ireland Ltd.',
        'location' => 'Ierland, ook verwerkt in de Verenigde Staten',
        'purpose' => 'Meet welke advertenties op Facebook en Instagram tot een bezoek of aankoop leiden, en toont je advertenties die bij je passen.',
        'privacy_url' => 'https://www.facebook.com/privacy/policy/',
        'items' => [
            '_fbp' => 'Herkent je browser voor het meten van advertenties.',
            '_fbc' => 'Onthoudt op welke advertentie je klikte.',
            'fr' => 'Herkent je bij Meta (op facebook.com).',
            'referrer' => 'Onthoudt via welke website je binnenkwam, en wanneer.',
        ],
    ],

    'tiktok' => [
        'label' => 'TikTok-pixel',
        'description' => 'Advertenties op TikTok.',
        'identifier_label' => 'Pixel-ID',
        'events_description' => 'Paginaweergaven en andere events van de website. TikTok meet er advertenties mee en maakt er doelgroepen van.',
        'visitor_linking_description' => 'TikTok herkent een terugkerende bezoeker dan ook als de TikTok-cookie weg is. Dat maakt meting en doelgroepen nauwkeuriger. Pas na toestemming voor marketing.',
        'name' => 'TikTok',
        'company' => 'TikTok Technology Limited',
        'location' => 'Ierland, ook verwerkt buiten de EU',
        'purpose' => 'Meet welke advertenties op TikTok tot een bezoek of aankoop leiden, en toont je advertenties die bij je passen.',
        'privacy_url' => 'https://www.tiktok.com/legal/page/eea/privacy-policy/nl',
        'items' => [
            '_ttp' => 'Herkent je browser voor het meten van advertenties.',
            '_tt_enable_cookie' => 'Onthoudt dat TikTok cookies mag gebruiken.',
            'ttcsid' => 'Voegt de pagina\'s van één bezoek samen.',
            'tt_session' => 'Houdt je bezoek bij voor TikTok, zoals tt_sessionId en tt_appInfo.',
        ],
    ],

    'klaviyo' => [
        'label' => 'Klaviyo',
        'description' => 'E-mail: bekeken pagina\'s en producten.',
        'identifier_label' => 'Public API key',
        'events_description' => 'Bekeken pagina\'s en producten. Klaviyo gebruikt ze voor e-mails die bij de bezoeker passen.',
        'name' => 'Klaviyo',
        'company' => 'Klaviyo Inc.',
        'location' => 'Verenigde Staten',
        'purpose' => 'Onthoudt welke pagina\'s en producten je bekeek, voor e-mails die bij je passen. Klaviyo koppelt dat aan je e-mailadres zodra het dat kent, bijvoorbeeld van de nieuwsbrief.',
        'privacy_url' => 'https://www.klaviyo.com/legal/privacy-notice',
        'items' => [
            '__kla_id' => 'Herkent je browser bij Klaviyo.',
            'onsite' => 'Herkent je browser en onthoudt de aanmeldformulieren die je zag.',
            'referrer' => 'Onthoudt via welke website je binnenkwam.',
            'page_count' => 'Telt je pagina\'s in dit bezoek, voor de aanmeldformulieren.',
        ],
    ],

    'clarity' => [
        'label' => 'Microsoft Clarity',
        'description' => 'Heatmaps en sessie-opnames.',
        'identifier_label' => 'Project-ID',
        'events_description' => 'Markeert opnames waarin iemand een belangrijke stap zet, zodat je daarop filtert.',
        'visitor_linking_description' => 'Bij elke bezoeker in je overzicht van bezoekers staat dan zijn Clarity-ID. Plak die in Clarity en je ziet al zijn opnames. Pas na toestemming voor statistieken.',
        'name' => 'Microsoft Clarity',
        'company' => 'Microsoft Corporation',
        'location' => 'Verenigde Staten',
        'purpose' => 'Opnames en heatmaps van hoe bezoekers de site gebruiken: klikken, scrollen en muisbewegingen, zonder wat je typt.',
        'privacy_url' => 'https://www.microsoft.com/nl-nl/privacy/privacystatement',
        'items' => [
            '_clck' => 'Herkent je browser bij een volgend bezoek.',
            '_clsk' => 'Voegt de pagina\'s van één bezoek samen tot één opname.',
            'clid' => 'Herkent je browser bij Clarity (op clarity.ms).',
        ],
    ],

    'webwinkelkeur' => [
        'label' => 'WebwinkelKeur',
        'description' => 'De reviewbalk met het keurmerk.',
        'identifier_label' => 'Webwinkel-ID',
        'name' => 'WebwinkelKeur',
        'company' => 'WebwinkelKeur B.V.',
        'location' => 'Nederland',
        'purpose' => 'Toont onze reviews en het keurmerk. Je browser haalt die op bij WebwinkelKeur.',
        'privacy_url' => 'https://www.webwinkelkeur.nl/page/privacybeleid/',
        'note' => 'Plaatst geen cookies en slaat niets op in je browser.',
    ],
];

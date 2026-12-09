<?php

/**
 * Per service its texts: label, description, identifier_label, identifier_warning, events_description
 * and visitor_linking_description for the script settings; name, company, location, purpose,
 * privacy_url, note and items for the cookie notice and statement. Override a line in
 * lang/vendor/visitor-tracking/de/services.php, or add a service of the site there.
 */
return [
    'meta' => [
        'label' => 'Meta-Pixel',
        'description' => 'Werbung auf Facebook und Instagram.',
        'identifier_label' => 'Pixel-ID',
        'events_description' => 'Seitenaufrufe und andere Ereignisse der Website, erst nach Einwilligung in Marketing. Meta misst damit Anzeigen und bildet Zielgruppen.',
        'visitor_linking_description' => 'Meta erkennt einen wiederkehrenden Besucher dann auch, wenn das Meta-Cookie weg ist, was auf iPhones oft nach einer Woche passiert. Das macht Messung und Zielgruppen genauer. Erst nach Einwilligung in Marketing.',
        'name' => 'Meta (Facebook und Instagram)',
        'company' => 'Meta Platforms Ireland Ltd.',
        'location' => 'Irland, auch in den Vereinigten Staaten verarbeitet',
        'purpose' => 'Misst, welche Anzeigen auf Facebook und Instagram zu einem Besuch oder Kauf führen, und zeigt dir passende Werbung.',
        'privacy_url' => 'https://www.facebook.com/privacy/policy/',
        'items' => [
            '_fbp' => 'Erkennt deinen Browser, um Anzeigen zu messen.',
            '_fbc' => 'Merkt sich, auf welche Anzeige du geklickt hast.',
            'fr' => 'Erkennt dich bei Meta (auf facebook.com).',
            'referrer' => 'Merkt sich, über welche Website du gekommen bist, und wann.',
        ],
    ],

    'tiktok' => [
        'label' => 'TikTok-Pixel',
        'description' => 'Werbung auf TikTok.',
        'identifier_label' => 'Pixel-ID',
        'events_description' => 'Seitenaufrufe und andere Ereignisse der Website. TikTok misst damit Anzeigen und bildet Zielgruppen.',
        'visitor_linking_description' => 'TikTok erkennt einen wiederkehrenden Besucher dann auch, wenn das TikTok-Cookie weg ist. Das macht Messung und Zielgruppen genauer. Erst nach Einwilligung in Marketing.',
        'name' => 'TikTok',
        'company' => 'TikTok Technology Limited',
        'location' => 'Irland, auch außerhalb der EU verarbeitet',
        'purpose' => 'Misst, welche Anzeigen auf TikTok zu einem Besuch oder Kauf führen, und zeigt dir passende Werbung.',
        'privacy_url' => 'https://www.tiktok.com/legal/page/eea/privacy-policy/de',
        'items' => [
            '_ttp' => 'Erkennt deinen Browser, um Anzeigen zu messen.',
            '_tt_enable_cookie' => 'Merkt sich, dass TikTok Cookies verwenden darf.',
            'ttcsid' => 'Fasst die Seiten eines Besuchs zusammen.',
            'tt_session' => 'Verfolgt deinen Besuch für TikTok, etwa tt_sessionId und tt_appInfo.',
        ],
    ],

    'klaviyo' => [
        'label' => 'Klaviyo',
        'description' => 'E-Mail: aufgerufene Seiten und Produkte.',
        'identifier_label' => 'Public API key',
        'events_description' => 'Aufgerufene Seiten und Produkte. Klaviyo nutzt sie für E-Mails, die zum Besucher passen.',
        'name' => 'Klaviyo',
        'company' => 'Klaviyo Inc.',
        'location' => 'Vereinigte Staaten',
        'purpose' => 'Merkt sich, welche Seiten und Produkte du angesehen hast, für E-Mails, die zu dir passen. Klaviyo verknüpft das mit deiner E-Mail-Adresse, sobald es sie kennt, etwa vom Newsletter.',
        'privacy_url' => 'https://www.klaviyo.com/legal/privacy-notice',
        'items' => [
            '__kla_id' => 'Erkennt deinen Browser bei Klaviyo.',
            'onsite' => 'Erkennt deinen Browser und merkt sich die Anmeldeformulare, die du gesehen hast.',
            'referrer' => 'Merkt sich, über welche Website du gekommen bist.',
            'page_count' => 'Zählt deine Seiten in diesem Besuch, für die Anmeldeformulare.',
        ],
    ],

    'clarity' => [
        'label' => 'Microsoft Clarity',
        'description' => 'Heatmaps und Sitzungsaufzeichnungen.',
        'identifier_label' => 'Projekt-ID',
        'events_description' => 'Markiert Aufzeichnungen, in denen jemand einen wichtigen Schritt macht, damit du danach filtern kannst.',
        'visitor_linking_description' => 'Bei jedem Besucher in deiner Besucherübersicht steht dann seine Clarity-ID. Füge sie in Clarity ein und du siehst alle seine Aufzeichnungen. Erst nach Einwilligung in Statistiken.',
        'name' => 'Microsoft Clarity',
        'company' => 'Microsoft Corporation',
        'location' => 'Vereinigte Staaten',
        'purpose' => 'Aufzeichnungen und Heatmaps davon, wie Besucher die Website nutzen: Klicks, Scrollen und Mausbewegungen, ohne das, was du eintippst.',
        'privacy_url' => 'https://www.microsoft.com/de-de/privacy/privacystatement',
        'items' => [
            '_clck' => 'Erkennt deinen Browser bei einem nächsten Besuch.',
            '_clsk' => 'Fasst die Seiten eines Besuchs zu einer Aufzeichnung zusammen.',
            'clid' => 'Erkennt deinen Browser bei Clarity (auf clarity.ms).',
        ],
    ],

    'webwinkelkeur' => [
        'label' => 'WebwinkelKeur',
        'description' => 'Die Bewertungsleiste mit dem Gütesiegel.',
        'identifier_label' => 'Webshop-ID',
        'name' => 'WebwinkelKeur',
        'company' => 'WebwinkelKeur B.V.',
        'location' => 'Niederlande',
        'purpose' => 'Zeigt unsere Bewertungen und das Gütesiegel. Dein Browser lädt sie bei WebwinkelKeur.',
        'privacy_url' => 'https://www.webwinkelkeur.nl/page/privacybeleid/',
        'note' => 'Setzt keine Cookies und speichert nichts in deinem Browser.',
    ],
];

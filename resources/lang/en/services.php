<?php

/**
 * Per service its texts: label, description, identifier_label, identifier_warning, events_description
 * and visitor_linking_description for the script settings; name, company, location, purpose, privacy_url, note
 * and items for the cookie notice and statement. Override a line in
 * lang/vendor/visitor-tracking/en/services.php, or add a service of the site there.
 */
return [
    'meta' => [
        'label' => 'Meta pixel',
        'description' => 'Ads on Facebook and Instagram.',
        'identifier_label' => 'Pixel ID',
        'events_description' => 'Page views and other events of the website, only after consent for marketing. Meta uses them to measure ads and build audiences.',
        'visitor_linking_description' => 'Meta then also recognises a returning visitor when the Meta cookie is gone, which on iPhones often happens after a week. That makes measurement and audiences more accurate. Only after consent for marketing.',
        'name' => 'Meta (Facebook and Instagram)',
        'company' => 'Meta Platforms Ireland Ltd.',
        'location' => 'Ireland, also processed in the United States',
        'purpose' => 'Measures which ads on Facebook and Instagram lead to a visit or purchase, and shows you ads that suit you.',
        'privacy_url' => 'https://www.facebook.com/privacy/policy/',
        'items' => [
            '_fbp' => 'Recognises your browser to measure ads.',
            '_fbc' => 'Remembers which ad you clicked.',
            'fr' => 'Recognises you at Meta (on facebook.com).',
            'referrer' => 'Remembers which website you came from, and when.',
        ],
    ],

    'tiktok' => [
        'label' => 'TikTok pixel',
        'description' => 'Ads on TikTok.',
        'identifier_label' => 'Pixel ID',
        'events_description' => 'Page views and other events of the website. TikTok uses them to measure ads and build audiences.',
        'visitor_linking_description' => 'TikTok then also recognises a returning visitor when the TikTok cookie is gone. That makes measurement and audiences more accurate. Only after consent for marketing.',
        'name' => 'TikTok',
        'company' => 'TikTok Technology Limited',
        'location' => 'Ireland, also processed outside the EU',
        'purpose' => 'Measures which ads on TikTok lead to a visit or purchase, and shows you ads that suit you.',
        'privacy_url' => 'https://www.tiktok.com/legal/page/eea/privacy-policy/en',
        'items' => [
            '_ttp' => 'Recognises your browser to measure ads.',
            '_tt_enable_cookie' => 'Remembers that TikTok may use cookies.',
            'ttcsid' => 'Groups the pages of one visit.',
            'tt_session' => 'Keeps track of your visit for TikTok, such as tt_sessionId and tt_appInfo.',
        ],
    ],

    'klaviyo' => [
        'label' => 'Klaviyo',
        'description' => 'Email: viewed pages and products.',
        'identifier_label' => 'Public API key',
        'events_description' => 'Viewed pages and products. Klaviyo uses them for emails that suit the visitor.',
        'name' => 'Klaviyo',
        'company' => 'Klaviyo Inc.',
        'location' => 'United States',
        'purpose' => 'Remembers which pages and products you viewed, for emails that suit you. Klaviyo links this to your email address once it knows it, for example from the newsletter.',
        'privacy_url' => 'https://www.klaviyo.com/legal/privacy-notice',
        'items' => [
            '__kla_id' => 'Recognises your browser at Klaviyo.',
            'onsite' => 'Recognises your browser and remembers the sign-up forms you saw.',
            'referrer' => 'Remembers which website you came from.',
            'page_count' => 'Counts your pages in this visit, for the sign-up forms.',
        ],
    ],

    'clarity' => [
        'label' => 'Microsoft Clarity',
        'description' => 'Heatmaps and session recordings.',
        'identifier_label' => 'Project ID',
        'events_description' => 'Marks recordings in which someone takes an important step, so you can filter on them.',
        'visitor_linking_description' => 'Every visitor in your overview of visitors then shows their Clarity ID. Paste it in Clarity to see all their recordings. Only after consent for statistics.',
        'name' => 'Microsoft Clarity',
        'company' => 'Microsoft Corporation',
        'location' => 'United States',
        'purpose' => 'Recordings and heatmaps of how visitors use the site: clicks, scrolling and mouse movements, without what you type.',
        'privacy_url' => 'https://www.microsoft.com/en-gb/privacy/privacystatement',
        'items' => [
            '_clck' => 'Recognises your browser on a next visit.',
            '_clsk' => 'Joins the pages of one visit into one recording.',
            'clid' => 'Recognises your browser at Clarity (on clarity.ms).',
        ],
    ],

    'webwinkelkeur' => [
        'label' => 'WebwinkelKeur',
        'description' => 'The review bar with the trust mark.',
        'identifier_label' => 'Webshop ID',
        'name' => 'WebwinkelKeur',
        'company' => 'WebwinkelKeur B.V.',
        'location' => 'The Netherlands',
        'purpose' => 'Shows our reviews and the trust mark. Your browser fetches them from WebwinkelKeur.',
        'privacy_url' => 'https://www.webwinkelkeur.nl/page/privacybeleid/',
        'note' => 'Sets no cookies and stores nothing in your browser.',
    ],
];

{{--
    Microsoft Clarity. The clarity() queue exists right away, so calls made before the tag arrives are kept;
    the tag itself waits until the page is in and the browser is idle. It only starts with consent for
    statistics. Clarity waits for a consent signal before it sets cookies (consent API v2): a choice the
    server already knows goes first in the queue, before the tag loads; the frontend passes on
    a choice made on the page. A script that waits in a template gets no choice from the server: it
    only starts after a new one, which would make that one out of date.
--}}
<script id="clarity-load-script">
    (function (c, l, a, r, i) {
        c[a] = c[a] || function () { (c[a].q = c[a].q || []).push(arguments); };
        @if($consent ?? null)
        c[a]("consentv2", { ad_Storage: @json($consent->allows(\NiekPH\LaravelVisitorTracking\Consent\ConsentCategory::MARKETING) ? 'granted' : 'denied'), analytics_Storage: @json($consent->allows(\NiekPH\LaravelVisitorTracking\Consent\ConsentCategory::STATISTICS) ? 'granted' : 'denied') });
        @endif
        c.whenPageIdle(function () {
            var t = l.createElement(r);
            t.async = 1;
            t.src = "https://www.clarity.ms/tag/" + i;
            var y = l.getElementsByTagName(r)[0];
            y.parentNode.insertBefore(t, y);
        });
    })(window, document, "clarity", "script", @json($scriptId));
</script>

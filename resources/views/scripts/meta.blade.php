{{-- The Meta pixel starts with consent revoked; the frontend grants it after consent for marketing. --}}
<script id="meta-pixel-script">
    // Facebook Pixel Code
    (function (f, b, e, v, n, t, s) {
        if (f.fbq) return;
        n = f.fbq = function () {
            n.callMethod
                ?
                n.callMethod.apply(n, arguments)
                :
                n.queue.push(arguments);
        };
        if (!f._fbq) f._fbq = n;
        n.push = n;
        n.loaded = !0;
        n.version = "2.0";
        n.queue = [];
        // The library itself waits until the page is in and the browser is idle; until then
        // fbq() queues its calls, so no event is lost.
        f.whenPageIdle(function () {
            t = b.createElement(e);
            t.async = !0;
            t.src = v;
            s = b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(t, s);
        });
    })(
        window,
        document,
        "script",
        "https://connect.facebook.net/en_US/fbevents.js",
    );

    window.fbq.disablePushState = true;
    window.fbq("consent", "revoke");
    window.fbq("init", @json($scriptId), {
        cookie_domain: "auto",
        allowLinker: true,
        @if($visitorId)
        // Links the visitor to our visitor tracking (TrackingVisitorId); nothing goes out before consent.
        external_id: @json($visitorId),
        @endif
    });
</script>

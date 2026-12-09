{{-- The review sidebar waits until the page is in and the browser is idle, so it does not compete with the page itself. --}}
<script id="wwk-load-script">
    window.whenPageIdle(function () { (function(n, r) {
        var e = document.createElement("script");
        e.async = !0, e.src = n + "/sidebar.js?id=" + r + "&c=" + c(10, r);
        var t = document.getElementsByTagName("script")[0];
        t.parentNode.insertBefore(e, t);

        function c(s, i) {
            var o = Date.now(), a = s * 6e4, _ = (Math.sin(i) || 0) * a;
            return Math.floor((o + _) / a);
        }
    })("https://dashboard.webwinkelkeur.nl", {{ (int) $scriptId }}); });
</script>

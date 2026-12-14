{{-- Loaded once the page is in and the browser is idle: events pushed to _learnq before that are picked up when it arrives. --}}
<script id="klaviyo-pixel-load-script">
    window._learnq = window._learnq || [];
    window.whenPageIdle(function () {
        var script = document.createElement('script');
        script.async = true;
        script.src = 'https://static.klaviyo.com/onsite/js/klaviyo.js?company_id={{ rawurlencode($scriptId) }}';
        document.head.appendChild(script);
    });
</script>

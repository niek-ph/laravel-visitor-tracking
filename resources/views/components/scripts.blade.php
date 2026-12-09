{{--
    The services in the head of the site, as set in the admin on "Scripts en pixels" (TrackingScripts).
    A script that needs consent the visitor did not give is an inert <template>; the page starts it
    once they give it (the consent library of the registry). Put <x-visitor-tracking::scripts /> in the head.
--}}
@php
    $trackingScripts = app(\NiekPH\LaravelVisitorTracking\Consent\TrackingScripts::class);
    $cookieConsent = \NiekPH\LaravelVisitorTracking\Consent\CookieConsent::fromRequest(request());
    $idleHelper = false;
@endphp
@foreach($trackingScripts->services() as $service)
    @continue(! $trackingScripts->shouldLoad($service))
    @php($waits = $trackingScripts->waitsForConsent($service, $cookieConsent))
    @if(! $idleHelper)
        {{-- Runs a library once the page is in and the browser is idle, also when a script starts later, after consent. --}}
        <script>window.whenPageIdle=function(f){var r=function(){(window.requestIdleCallback||function(c){return setTimeout(c,1)})(f)};document.readyState==="complete"?r():window.addEventListener("load",r)};</script>
        @php($idleHelper = true)
    @endif
    @if($waits)
        <template data-consent="{{ $service->category()?->value }}" data-script="{{ $service->key() }}">
    @endif
    @include($service->view(), [
        'scriptId' => $trackingScripts->identifier($service),
        'visitorId' => $trackingScripts->linksVisitors($service) && ! $service->linksVisitorsInBrowser() ? \NiekPH\LaravelVisitorTracking\Consent\TrackingVisitorId::fromRequest(request()) : null,
        'consent' => $waits ? null : $cookieConsent,
    ])
    @if($waits)
        </template>
    @endif
@endforeach

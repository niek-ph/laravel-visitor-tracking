<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use NiekPH\LaravelVisitorTracking\Consent\Models\TrackingScriptSetting;

uses(RefreshDatabase::class);

beforeEach(function () {
    useConsentServices();
    Queue::fake();
});

it('holds back what needs consent in a template', function () {
    $html = $this->get('/with-scripts')->assertOk()->getContent();

    expect($html)->toContain('id="wwk-load-script"')
        ->toContain('<template data-consent="marketing" data-script="meta">')
        ->toContain('<template data-consent="marketing" data-script="tiktok">')
        ->toContain('<template data-consent="statistics" data-script="clarity">')
        ->and(substr_count($html, 'window.whenPageIdle=function'))->toBe(1);
});

it('runs what the visitor allowed right away, with the choice for Clarity', function () {
    $html = $this->withCookie('consent', consentCookieValue(true, false))->get('/with-scripts')->assertOk()->getContent();

    expect($html)->not->toContain('data-script="clarity"')
        ->toContain('c[a]("consentv2", { ad_Storage: "denied", analytics_Storage: "granted" });')
        ->toContain('<template data-consent="marketing" data-script="meta">');
});

it('leaves out a service turned off in the script settings', function () {
    TrackingScriptSetting::query()->create(['script' => 'meta', 'enabled' => false]);

    expect($this->get('/with-scripts')->getContent())->not->toContain('data-script="meta"');
});

it('sends the visitor id with the Meta pixel only when the script settings let it', function () {
    $metaScript = fn (): string => str($this->get('/with-scripts')->getContent())->betweenFirst('id="meta-pixel-script"', '</script>')->toString();

    expect($metaScript())->toContain('external_id:');

    TrackingScriptSetting::query()->create(['script' => 'meta', 'links_visitors' => false]);

    expect($metaScript())->not->toContain('external_id:');
});

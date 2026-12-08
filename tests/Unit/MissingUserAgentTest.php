<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use NiekPH\LaravelVisitorTracking\Jobs\InsertEventsJob;
use NiekPH\LaravelVisitorTracking\Models\Visitor;
use NiekPH\LaravelVisitorTracking\TrackingEvents\PageViewEvent;

uses(RefreshDatabase::class);

function returningRequest(string $tag, ?string $userAgent): Request
{
    $request = Request::create('/');
    $request->headers->remove('User-Agent');

    if ($userAgent !== null) {
        $request->headers->set('User-Agent', $userAgent);
    }

    $request->cookies->set(config('visitor-tracking.cookie_name'), $tag.':'.time());

    return $request;
}

it('skips a request without a user agent as a bot and stores the rest of the batch', function () {
    $withoutUserAgent = returningRequest('anon_script', null);
    $browser = returningRequest('anon_browser', chromeUserAgent());

    new InsertEventsJob([new PageViewEvent($withoutUserAgent), new PageViewEvent($browser)])->handle();

    expect(Visitor::sole()->user_agent)->toBe(chromeUserAgent());
});

it('stores a request without a user agent as a bot when bots are kept', function () {
    Config::set('visitor-tracking.ignore_bots', false);

    new InsertEventsJob([new PageViewEvent(returningRequest('anon_script', null))])->handle();

    expect(Visitor::sole())
        ->user_agent->toBeNull()
        ->is_bot->toBeTruthy();
});

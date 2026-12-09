<?php

namespace NiekPH\LaravelVisitorTracking\Consent;

use Illuminate\Http\Request;
use NiekPH\LaravelVisitorTracking\VisitorTag;
use NiekPH\LaravelVisitorTracking\VisitorTracking;

/**
 * The pseudonymous id that links a visitor of the visitor tracking to a tool such as Clarity, Meta
 * or TikTok: an HMAC of the visitor tag with the app key. The tag itself, which can hold an account
 * id, never leaves the site, and the site works out the same id for a visitor to look them up there.
 */
final class TrackingVisitorId
{
    public static function fromTag(string $tag): string
    {
        return hash_hmac('sha256', $tag, (string) config('app.key'));
    }

    /**
     * Null for a request that is not tracked, such as one of staff.
     */
    public static function fromRequest(Request $request): ?string
    {
        if (! VisitorTracking::shouldTrack($request)) {
            return null;
        }

        return self::fromTag(new VisitorTag($request)->getTag());
    }
}

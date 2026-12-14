<?php

namespace NiekPH\LaravelVisitorTracking\Tests\Fixtures;

use NiekPH\LaravelVisitorTracking\Consent\Models\TrackingScriptSetting;

/**
 * A model of the site in place of the package's own, as visitor-tracking.consent.models allows.
 */
class CustomTrackingScriptSetting extends TrackingScriptSetting
{
    public static int $saved = 0;

    protected static function booted(): void
    {
        parent::booted();

        static::saved(fn () => static::$saved++);
    }
}

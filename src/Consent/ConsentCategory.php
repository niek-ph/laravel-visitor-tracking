<?php

namespace NiekPH\LaravelVisitorTracking\Consent;

/**
 * The categories in the cookie notice that a service needs consent for.
 */
enum ConsentCategory: string
{
    case STATISTICS = 'statistics';
    case MARKETING = 'marketing';

    public function label(): string
    {
        return __("visitor-tracking::consent.categories.{$this->value}.title");
    }

    /**
     * What the category does, as the notice and the cookie statement say it.
     */
    public function description(): string
    {
        return __("visitor-tracking::consent.categories.{$this->value}.description");
    }
}

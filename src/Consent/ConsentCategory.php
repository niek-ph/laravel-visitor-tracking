<?php

namespace NiekPH\LaravelVisitorTracking\Consent;

/**
 * The categories in the cookie notice that a service needs consent for, in the order the notice
 * asks them. A category without services is not asked.
 */
enum ConsentCategory: string
{
    /**
     * Content and tools of other services that the visitor uses on the site, such as embedded
     * videos, maps or a chat.
     */
    case FUNCTIONAL = 'functional';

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

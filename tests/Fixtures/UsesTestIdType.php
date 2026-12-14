<?php

namespace NiekPH\LaravelVisitorTracking\Tests\Fixtures;

use Illuminate\Support\Str;

trait UsesTestIdType
{
    /**
     * String keys when the suite runs with TEST_ID_TYPE=uuid or ulid, as a site with such users has.
     */
    public function initializeUsesTestIdType(): void
    {
        $type = getenv('TEST_ID_TYPE') ?: 'bigInteger';

        if ($type === 'bigInteger') {
            return;
        }

        $this->usesUniqueIds = true;
        $this->incrementing = false;
        $this->keyType = 'string';
    }

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return [$this->getKeyName()];
    }

    public function newUniqueId(): string
    {
        return (getenv('TEST_ID_TYPE') ?: 'bigInteger') === 'ulid' ? strtolower((string) Str::ulid()) : (string) Str::uuid7();
    }
}

<?php

namespace NiekPH\LaravelVisitorTracking\Consent;

/**
 * A cookie or a key in browser storage, as the cookie statement lists it. A name ending in "*" is a
 * prefix: the statement shows it with "…", and a withdrawal clears every key that starts with it.
 */
final readonly class StoredItem
{
    public const string COOKIE = 'cookie';

    public const string LOCAL_STORAGE = 'local_storage';

    public const string SESSION_STORAGE = 'session_storage';

    public const string INDEXED_DB = 'indexed_db';

    /**
     * @param  list<string>  $names
     */
    public function __construct(
        public array $names,
        public string $purpose,
        public string $duration,
        public string $kind = self::COOKIE,
    ) {}

    /**
     * @param  string|list<string>  $names
     */
    public static function cookie(string|array $names, string $purpose, string $duration): self
    {
        return new self((array) $names, $purpose, $duration);
    }

    /**
     * @param  string|list<string>  $names
     */
    public static function localStorage(string|array $names, string $purpose, ?string $duration = null): self
    {
        return new self((array) $names, $purpose, $duration ?? Duration::untilCleared(), self::LOCAL_STORAGE);
    }

    /**
     * @param  string|list<string>  $names
     */
    public static function sessionStorage(string|array $names, string $purpose, ?string $duration = null): self
    {
        return new self((array) $names, $purpose, $duration ?? Duration::session(), self::SESSION_STORAGE);
    }

    /**
     * @param  string|list<string>  $names
     */
    public static function indexedDb(string|array $names, string $purpose, ?string $duration = null): self
    {
        return new self((array) $names, $purpose, $duration ?? Duration::untilCleared(), self::INDEXED_DB);
    }

    /**
     * @return array{name: string, purpose: string, duration: string, kind: string, kind_label: string}
     */
    public function toArray(): array
    {
        return [
            'name' => implode(', ', array_map(
                fn (string $name): string => str_ends_with($name, '*') ? substr($name, 0, -1).'…' : $name,
                $this->names,
            )),
            'purpose' => $this->purpose,
            'duration' => $this->duration,
            'kind' => $this->kind,
            'kind_label' => __("visitor-tracking::consent.kinds.{$this->kind}"),
        ];
    }
}

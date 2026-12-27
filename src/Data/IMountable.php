<?php

namespace BlueFission\Data;

/**
 * Capability for sources that can expose records to a Space.
 *
 * Mountable sources do not need to implement IData or inherit from Storage.
 * They may represent files, database records, sensors, generated content, or
 * other domain-specific information.
 *
 * A provider should return an iterable keyed by stable source identifiers.
 * Values should normally be descriptor arrays containing id, name, type,
 * path, and payload. Space also accepts Asset instances directly.
 */
interface IMountable
{
    public function isMountable(): bool;

    /**
     * Get or replace provider-level traversal defaults.
     *
     * @return array|static
     */
    public function mountOptions(?array $options = null);

    /**
     * Expose source records without imposing a physical storage model.
     *
     * Option precedence is provider defaults, then source-registration options,
     * then options supplied for the current traversal.
     *
     * @param string|null $path Provider-specific path or identifier.
     * @param array<string, mixed> $options Traversal options.
     * @return iterable<array-key, Asset|array{id: string, name: string, type: string, path?: string, payload?: mixed, parent?: string}>
     */
    public function mountContents(?string $path = null, array $options = []): iterable;
}

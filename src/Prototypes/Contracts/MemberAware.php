<?php

namespace BlueFission\\Prototypes\\Contracts;

/**
 * Describes an object that can expose and maintain a collection of members.
 *
 * Membership is deliberately expressed as a capability rather than through
 * inheritance from a particular prototype or base object. Implementations
 * may therefore be composed into otherwise unrelated domain objects.
 */
interface MemberAware
{
    /**
     * Add or replace a member in the implementation's live membership set.
     *
     * When no key is supplied, the implementation may derive one from the
     * member's identity. The returned instance supports fluent composition.
     *
     * @param mixed       $member The member value or object to register.
     * @param string|null $key    Optional caller-defined membership key.
     */
    public function addMember(mixed $member, ?string $key = null): static;

    /**
     * Return members, optionally expanding nested member-aware containers.
     *
     * The default is a direct, non-recursive view. Recursive expansion is
     * controlled by the caller because some consumers need group boundaries
     * while others need a flattened view of the members within those groups.
     *
     * Uniqueness is also a caller choice: when enabled, repeated identities
     * are returned once; when disabled, repeated occurrences are preserved.
     * Implementations should protect recursive traversal from cycles.
     *
     * @param bool $recursive Expand nested member containers when true.
     * @param bool $unique    Deduplicate members by identity when true.
     * @return array<int|string, mixed>
     */
    public function members(bool $recursive = false, bool $unique = true): array;
}

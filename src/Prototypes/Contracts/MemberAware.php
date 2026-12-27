<?php

namespace BlueFission\Prototypes\Contracts;

interface MemberAware
{
    public function addMember(mixed $member, ?string $key = null): static;

    /**
     * Return direct members by default. Recursive traversal expands member
     * containers; uniqueness is controlled by the caller.
     *
     * @return array<int|string, mixed>
     */
    public function members(bool $recursive = false, bool $unique = true): array;
}

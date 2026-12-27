<?php

namespace BlueFission\Prototypes;

use BlueFission\Collections\Group;

/**
 * Supplies a live membership registry without requiring Obj or Proto.
 *
 * This trait is the shared implementation used by prototype compositions
 * such as Domain and Collective. Keeping the registry here prevents those
 * concepts from maintaining competing copies of the same membership data.
 *
 * The registry is authoritative for live membership. Where a composing
 * object also exposes prototype snapshot fields, addMember() refreshes those
 * projections after each change; the snapshots are not separate registries.
 *
 * Recursive traversal is opt-in. It expands objects that expose members(),
 * treats those objects as containers rather than leaf members, and guards
 * against cycles. The unique flag controls whether repeated containers and
 * leaf identities are collapsed or repeated occurrences are retained.
 *
 * Identity is resolved conservatively: a scalar or stringable handle() is
 * preferred, followed by class-scoped protoId() or id() values, then object
 * identity. This is a local membership comparison strategy, not a
 * replacement for a general-purpose Handle or identity contract.
 */
trait HasMembers
{
    /**
     * The lazily-created live registry shared by all traits using this trait.
     *
     * @var Group|null
     */
    protected ?Group $_members = null;

    /**
     * Return the live registry, creating it on first use.
     *
     * Lazy creation avoids imposing constructor or lifecycle requirements on
     * classes that compose this trait.
     */
    protected function membersRegistry(): Group
    {
        if (!$this->_members instanceof Group) {
            $this->_members = new Group();
        }
        return $this->_members;
    }

    /**
     * Register a member and refresh any supported snapshot projections.
     *
     * If the caller does not provide a key, memberIdentity() supplies one.
     * Objects with prototypeSet() receive updated domain/collective snapshot
     * fields where the composing traits expose those field-name methods.
     *
     * @param mixed       $member The member to add.
     * @param string|null $key    Optional explicit registry key.
     */
    public function addMember(mixed $member, ?string $key = null): static
    {
        $key ??= $this->memberIdentity($member);
        $registry = $this->membersRegistry();
        $registry->add($member, $key);

        if (method_exists($this, 'prototypeSet')) {
            $snapshot = $registry->map(fn ($item) => method_exists($this, 'prototypeSnapshotValue')
                ? $this->prototypeSnapshotValue($item)
                : $item)->toArray();
            foreach ($this->memberSnapshotFields() as $field) {
                $this->prototypeSet($field, $snapshot, 'prototypes.members.changed');
            }
        }
        return $this;
    }

    /**
     * Read direct members or produce a flattened recursive projection.
     *
     * Direct reads preserve registry keys. Recursive reads return a flat
     * sequence of leaf members because container objects have been expanded.
     * With uniqueness disabled, repeated paths to the same leaf remain
     * visible; a container can still only recur when it is not already on the
     * current traversal path, which is the cycle-safety boundary.
     *
     * @param bool $recursive Expand nested member containers.
     * @param bool $unique    Collapse repeated member/container identities.
     * @return array<int|string, mixed>
     */
    public function members(bool $recursive = false, bool $unique = true): array
    {
        $direct = $this->membersRegistry()->toArray();
        if (!$recursive) {
            if (!$unique) {
                return $direct;
            }
            $result = [];
            $seen = [];
            foreach ($direct as $key => $member) {
                $identity = $this->memberIdentity($member);
                if (!isset($seen[$identity])) {
                    $seen[$identity] = true;
                    $result[$key] = $member;
                }
            }
            return $result;
        }

        $result = [];
        $seenMembers = [];
        $seenContainers = [];

        $walk = function (array $items, array $path) use (&$walk, &$result, &$seenMembers, &$seenContainers, $unique): void {
            foreach ($items as $member) {
                if (is_object($member) && method_exists($member, 'members')) {
                    $containerId = $this->memberIdentity($member);
                    if (isset($path[$containerId]) || ($unique && isset($seenContainers[$containerId]))) {
                        continue;
                    }
                    $seenContainers[$containerId] = true;
                    $nextPath = $path;
                    $nextPath[$containerId] = true;
                    $nested = $member->members();
                    $walk(is_array($nested) ? $nested : [], $nextPath);
                    continue;
                }

                $identity = $this->memberIdentity($member);
                if ($unique && isset($seenMembers[$identity])) {
                    continue;
                }
                if ($unique) {
                    $seenMembers[$identity] = true;
                }
                $result[] = $member;
            }
        };

        $walk($direct, [$this->memberIdentity($this) => true]);
        return $result;
    }

    /**
     * Identify snapshot fields exposed by the traits composed into this class.
     *
     * Optional method checks keep HasMembers independent of Proto and allow
     * the same implementation to be used by plain PHP carrier objects.
     *
     * @return array<int, string>
     */
    protected function memberSnapshotFields(): array
    {
        $fields = [];
        if (method_exists($this, 'domainMemberSnapshotField')) {
            $fields[] = $this->domainMemberSnapshotField();
        }
        if (method_exists($this, 'collectiveMemberSnapshotField')) {
            $fields[] = $this->collectiveMemberSnapshotField();
        }
        return $fields;
    }

    /**
     * Produce a stable comparison key for a member where possible.
     *
     * Handle values are treated as globally meaningful within this registry.
     * Prototype IDs and ordinary IDs are class-scoped to avoid conflating
     * unrelated object types that happen to use the same local identifier.
     * Objects without a usable identifier fall back to their runtime object
     * identity; arrays may expose handle or id fields.
     *
     * @param mixed $member
     */
    protected function memberIdentity(mixed $member): string
    {
        if (is_object($member)) {
            foreach (['handle', 'protoId', 'id'] as $method) {
                if (!method_exists($member, $method)) {
                    continue;
                }
                try {
                    $value = $member->{$method}();
                } catch (\Throwable) {
                    continue;
                }

                if ($method === 'handle' && (is_scalar($value) || $value instanceof \Stringable)) {
                    $handle = (string) $value;
                    if ($handle !== '') {
                        return 'handle:' . $handle;
                    }
                }

                if ($method !== 'handle' && is_scalar($value) && (string) $value !== '') {
                    return get_debug_type($member) . ':' . $method . ':' . (string) $value;
                }
            }
            return 'object:' . spl_object_id($member);
        }
        if (is_array($member)) {
            if (isset($member['handle']) && (is_scalar($member['handle']) || $member['handle'] instanceof \Stringable)) {
                $handle = (string) $member['handle'];
                if ($handle !== '') {
                    return 'handle:' . $handle;
                }
            }
            if (isset($member['id']) && is_scalar($member['id'])) {
                return 'array:id:' . (string) $member['id'];
            }
        }
        return get_debug_type($member) . ':' . serialize($member);
    }
}

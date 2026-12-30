<?php

namespace BlueFission\Prototypes;

use BlueFission\Collections\Group;
use BlueFission\Prototypes\Contracts\MemberAware;

/**
 * Supplies a live membership registry without requiring Obj or Proto.
 *
 * The registry is authoritative for live membership. Prototype snapshot
 * fields exposed by composing traits are projections, not separate registries.
 * Recursive traversal is opt-in, expands objects exposing members(), and is
 * cycle-safe. The unique flag controls whether repeated identities and paths
 * are collapsed or retained.
 *
 * Identity is resolved from a Handle-like value first, then class-scoped
 * protoId()/id() values, then runtime object identity. This comparison is
 * local to membership and does not replace the general identity contracts.
 */
trait HasMembers
{
    /** @var Group|null */
    protected ?Group $_members = null;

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
     * @param mixed       $member
     * @param string|null $key Optional explicit registry key.
     */
    public function addMember(mixed $member, ?string $key = null): static
    {
        $key ??= $this->memberIdentity($member);
        $registry = $this->membersRegistry();
        $registry->add($member, $key);

        if (method_exists($this, 'prototypeSet')) {
            $snapshot = $registry->map(function ($item) {
                if (!method_exists($this, 'prototypeSnapshotValue')) {
                    return $item;
                }

                try {
                    return $this->prototypeSnapshotValue($item);
                } catch (\InvalidArgumentException) {
                    // Opaque members remain live in the registry. Their
                    // portable projection is their membership identity.
                    return $this->memberIdentity($item);
                }
            })->toArray();
            foreach ($this->memberSnapshotFields() as $field) {
                $this->prototypeSet($field, $snapshot, 'prototypes.members.changed');
            }
        }
        return $this;
    }

    /**
     * Read direct members or a flattened recursive projection.
     *
     * Direct reads preserve registry keys. Recursive reads return leaf members.
     * With uniqueness disabled, repeated paths remain visible, but a container
     * cannot recur on the current traversal path.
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
                    $nested = $member instanceof MemberAware
                        ? $member->members(false, $unique)
                        : $member->members();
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

    /** @return array<int, string> */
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
     * Produce a comparison key without assuming that arbitrary members can be
     * serialized. Opaque arrays remain distinct unless they expose an
     * explicit handle/id; resources use their runtime resource identifier.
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

                if ($method === 'handle') {
                    $handle = $this->memberHandleIdentity($value);
                    if ($handle !== null) {
                        return $handle;
                    }
                }

                if ($method !== 'handle' && is_scalar($value) && (string) $value !== '') {
                    return get_debug_type($member) . ':' . $method . ':' . get_debug_type($value) . ':' . (string) $value;
                }
            }
            return 'object:' . spl_object_id($member);
        }

        if (is_array($member)) {
            if (array_key_exists('handle', $member)) {
                $handle = $this->memberHandleIdentity($member['handle']);
                if ($handle !== null) {
                    return $handle;
                }
            }
            if (isset($member['id']) && is_scalar($member['id'])) {
                return 'array:id:' . get_debug_type($member['id']) . ':' . (string) $member['id'];
            }

            try {
                return 'array:' . hash('sha256', serialize($member));
            } catch (\Throwable) {
                // Arrays containing closures or other non-serializable values
                // have no safe general-purpose value identity.
                static $opaqueArraySequence = 0;
                return 'array:opaque:' . ++$opaqueArraySequence;
            }
        }

        if (is_resource($member)) {
            return 'resource:' . get_resource_type($member) . ':' . get_resource_id($member);
        }

        return get_debug_type($member) . ':' . serialize($member);
    }

    /**
     * Handle metadata participates in identity when a value object exposes it.
     * Plain scalar/stringable handles retain their simple opaque value.
     */
    protected function memberHandleIdentity(mixed $value): ?string
    {
        if (is_scalar($value)) {
            $handle = (string) $value;
            return $handle === '' ? null : 'handle:' . get_debug_type($value) . ':' . $handle;
        }

        if (!$value instanceof \Stringable) {
            return null;
        }

        if ($value instanceof \JsonSerializable) {
            try {
                $data = $value->jsonSerialize();
                $encoded = json_encode($data, JSON_THROW_ON_ERROR);
                if (is_array($data) && array_keys($data) === ['value'] && is_scalar($data['value'])) {
                    return 'handle:string:' . (string) $data['value'];
                }
                return $encoded === '' ? null : 'handle-object:' . get_debug_type($value) . ':' . $encoded;
            } catch (\Throwable) {
                return null;
            }
        }

        $handle = (string) $value;
        return $handle === '' ? null : 'handle:string:' . $handle;
    }
}

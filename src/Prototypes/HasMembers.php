<?php

namespace BlueFission\Prototypes;

use BlueFission\Collections\Group;

/** Shared live membership registry, independent of Obj and Proto. */
trait HasMembers
{
    protected ?Group $_members = null;

    protected function membersRegistry(): Group
    {
        if (!$this->_members instanceof Group) {
            $this->_members = new Group();
        }
        return $this->_members;
    }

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
                if (is_scalar($value) && (string) $value !== '') {
                    return $method === 'handle'
                        ? 'handle:' . (string) $value
                        : get_debug_type($member) . ':' . $method . ':' . (string) $value;
                }
            }
            return 'object:' . spl_object_id($member);
        }
        if (is_array($member)) {
            if (isset($member['handle']) && is_scalar($member['handle'])) {
                return 'handle:' . (string) $member['handle'];
            }
            if (isset($member['id']) && is_scalar($member['id'])) {
                return 'array:id:' . (string) $member['id'];
            }
        }
        return get_debug_type($member) . ':' . serialize($member);
    }
}

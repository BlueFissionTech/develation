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
        $result = [];
        $seenMembers = [];
        $seenContainers = [$this->memberIdentity($this) => true];

        $walk = function (array $items) use (&$walk, &$result, &$seenMembers, &$seenContainers, $recursive, $unique): void {
            foreach ($items as $member) {
                if ($recursive && is_object($member) && method_exists($member, 'members')) {
                    $containerId = $this->memberIdentity($member);
                    if (!isset($seenContainers[$containerId])) {
                        $seenContainers[$containerId] = true;
                        $nested = $member->members();
                        $walk(is_array($nested) ? $nested : []);
                    }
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

        $walk($this->membersRegistry()->toArray());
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
                if (method_exists($member, $method)) {
                    try {
                        $value = $member->{$method}();
                    } catch (\Throwable) {
                        continue;
                    }
                    if (is_scalar($value) && (string) $value !== '') {
                        return get_debug_type($member) . ':' . $method . ':' . (string) $value;
                    }
                }
            }
            return 'object:' . spl_object_id($member);
        }
        if (is_array($member)) {
            foreach (['handle', 'id'] as $key) {
                if (isset($member[$key]) && is_scalar($member[$key])) {
                    return 'array:' . $key . ':' . (string) $member[$key];
                }
            }
        }
        return get_debug_type($member) . ':' . serialize($member);
    }
}

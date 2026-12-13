<?php

namespace BlueFission\Data;

use BlueFission\Arr;
use BlueFission\Prototypes\Proto;
use BlueFission\Prototypes\Domain;
use BlueFission\Prototypes\HasConditions;

/**
 * Space
 *
 * A contextual domain in which assets, collections, streams, and other spaces
 * can be organized. A mount describes an information source; it does not
 * implement that source's storage or transport.
 */
class Space extends Data
{
    use Proto;
    use Domain;
    use HasConditions;

    /**
     * Get or assign the mount descriptor for this space.
     *
     * @param array<string, mixed>|null $mount
     * @return mixed
     */
    public function mount(?array $mount = null): mixed
    {
        if ($mount === null) {
            return Arr::toArray($this->prototypeGet('mount', []));
        }

        return $this->prototypeSet('mount', $mount, 'data.space.mount_set');
    }

    /**
     * Assign a named mount capability or configuration value.
     *
     * @param string $name
     * @param mixed $value
     * @return static
     */
    public function mountOption(string $name, mixed $value): static
    {
        $mount = $this->mount();
        $mount[$name] = $value;

        return $this->mount($mount);
    }

    /**
     * Return a normalized descriptor of this space and its domain context.
     *
     * @return array<string, mixed>
     */
    public function spaceSnapshot(): array
    {
        $snapshot = $this->snapshot();
        $snapshot['mount'] = $this->mount();
        $snapshot['context'] = $this->context();
        $snapshot['conditions'] = $this->conditions();

        return $snapshot;
    }
}

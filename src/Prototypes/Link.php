<?php

namespace BlueFission\\Prototypes;

use BlueFission\\Prototypes\\Identity\\Handle;
use InvalidArgumentException;

/**
 * A concrete, descriptive connection between two subjects.
 *
 * Link is intentionally independent of graph storage and traversal. Its
 * endpoints may be Handles, identifiers, domain objects, or other opaque
 * references understood by the owning system.
 */
final class Link implements Relation
{
    public function __construct(
        private readonly mixed $source,
        private readonly mixed $target,
        private readonly string $type = 'link',
        private readonly ?string $relator = null,
        private readonly array $metadata = [],
        private readonly ?Handle $handle = null
    ) {
        if ($source === null || $source === '') {
            throw new InvalidArgumentException('A link requires a source.');
        }

        if ($target === null || $target === '') {
            throw new InvalidArgumentException('A link requires a target.');
        }

        if (trim($type) === '') {
            throw new InvalidArgumentException('A link requires a non-empty type.');
        }

        if ($relator !== null && trim($relator) === '') {
            throw new InvalidArgumentException('A link relator must be null or non-empty.');
        }
    }

    public function source(): mixed { return $this->source; }

    public function target(): mixed { return $this->target; }

    public function type(): string { return $this->type; }

    public function relator(): ?string { return $this->relator; }

    public function metadata(): array { return $this->metadata; }

    public function handle(): ?Handle { return $this->handle; }

    public function toArray(): array
    {
        return array_filter([
            'handle' => $this->handle?->jsonSerialize(),
            'source' => $this->normalize($this->source),
            'target' => $this->normalize($this->target),
            'type' => $this->type,
            'relator' => $this->relator,
            'metadata' => $this->normalize($this->metadata),
        ], static fn ($value) => $value !== null);
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private function normalize(mixed $value): mixed
    {
        if ($value instanceof \\JsonSerializable) {
            return $value->jsonSerialize();
        }

        if (is_array($value)) {
            $normalized = [];
            foreach ($value as $key => $item) {
                $normalized[$key] = $this->normalize($item);
            }
            return $normalized;
        }

        if (is_object($value)) {
            if (method_exists($value, 'snapshot')) {
                return $value->snapshot();
            }

            if (method_exists($value, 'toArray')) {
                return $value->toArray();
            }
        }

        return $value;
    }
}

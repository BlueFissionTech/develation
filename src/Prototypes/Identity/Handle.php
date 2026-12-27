<?php

namespace BlueFission\\Prototypes\\Identity;

/**
 * Stable, opaque address for any addressable subject.
 *
 * A Handle is not proof of identity, authentication, ownership, or trust.
 * It may identify people, agents, artifacts, assets, records, or compound
 * resources without prescribing how the target is resolved.
 */
final class Handle implements \\Stringable, \\JsonSerializable
{
    public function __construct(
        private readonly string $value,
        private readonly ?string $scheme = null,
        private readonly ?string $namespace = null,
        private readonly ?string $type = null
    ) {
        if (trim($value) === '') {
            throw new \\InvalidArgumentException('A handle requires a non-empty value.');
        }
    }

    public function value(): string { return $this->value; }
    public function scheme(): ?string { return $this->scheme; }
    public function namespace(): ?string { return $this->namespace; }
    public function type(): ?string { return $this->type; }
    public function __toString(): string { return $this->value; }

    public function jsonSerialize(): array
    {
        return array_filter([
            'value' => $this->value,
            'scheme' => $this->scheme,
            'namespace' => $this->namespace,
            'type' => $this->type,
        ], static fn ($value) => $value !== null);
    }
}

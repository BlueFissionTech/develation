<?php

namespace BlueFission\Prototypes\Identity;

/**
 * Identifier is a typed value assigned within an issuing namespace.
 * Unlike Handle, it does not imply that a target can currently be addressed.
 */
final class Identifier implements \Stringable, \JsonSerializable
{
    public function __construct(
        private readonly string $value,
        private readonly ?string $issuer = null,
        private readonly ?string $type = null
    ) {
        if (trim($value) === '') throw new \InvalidArgumentException('An identifier requires a non-empty value.');
    }

    public function value(): string { return $this->value; }
    public function issuer(): ?string { return $this->issuer; }
    public function type(): ?string { return $this->type; }
    public function __toString(): string { return $this->value; }
    public function jsonSerialize(): array
    {
        return array_filter(['value' => $this->value, 'issuer' => $this->issuer, 'type' => $this->type], static fn ($v) => $v !== null);
    }
}

<?php

namespace BlueFission\Prototypes\Identity;

/**
 * Identity is a descriptive claim about a subject and shouldn't claim to be a credential.
 * Further, authentication and recognition are separate processes that may contribute
 * evidence about an identity claim.
 */
final class Identity implements \JsonSerializable
{
    public function __construct(
        private readonly mixed $subject,
        private readonly array $claims = [],
        private readonly array $attributes = [],
        private readonly array $provenance = []
    ) {}

    public function subject(): mixed { return $this->subject; }
    public function claims(): array { return $this->claims; }
    public function attributes(): array { return $this->attributes; }
    public function provenance(): array { return $this->provenance; }
    public function jsonSerialize(): array
    {
        return ['subject' => $this->subject, 'claims' => $this->claims, 'attributes' => $this->attributes, 'provenance' => $this->provenance];
    }
}

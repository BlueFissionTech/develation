<?php

namespace BlueFission\\Prototypes\\Access;

/**
 * Input facts for a contextual access evaluation.
 *
 * This object carries claims and references only. It does not authenticate
 * actors, resolve trust, or decide access.
 */
final class AccessContext
{
    public function __construct(
        private readonly mixed $actor,
        private readonly mixed $operation,
        private readonly mixed $resource,
        private readonly mixed $boundary = null,
        private readonly mixed $context = null,
        private readonly array $privileges = [],
        private readonly array $trust = [],
        private readonly array $risk = [],
        private readonly array $evidence = [],
        private readonly array $audit = []
    ) {}

    public function actor(): mixed { return $this->actor; }
    public function operation(): mixed { return $this->operation; }
    public function resource(): mixed { return $this->resource; }
    public function boundary(): mixed { return $this->boundary; }
    public function context(): mixed { return $this->context; }
    public function privileges(): array { return $this->privileges; }
    public function trust(): array { return $this->trust; }
    public function risk(): array { return $this->risk; }
    public function evidence(): array { return $this->evidence; }
    public function audit(): array { return $this->audit; }

    public function toArray(): array
    {
        return [
            'actor' => $this->actor,
            'operation' => $this->operation,
            'resource' => $this->resource,
            'boundary' => $this->boundary,
            'context' => $this->context,
            'privileges' => $this->privileges,
            'trust' => $this->trust,
            'risk' => $this->risk,
            'evidence' => $this->evidence,
            'audit' => $this->audit,
        ];
    }
}

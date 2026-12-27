<?php

namespace BlueFission\Prototypes\Identity;

/**
 * Trust is a contextual assessment supported by evidence and reasons.
 * It is neither an identity nor a permission and must not be treated as one.
 */
final class Trust
{
    public function __construct(
        private readonly mixed $subject,
        private readonly mixed $level = null,
        private readonly ?float $confidence = null,
        private readonly array $reasons = [],
        private readonly array $evidence = [],
        private readonly array $risk = [],
        private readonly array $context = []
    ) {
        if ($confidence !== null && (!is_finite($confidence) || $confidence < 0.0 || $confidence > 1.0)) {
            throw new \InvalidArgumentException('Trust confidence must be finite and between 0 and 1.');
        }
    }

    public function subject(): mixed { return $this->subject; }
    public function level(): mixed { return $this->level; }
    public function confidence(): ?float { return $this->confidence; }
    public function reasons(): array { return $this->reasons; }
    public function evidence(): array { return $this->evidence; }
    public function risk(): array { return $this->risk; }
    public function context(): array { return $this->context; }
}

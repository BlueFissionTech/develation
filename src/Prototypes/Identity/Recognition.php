<?php

namespace BlueFission\Prototypes\Identity;

/**
 * Recognition records candidate matching and its supporting evidence.
 * A recognition result is not authentication and does not establish trust.
 */
final class Recognition
{
    public function __construct(
        private readonly mixed $candidate,
        private readonly ?float $confidence = null,
        private readonly array $evidence = [],
        private readonly array $alternatives = [],
        private readonly array $provenance = []
    ) {
        if ($confidence !== null && (!is_finite($confidence) || $confidence < 0.0 || $confidence > 1.0)) {
            throw new \InvalidArgumentException('Recognition confidence must be finite and between 0 and 1.');
        }
    }

    public function candidate(): mixed { return $this->candidate; }
    public function confidence(): ?float { return $this->confidence; }
    public function evidence(): array { return $this->evidence; }
    public function alternatives(): array { return $this->alternatives; }
    public function provenance(): array { return $this->provenance; }
}

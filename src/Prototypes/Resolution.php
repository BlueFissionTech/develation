<?php

namespace BlueFission\Prototypes;

/**
 * A compact resolution result. Evidence and provenance are references/data,
 * not proof, permission, or an authorization token.
 */
final class Resolution
{
    public function __construct(
        private string $status = ResolutionStatus::INDETERMINATE,
        private mixed $value = null,
        private array $alternatives = [],
        private ?float $confidence = null,
        private array $uncertainty = [],
        private array $reasons = [],
        private array $evidence = [],
        private array $provenance = []
    ) {
        if (!in_array($status, ResolutionStatus::all(), true)) {
            throw new \InvalidArgumentException("Unknown resolution status: {$status}");
        }
        if ($confidence !== null && (!is_finite($confidence) || $confidence < 0.0 || $confidence > 1.0)) {
            throw new \InvalidArgumentException('Resolution confidence must be finite and between 0 and 1.');
        }
    }

    public function status(): string { return $this->status; }
    public function value(): mixed { return $this->value; }
    public function alternatives(): array { return $this->alternatives; }
    public function confidence(): ?float { return $this->confidence; }
    public function uncertainty(): array { return $this->uncertainty; }
    public function reasons(): array { return $this->reasons; }
    public function evidence(): array { return $this->evidence; }
    public function provenance(): array { return $this->provenance; }

    public function isResolved(): bool
    {
        return $this->status === ResolutionStatus::RESOLVED;
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'value' => $this->value,
            'alternatives' => $this->alternatives,
            'confidence' => $this->confidence,
            'uncertainty' => $this->uncertainty,
            'reasons' => $this->reasons,
            'evidence' => $this->evidence,
            'provenance' => $this->provenance,
        ];
    }

    public function snapshot(): array
    {
        return $this->toArray();
    }
}

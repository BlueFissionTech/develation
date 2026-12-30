<?php

namespace BlueFission\Prototypes;

use BlueFission\IVal;
use DateTimeInterface;
use BackedEnum;
use Stringable;
use InvalidArgumentException;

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
        $this->value = self::snapshotValue($this->value);
        $this->alternatives = self::snapshotValue($this->alternatives);
        $this->uncertainty = self::snapshotValue($this->uncertainty);
        $this->reasons = self::snapshotValue($this->reasons);
        $this->evidence = self::snapshotValue($this->evidence);
        $this->provenance = self::snapshotValue($this->provenance);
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

    /**
     * Normalize resolution payloads at construction so the result is a
     * portable value snapshot rather than a container for live object handles.
     */
    private static function snapshotValue(mixed $value): mixed
    {
        if ($value instanceof IVal) {
            return self::snapshotValue($value->val());
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if ($value instanceof BackedEnum) {
            return self::snapshotValue($value->value);
        }

        if ($value instanceof \JsonSerializable) {
            return self::snapshotValue($value->jsonSerialize());
        }

        if (is_array($value)) {
            $snapshot = [];
            foreach ($value as $key => $item) {
                $snapshot[$key] = self::snapshotValue($item);
            }
            return $snapshot;
        }

        if (is_object($value)) {
            if (method_exists($value, 'snapshot')) {
                return self::snapshotValue($value->snapshot());
            }
            if (method_exists($value, 'toArray')) {
                return self::snapshotValue($value->toArray());
            }
            if ($value instanceof Stringable) {
                return (string) $value;
            }
            throw new InvalidArgumentException('Resolution values must be portable scalars, arrays, or serializable objects.');
        }

        if (is_resource($value)) {
            throw new InvalidArgumentException('Resolution values cannot contain resources.');
        }

        return $value;
    }
}

<?php

namespace BlueFission\\Prototypes;

use BlueFission\\IVal;
use BlueFission\\Semantics\\Attributes\\Prototype as PrototypeTag;
use BlueFission\\Semantics\\Classification;
use DateTimeInterface;
use BackedEnum;
use Stringable;
use InvalidArgumentException;

#[PrototypeTag(Classification::SIGNAL)]
/**
 * Signal
 *
 * An informative value-bearing capability. A signal may describe an event,
 * a property of an object, a measurement, a statement, or any other value.
 * It does not imply delivery, spatiality, or an event lifecycle.
 *
 * Values retain their original type and object identity while live. Call
 * signalSnapshot() when a portable representation is required.
 */
trait Signal
{
    protected mixed $_signalPayload = null;
    protected mixed $_signalSource = null;
    protected ?string $_signalChannel = null;
    protected int|float|null $_signalStrength = null;
    protected array $_signalMetadata = [];

    public function signalPayload(mixed ...$payload): mixed
    {
        if ($payload === []) return $this->_signalPayload;
        $this->_signalPayload = $payload[0];
        return $this;
    }

    public function signalSource(mixed ...$source): mixed
    {
        if ($source === []) return $this->_signalSource;
        $this->_signalSource = $source[0];
        return $this;
    }

    public function signalChannel(?string ...$channel): mixed
    {
        if ($channel === []) return $this->_signalChannel;
        $this->_signalChannel = trim($channel[0] ?? '');
        return $this;
    }

    public function signalStrength(int|float|null ...$strength): mixed
    {
        if ($strength === []) return $this->_signalStrength;
        $this->_signalStrength = $strength[0];
        return $this;
    }

    public function signalMetadata(?array ...$metadata): array|static
    {
        if ($metadata === []) return $this->_signalMetadata;
        $this->_signalMetadata = $metadata[0] ?? [];
        return $this;
    }

    public function signalSnapshot(): array
    {
        return [
            'payload' => $this->signalSnapshotValue($this->_signalPayload),
            'source' => $this->signalSnapshotValue($this->_signalSource),
            'channel' => $this->_signalChannel,
            'strength' => $this->_signalStrength,
            'metadata' => $this->signalSnapshotValue($this->_signalMetadata),
        ];
    }

    protected function signalSnapshotValue(mixed $value): mixed
    {
        if ($value instanceof IVal) {
            return $this->signalSnapshotValue($value->val());
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if ($value instanceof BackedEnum) {
            return $this->signalSnapshotValue($value->value);
        }

        if ($value instanceof \\JsonSerializable) {
            return $this->signalSnapshotValue($value->jsonSerialize());
        }

        if (is_array($value)) {
            $snapshot = [];
            foreach ($value as $key => $item) {
                $snapshot[$key] = $this->signalSnapshotValue($item);
            }
            return $snapshot;
        }

        if (is_object($value)) {
            if (method_exists($value, 'snapshot')) {
                return $this->signalSnapshotValue($value->snapshot());
            }
            if (method_exists($value, 'toArray')) {
                return $this->signalSnapshotValue($value->toArray());
            }
            if ($value instanceof Stringable) {
                return (string) $value;
            }
            throw new InvalidArgumentException('Snapshots require objects to expose JsonSerializable, snapshot(), toArray(), or Stringable.');
        }

        if (is_resource($value)) {
            throw new InvalidArgumentException('Snapshots cannot contain resources.');
        }

        return $value;
    }
}

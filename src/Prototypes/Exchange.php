<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;

/**
 * Exchange
 *
 * Describes information introduced, changed, or distributed by an Activity.
 * It records exchange semantics but does not perform delivery, transport,
 * queueing, retry, or receipt verification. A consumer owns those mechanisms.
 */
trait Exchange
{
    /** @var array<string, mixed> */
    protected array $_exchange = [];

    public function exchange(?array $exchange = null): array|static
    {
        if ($exchange === null) {
            return $this->_exchange;
        }

        $this->_exchange = $exchange;

        return $this;
    }

    public function exchangeOption(string $name, mixed $value = null): mixed
    {
        if (func_num_args() === 1) {
            return $this->_exchange[$name] ?? null;
        }

        $this->_exchange[$name] = $value;

        return $this;
    }

    public function payload(mixed $payload = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_exchange['payload'] ?? null;
        }

        return $this->exchangeOption('payload', $payload);
    }

    public function result(mixed $result = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_exchange['result'] ?? null;
        }

        return $this->exchangeOption('result', $result);
    }

    public function exchangeContext(mixed $context = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_exchange['context'] ?? null;
        }

        return $this->exchangeOption('context', $context);
    }

    public function exchangeSource(mixed $source = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_exchange['source'] ?? null;
        }

        return $this->exchangeOption('source', $source);
    }

    public function exchangeTarget(mixed $target = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_exchange['target'] ?? null;
        }

        return $this->exchangeOption('target', $target);
    }

    public function channel(?string $channel = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_exchange['channel'] ?? null;
        }

        return $this->exchangeOption('channel', $channel);
    }

    public function deliveryStatus(?string $status = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_exchange['delivery_status'] ?? null;
        }

        return $this->exchangeOption('delivery_status', $status);
    }

    public function receipt(mixed $receipt = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_exchange['receipt'] ?? null;
        }

        return $this->exchangeOption('receipt', $receipt);
    }

    public function persistence(mixed $persistence = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_exchange['persistence'] ?? null;
        }

        return $this->exchangeOption('persistence', $persistence);
    }

    public function ttl(int|float|null $ttl = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_exchange['ttl'] ?? null;
        }

        return $this->exchangeOption('ttl', $ttl);
    }

    public function exchangeSnapshot(): array
    {
        return Arr::toArray($this->_exchange);
    }
}

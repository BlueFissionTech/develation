<?php

namespace BlueFission\\Data\\Storage;

use BlueFission\\IObj;
use BlueFission\\Val;
use BlueFission\\Data\\IMountable;
use BlueFission\\Data\\IsMountable;
use BlueFission\\Connections\\Redis as RedisConnection;
use InvalidArgumentException;

class Redis extends Storage implements IMountable
{
    use IsMountable;

    protected $_defaults = [
        'host' => '127.0.0.1',
        'port' => 6379,
        'timeout' => 2.5,
        'username' => null,
        'password' => null,
        'database' => 0,
        'prefix' => '',
        'key' => null,
        'ttl' => 0,
    ];

    private RedisConnection $_redis;
    private bool $_ownsConnection;

    public function __construct($config = null, ?RedisConnection $connection = null)
    {
        parent::__construct($config);

        $this->_ownsConnection = Val::isNull($connection);
        $this->_redis = $connection ?? new RedisConnection($this->_config);
    }

    public function activate(): IObj
    {
        $this->assertKey();
        $this->_redis->open();
        $this->_source = $this->_redis->connection();

        return parent::activate();
    }

    public function deactivate(): IObj
    {
        if ($this->_ownsConnection) {
            $this->_redis->close();
        }

        return parent::deactivate();
    }

    protected function _read(): void
    {
        $value = $this->_redis->command('get', [$this->storageKey()]);
        $this->_contents = ($value === false || $value === null)
            ? null
            : unserialize($value, ['allowed_classes' => true]);
    }

    protected function _write(): void
    {
        $value = serialize($this->_contents);
        $ttl = (int)$this->config('ttl');

        $success = $ttl > 0
            ? $this->_redis->command('setEx', [$this->storageKey(), $ttl, $value])
            : $this->_redis->command('set', [$this->storageKey(), $value]);

        $this->status($success ? self::STATUS_SUCCESS : self::STATUS_FAILED);
    }

    protected function _delete(): void
    {
        $this->_redis->command('del', [$this->storageKey()]);
        $this->_contents = null;
        $this->status(self::STATUS_SUCCESS);
    }

    private function storageKey(): string
    {
        return $this->_redis->key((string)$this->config('key'));
    }

    protected function mountItems(?string $path, array $options): iterable
    {
        $key = (string)$this->config('key');
        if ($key === '' || ($path !== null && $path !== '' && $path !== $key)) {
            return [];
        }

        $value = $this->_redis->command('get', [$this->storageKey()]);
        if ($value === false || $value === null) {
            return [];
        }

        $payload = @unserialize($value, ['allowed_classes' => true]);
        $offset = max(0, (int)($options['offset'] ?? 0));
        $limit = isset($options['limit']) ? max(0, (int)$options['limit']) : null;
        if ($offset > 0 || $limit === 0) {
            return [];
        }

        return [$key => [
            'id' => $key,
            'name' => $key,
            'type' => 'storage/value',
            'path' => $key,
            'payload' => $payload,
        ]];
    }

    private function assertKey(): void
    {
        if (Val::isNull($this->config('key')) || $this->config('key') === '') {
            throw new InvalidArgumentException('Redis storage requires a non-empty key.');
        }
    }
}

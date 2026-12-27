<?php

namespace BlueFission\\Tests\\Data\\Storage;

use BlueFission\\Data\\Storage\\Memcached;
use PHPUnit\\Framework\\TestCase;

final class MemcachedTest extends TestCase
{
    public function testStorageRoundTripsValuesAndReadsFreshBackendState(): void
    {
        $client = new FakeMemcachedClient();
        $storage = new Memcached(['key' => 'profile'], $client);

        $storage->activate();
        $storage->contents(['name' => 'Ada']);
        $storage->write();

        $this->assertSame(['name' => 'Ada'], $client->values['profile']);

        $client->values['profile'] = ['name' => 'Grace'];
        $storage->contents(null);
        $storage->read();

        $this->assertSame(['name' => 'Grace'], $storage->contents());
    }

    public function testMountPreservesStoredFalseAndDistinguishesMissingKey(): void
    {
        $client = new FakeMemcachedClient();
        $storage = new Memcached(['key' => 'flag'], $client);
        $storage->activate();

        $this->assertSame([], $storage->mountContents());

        $client->values['flag'] = false;
        $items = $storage->mountContents();

        $this->assertSame(['flag'], array_keys($items));
        $this->assertFalse($items['flag']['payload']);
    }

    public function testActivationUsesTheNormalStorageLifecycle(): void
    {
        $storage = new Memcached(['key' => 'profile'], new FakeMemcachedClient());

        $this->assertSame($storage, $storage->activate());
        $this->assertSame($storage, $storage->deactivate());
    }

    public function testWriteFailureIsReported(): void
    {
        $client = new FakeMemcachedClient();
        $client->writeSucceeds = false;
        $storage = new Memcached(['key' => 'profile'], $client);
        $storage->activate();
        $storage->contents('value');
        $storage->write();

        $this->assertSame('Failed.', $storage->status());
    }
}

final class FakeMemcachedClient
{
    public const RES_NOTFOUND = 16;
    public const RES_SUCCESS = 0;

    public array $values = [];
    public bool $writeSucceeds = true;
    private int $resultCode = self::RES_SUCCESS;

    public function addServer(string $host, int $port): bool
    {
        return true;
    }

    public function get(string $key): mixed
    {
        if (!array_key_exists($key, $this->values)) {
            $this->resultCode = self::RES_NOTFOUND;
            return false;
        }

        $this->resultCode = self::RES_SUCCESS;
        return $this->values[$key];
    }

    public function getResultCode(): int
    {
        return $this->resultCode;
    }

    public function set(string $key, mixed $value): bool
    {
        if (!$this->writeSucceeds) {
            return false;
        }

        $this->values[$key] = $value;
        return true;
    }

    public function delete(string $key): bool
    {
        if (!array_key_exists($key, $this->values)) {
            $this->resultCode = self::RES_NOTFOUND;
            return false;
        }

        unset($this->values[$key]);
        $this->resultCode = self::RES_SUCCESS;
        return true;
    }
}

<?php

namespace BlueFission\Data\Storage;

use BlueFission\IObj;
use BlueFission\Data\IMountable;
use BlueFission\Data\IsMountable;
use Memcached as MemcachedClient;

class Memcached extends Storage implements IMountable
{
    use IsMountable;

    protected $_defaults = [
        'host' => '127.0.0.1',
        'port' => 11211,
        'key' => 'storage',
    ];

    protected $_client;
    protected $_key;

    public function __construct($config = null)
    {
        parent::__construct($config);
        $this->_client = new MemcachedClient();
        $this->_client->addServer($this->config('host'), $this->config('port'));
        $this->_key = $this->config('key');
    }

    public function activate(): IObj
    {
        $this->_source = $this->_client->get($this->_key) ?? [];
        return $this;
    }

    public function deactivate(): IObj
    {
        $this->_source = null;
        return $this;
    }

    protected function _read(): void
    {
        $this->_contents = $this->_source;
    }

    protected function _write(): void
    {
        $this->_client->set($this->_key, $this->_contents);
    }

    protected function _delete(): void
    {
        $this->_client->delete($this->_key);
    }

    protected function mountItems(?string $path, array $options): iterable
    {
        $key = (string)$this->_key;
        if ($key === '' || ($path !== null && $path !== '' && $path !== $key)) {
            return [];
        }

        $value = $this->_client->get($key);
        if ($value === false) {
            return [];
        }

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
            'payload' => $value,
        ]];
    }
}

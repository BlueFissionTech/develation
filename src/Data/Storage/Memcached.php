<?php

namespace BlueFission\\Data\\Storage;

use BlueFission\\IObj;
use BlueFission\\Data\\IMountable;
use BlueFission\\Data\\IsMountable;
use InvalidArgumentException;
use RuntimeException;

class Memcached extends Storage implements IMountable
{
    use IsMountable;

    protected $_defaults = [
        'host' => '127.0.0.1',
        'port' => 11211,
        'key' => 'storage',
    ];

    protected object $_client;
    protected string $_key;

    public function __construct($config = null, ?object $client = null)
    {
        parent::__construct($config);

        if ($client === null) {
            if (!class_exists('Memcached')) {
                throw new RuntimeException('Memcached storage requires ext-memcached.');
            }

            $client = new \\Memcached();
        }

        $this->_client = $client;
        $this->_client->addServer($this->config('host'), (int)$this->config('port'));
        $this->_key = (string)$this->config('key');
    }

    public function activate(): IObj
    {
        $this->assertKey();
        $result = $this->fetchValue();
        $this->_source = $result['found'] ? $result['value'] : [];

        return parent::activate();
    }

    public function deactivate(): IObj
    {
        return parent::deactivate();
    }

    protected function _read(): void
    {
        $result = $this->fetchValue();
        $this->_contents = $result['found'] ? $result['value'] : null;
        $this->_source = $this->_contents;
    }

    protected function _write(): void
    {
        $success = $this->_client->set($this->_key, $this->_contents);

        if ($success) {
            $this->_source = $this->_contents;
            $this->status(self::STATUS_SUCCESS);
            return;
        }

        $this->status(self::STATUS_FAILED);
    }

    protected function _delete(): void
    {
        $success = $this->_client->delete($this->_key);

        if ($success || $this->isMissingResult()) {
            $this->_contents = null;
            $this->_source = null;
            $this->status(self::STATUS_SUCCESS);
            return;
        }

        $this->status(self::STATUS_FAILED);
    }

    protected function mountItems(?string $path, array $options): iterable
    {
        $key = $this->_key;
        if ($key === '' || ($path !== null && $path !== '' && $path !== $key)) {
            return [];
        }

        $result = $this->fetchValue();
        if (!$result['found']) {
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
            'payload' => $result['value'],
        ]];
    }

    /**
     * Fetch a value while distinguishing a stored boolean false from a
     * missing key through Memcached's result code.
     *
     * @return array{found: bool, value: mixed}
     */
    private function fetchValue(): array
    {
        $value = $this->_client->get($this->_key);

        return [
            'found' => !($value === false && $this->isMissingResult()),
            'value' => $value,
        ];
    }

    private function isMissingResult(): bool
    {
        $notFound = defined('Memcached::RES_NOTFOUND')
            ? constant('Memcached::RES_NOTFOUND')
            : 16;

        return method_exists($this->_client, 'getResultCode')
            && $this->_client->getResultCode() === $notFound;
    }

    private function assertKey(): void
    {
        if ($this->_key === '') {
            throw new InvalidArgumentException('Memcached storage requires a non-empty key.');
        }
    }
}

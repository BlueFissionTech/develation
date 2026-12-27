<?php

namespace BlueFission\Data\Storage;

use BlueFission\Str;
use BlueFission\IObj;
use BlueFission\Data\IData;
use BlueFission\Data\IMountable;
use BlueFission\Data\IsMountable;
use BlueFission\Net\HTTP;

class Cookie extends Storage implements IData, IMountable
{
    use IsMountable;

    protected $_defaults = [
        'location' => '',
        'name' => 'storage',
        'expire' => '3600',
        'secure' => false,
    ];

    public function activate(): IObj
    {
        $name = $this->config('name') ? (string)$this->config('name') : Str::rand();
        $this->_source = $name;
        $this->_contents = array_key_exists($name, $_COOKIE) ? $_COOKIE[$name] : null;

        parent::activate();
        return $this;
    }

    public function write(): IObj
    {
        $data = $this->_data->size() > 0 ? $this->_data->val() : $this->_contents;
        $value = HTTP::jsonEncode($data);
        if ($value === false || !$this->_source) {
            $this->status(self::STATUS_FAILED);
            return $this;
        }

        $path = (string)$this->config('location');
        $path = $path !== '' ? $path : HTTP::domain();
        $expire = (int)$this->config('expire');
        $secure = (bool)$this->config('secure');

        $success = HTTP::cookie((string)$this->_source, $value, $expire, $path, $secure) === true;
        if ($success) {
            $_COOKIE[$this->_source] = $value;
            $this->_contents = $value;
        }

        $this->status($success ? self::STATUS_SUCCESS : self::STATUS_FAILED);
        return $this;
    }

    public function read(): IObj
    {
        $value = $this->_source ? HTTP::cookie((string)$this->_source) : null;
        if ($value === null) {
            $this->status(self::STATUS_FAILED);
            return $this;
        }

        $decoded = json_decode((string)$value);
        if (json_last_error() === JSON_ERROR_NONE) {
            $value = $decoded;
        }

        $this->contents($value);
        if (is_object($value)) {
            $this->assign($value);
        }
        $this->status(self::STATUS_SUCCESS);
        return $this;
    }

    public function delete(): IObj
    {
        $label = (string)$this->_source;
        if ($label === '') {
            $this->status(self::STATUS_FAILED);
            return $this;
        }

        $path = (string)$this->config('location');
        $path = $path !== '' ? $path : HTTP::domain();
        $success = HTTP::cookie($label, '', -1, $path, (bool)$this->config('secure')) === true;

        unset($_COOKIE[$label]);
        $this->_contents = null;
        $this->status($success ? self::STATUS_SUCCESS : self::STATUS_FAILED);
        return $this;
    }

    protected function mountItems(?string $path, array $options): iterable
    {
        $key = (string)$this->_source;
        if ($key === '' || ($path !== null && $path !== '' && $path !== $key)) {
            return [];
        }

        $value = HTTP::cookie($key);
        if ($value === null || $value === false) {
            return [];
        }

        $decoded = json_decode((string)$value, true);
        $payload = json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
        if (max(0, (int)($options['offset'] ?? 0)) > 0 || (isset($options['limit']) && (int)$options['limit'] === 0)) {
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
}

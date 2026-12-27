<?php

namespace BlueFission\Data\Storage;

use BlueFission\Str;
use BlueFission\IObj;
use BlueFission\Data\IData;
use BlueFission\Data\IMountable;
use BlueFission\Data\IsMountable;
use BlueFission\Net\HTTP;

class Session extends Storage implements IData, IMountable
{
    use IsMountable;

    protected static $_id;

    protected $_defaults = [
        'location' => '',
        'name' => '',
        'expire' => '3600',
        'secure' => false,
    ];

    public function activate(): IObj
    {
        $configuredName = (string)$this->config('name');
        $expire = max(0, (int)$this->config('expire'));
        $path = (string)$this->config('location');
        $secure = (bool)$this->config('secure');

        if (session_status() === PHP_SESSION_DISABLED) {
            $this->_source = null;
            $this->status(self::STATUS_FAILED_INIT);
            return $this;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $name = session_name();

            if ($configuredName !== '' && $configuredName !== $name) {
                $this->_source = null;
                $this->status(self::STATUS_FAILED_INIT);
                return $this;
            }
        } else {
            $name = $configuredName !== '' ? $configuredName : Str::rand();
            $separator = strpos($path, '/');
            $domain = $path !== '' ? substr($path, 0, $separator === false ? strlen($path) : $separator) : HTTP::domain();
            $dir = $separator !== false ? substr($path, $separator) : '/';

            if (session_name($name) === false ||
                session_set_cookie_params([
                    'lifetime' => $expire,
                    'path' => $dir,
                    'domain' => $domain,
                    'secure' => $secure,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]) === false ||
                session_start() === false) {
                $this->_source = null;
                $this->status(self::STATUS_FAILED_INIT);
                return $this;
            }
        }

        $this->_source = $name;
        parent::activate();
        return $this;
    }

    public function write(): IObj
    {
        $data = $this->_data->size() > 0 ? $this->_data->val() : $this->_contents;
        $value = HTTP::jsonEncode($data);
        if ($value === false) {
            $this->status(self::STATUS_FAILED);
            return $this;
        }

        $success = $this->_source !== null && HTTP::session((string)$this->_source, $value) === true;
        $this->status($success ? self::STATUS_SUCCESS : self::STATUS_FAILED);
        return $this;
    }

    public function read(): IObj
    {
        $value = $this->_source !== null ? HTTP::session((string)$this->_source) : null;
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
        $success = $label !== '' && isset($_SESSION) && array_key_exists($label, $_SESSION);
        if ($success) {
            unset($_SESSION[$label]);
        }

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

        $value = HTTP::session($key);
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

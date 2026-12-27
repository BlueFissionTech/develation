<?php

namespace BlueFission\Data\Storage;

use BlueFission\Str;
use BlueFission\Num;
use BlueFission\IObj;
use BlueFission\Data\IData;
use BlueFission\Data\IMountable;
use BlueFission\Data\IsMountable;
use BlueFission\Net\HTTP;

/**
 * Class Cookie
 *
 * This class represents the Cookie storage method and implements the IData interface.
 *
 * @package BlueFission\Data\Storage
 * @implements IData
 */
class Cookie extends Storage implements IData, IMountable
{
    use IsMountable;

    /**
     * Configuration for the cookie, including the name, location, expiration time and security status.
     *
     * @var array
     */
    protected $_defaults = [
        'location' => '',
        'name' => 'storage',
        'expire' => '3600',
        'secure' => false,
    ];

    /**
     * Activates the cookie.
     *
     * @return IObj
     */
    public function activate(): IObj
    {
        $path = $this->config('location');
        $expire = (int)$this->config('expire');
        $cookiesecure = $this->config('secure');
        $name = $this->config('name') ? (string)$this->config('name') : Str::rand();

        if (isset($_COOKIE[$name])) {
            $this->_contents = $_COOKIE[$name];
        } else {
            $_COOKIE[$name] = serialize([]);
            $this->_contents = null;
        }

        $this->_source = isset($_COOKIE[$name]) ? $name : null;

        if (!$this->_source) {
            $this->status(self::STATUS_FAILED_INIT);
        } else {
            $this->status(self::STATUS_SUCCESSFUL_INIT);
        }

        return $this;
    }

    /**
     * Writes data to the cookie.
     *
     * @return IObj
     */
    public function write(): IObj
    {
        $value = HTTP::jsonEncode(!empty($this->_data->val()) ? $this->_data->val() : $this->_contents);
        $label = $this->_source;
        $path = $this->config('location');
        $expire = (int)$this->config('expire');
        $cookiesecure = $this->config('secure');

        $path = ($path) ? $path : HTTP::domain();
        $cookiedie = (Num::isValid($expire)) ? time() + (int)$expire : (int)$expire; //expire in one hour
        $cookiesecure = (bool)$cookiesecure;
        $status = (HTTP::cookie($label, $value, $cookiedie, $path = null, $cookiesecure)) ? self::STATUS_SUCCESS : self::STATUS_FAILED;

        $this->status($status);

        return $this;
    }

    /**
     * Reads the cookie and returns its value.
     *
     * @return IObj
     */
    public function read(): IObj
    {
        $value = HTTP::cookie($this->_source);
        if (function_exists('json_decode') && !empty($value)) {
            $value = json_decode($value);
            $this->contents($value);
            $this->assign((array)$value);
        }

        return $this;
    }

    /**
     * Deletes the cookie.
     *
     * @return IObj
     */
    public function delete(): IObj
    {
        $label = $this->_source;
        unset($_COOKIE[$label]);

        return $this;
    }

    protected function mountItems(?string $path, array $options): iterable
    {
        $key = (string)$this->_source;
        if ($key === '' || ($path !== null && $path !== '' && $path !== $key)) {
            return [];
        }

        $value = HTTP::cookie($key);
        if ($value === null || $value === false || $value === '') {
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

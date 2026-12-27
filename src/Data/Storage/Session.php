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
 * Class Session
 *
 * Represents a session storage mechanism that implements the IData interface.
 */
class Session extends Storage implements IData, IMountable
{
    use IsMountable;

    /**
     * @var string $_id The unique identifier for the session.
     */
    protected static $_id;

    /**
     * @var array $_defaults An array of configuration options for the session.
     * 'location': the path to the session.
     * 'name': the name of the session.
     * 'expire': the time in seconds for the session to expire.
     * 'secure': a boolean indicating if the session should be secure.
     */
    protected $_defaults = [
        'location' => '',
        'name' => '',
        'expire' => '3600',
        'secure' => false,
    ];

    /**
     * Activates the session.
     */
    public function activate(): IObj
    {
        $path = $this->config('location');
        $name = $this->config('name') ? (string)$this->config('name') : Str::rand();
        $expire = (int)$this->config('expire');
        $secure = $this->config('secure');
        $this->_source = $name;
        $id = session_id();
        if ($id == "") {
            $domain = ($path) ? substr($path, 0, strpos($path, '/')) : HTTP::domain();
            $dir = ($path) ? substr($path, strpos($path, '/'), strlen($path)) : '/';
            $cookiedie = (Num::isValid($expire)) ? time() + (int)$expire : (int)$expire; //expire in one hour
            $secure = (bool)$secure;

            session_name($name);
            session_set_cookie_params($cookiedie, $dir, $domain, $secure);
            session_start();

            if (session_id()) {
                $this->_source = $name;
            }
        }

        if (!$this->_source) {
            $this->status(self::STATUS_FAILED_INIT);
        }

        return $this;
    }

    /**
     * Writes data to the session.
     */
    public function write(): IObj
    {
        $value = HTTP::jsonEncode($this->_data->size() > 0 ? $this->_data->val() : $this->_contents);
        $label = $this->_source;
        $path = $this->config('location');
        $expire = (int)$this->config('expire');
        $secure = $this->config('secure');

        $path = ($path) ? $path : HTTP::domain();
        $cookiedie = (Num::isValid($expire)) ? time() + (int)$expire : (int)$expire; //expire in one hour
        $secure = (bool)$secure;
        $status = (HTTP::session($label, $value, $cookiedie, $path, $secure)) ? self::STATUS_SUCCESS : self::STATUS_FAILED;

        $this->status($status);

        return $this;
    }

    /**
     * Reads session data
     *
     * @return IObj
     */
    public function read(): IObj
    {
        $value = HTTP::session($this->_source);

        if ($value && function_exists('json_decode')) {
            $value = json_decode($value);
            $this->contents($value);
            $this->assign((array)$value);
        }

        return $this;
    }

    /**
     * Deletes session data
     *
     * @return IObj
     */
    public function delete(): IObj
    {
        $label = $this->_source;
        unset($_SESSION[$label]);

        return $this;
    }

    protected function mountItems(?string $path, array $options): iterable
    {
        $key = (string)$this->_source;
        if ($key === '' || ($path !== null && $path !== '' && $path !== $key)) {
            return [];
        }

        $value = HTTP::session($key);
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

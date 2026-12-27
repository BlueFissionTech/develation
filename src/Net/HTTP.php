<?php
namespace BlueFission\Net;

use BlueFission\Val;
use BlueFission\Str;
use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\DevElation as Dev;

/**
 * Class HTTP
 * This class provides helper methods for handling HTTP requests and responses.
 */
class HTTP {
	const STATUS_TEXTS = [
		100 => 'Continue',
		101 => 'Switching Protocols',
		200 => 'OK',
		201 => 'Created',
		202 => 'Accepted',
		204 => 'No Content',
		301 => 'Moved Permanently',
		302 => 'Found',
		304 => 'Not Modified',
		400 => 'Bad Request',
		401 => 'Unauthorized',
		403 => 'Forbidden',
		404 => 'Not Found',
		405 => 'Method Not Allowed',
		409 => 'Conflict',
		422 => 'Unprocessable Entity',
		429 => 'Too Many Requests',
		500 => 'Internal Server Error',
		502 => 'Bad Gateway',
		503 => 'Service Unavailable',
	];

	/**
	 * Encode a single URL path segment.
	 *
	 * @param string $segment
	 * @return string
	 */
	static function pathSegment(string $segment): string
	{
		$segment = Str::trim(Str::trim($segment), '/');

		return rawurlencode($segment);
	}

	/**
	 * Parse a URL into normalized component parts.
	 *
	 * @param string $url
	 * @return array|null
	 */
	static function urlParts(string $url): ?array
	{
		$parts = parse_url($url);

		return Arr::is($parts) ? $parts : null;
	}

	/**
	 * Extract a URL scheme.
	 *
	 * @param string $url
	 * @return string|null
	 */
	static function urlScheme(string $url): ?string
	{
		$scheme = parse_url($url, PHP_URL_SCHEME);

		return Str::is($scheme) && Str::isNotEmpty($scheme) ? $scheme : null;
	}

	/**
	 * Extract a URL host.
	 *
	 * @param string $url
	 * @return string|null
	 */
	static function urlHost(string $url): ?string
	{
		$host = parse_url($url, PHP_URL_HOST);

		return Str::is($host) && Str::isNotEmpty($host) ? $host : null;
	}

	/**
	 * Extract a URL path.
	 *
	 * @param string $url
	 * @param bool $trimSeparators
	 * @return string|null
	 */
	static function urlPath(string $url, bool $trimSeparators = false): ?string
	{
		$path = parse_url($url, PHP_URL_PATH);

		if (!Str::is($path)) {
			return null;
		}

		$path = Str::make($path);

		if ($trimSeparators) {
			$path->trim('/');
		}

		return $path->val();
	}

	/**
	 * Extract a URL port.
	 *
	 * @param string $url
	 * @return int|null
	 */
	static function urlPort(string $url): ?int
	{
		$port = parse_url($url, PHP_URL_PORT);

		return Num::is($port) ? Num::int($port) : null;
	}

	/**
	 * Build a normalized HTTP header line.
	 *
	 * @param string $name
	 * @param string $value
	 * @return string
	 */
	static function headerLine(string $name, string $value): string
	{
		return Str::trim($name) . ': ' . Str::trim($value);
	}

	/**
	 * Resolve a standard HTTP status text.
	 *
	 * @param int $code
	 * @return string|null
	 */
	static function statusText(int $code): ?string
	{
		$statuses = Dev::apply('http_status_texts', self::STATUS_TEXTS);

		return Arr::hasKey($statuses, $code) ? $statuses[$code] : null;
	}

	/**
	 * Build an HTTP status line for a known status code.
	 *
	 * @param int $code
	 * @param string $protocol
	 * @return string|null
	 */
	static function statusLine(int $code, string $protocol = 'HTTP/1.1'): ?string
	{
		$text = HTTP::statusText($code);

		if (Val::isNull($text)) {
			return null;
		}

		return Str::trim($protocol) . ' ' . Num::int($code) . ' ' . $text;
	}

	/**
	 * Query function to build a query string from an array of key-value pairs
	 *
	 * @param array $formdata An array of key-value pairs to be used as the query
	 * @param string $numeric_prefix A prefix to be added to numeric keys in the query array
	 * @param string $key A key to be added to the query array
	 * 
	 * @return string A URL-encoded string representation of the query array
	 */
	static function query( $formdata, $numeric_prefix = '', $key = null ) 
	{
		if (function_exists('http_build_query') && Val::isNull( $key ))
		{
			return http_build_query($formdata, $numeric_prefix);
		}
	     $res = Arr::make([]);
	     foreach ((array)$formdata as $k=>$v)
	     {
	         $tmp_key = urlencode((Num::isInt($k) && $numeric_prefix) ? $numeric_prefix.$k : $k);
	         if ($key) $tmp_key = $key.'['.$tmp_key.']';
	         if ( Arr::is($v) || is_object($v) )
	         {
	             $res->push(HTTP::query($v, null /* or $numeric_prefix if you want to add numeric_prefix to all indexes in array*/, $tmp_key));
	         } else {
	             $res->push($tmp_key."=".Str::replace(urlencode($v), '%2F', '/'));
	         }
	         /*
	         If you want, you can write this as one string:
	         $res[] = ( ( is_array($v) || is_object($v) ) ? http_build_query($v, null, $tmp_key) : $tmp_key."=".urlencode($v) );
	         */
	     }
	     $separator = ini_get('arg_separator.output');
	     return $res->join($separator)->val();
	}

	/**
	 * Check if a URL exists
	 * 
	 * @param string $url The URL to be checked
	 * 
	 * @return bool true if the URL exists, false otherwise
	 */
	static function urlExists(string $url): bool
	{

	    $scheme = HTTP::urlScheme($url);
	    
	    if ($scheme === null || Arr::has(['http', 'https'], $scheme) === false) {
	        return false;
	    }
	    
	    $host = HTTP::urlHost($url);
	    $port = HTTP::urlPort($url);

        if (!$host) {
            return false;
        }

        if ($port === null) {
            $port = ($scheme === 'https') ? 443 : 80;
        }

        $timeout = 3.0;
	    $fp = @fsockopen($host, $port, $errno, $errstr, $timeout);
	    if ($fp === false) {
	        return false;
	    }

	    fclose($fp);
	    return true;
	}


	/**
	 * This method returns the domain name of the current website.
	 * If $wholedomain is set to false, it returns the domain name without 'www.'
	 * 
	 * @param bool $wholedomain A flag to determine if the whole domain name should be returned or not.
	 * @return string The domain name of the current website.
	 */
	static function domain( $wholedomain = false )
	{
		$domain = self::serverValue('HTTP_HOST', '');
		if ($domain != '')
		{
			$domain = (Str::make(Str::sub($domain, 0, 4))->lower()->val() == 'www.' && !$wholedomain ) ? Str::sub($domain, 3) : $domain;
			$port = Str::pos($domain, ':');
			$domain = ($port) ? Str::sub($domain, 0, $port) : $domain;
		}
		return $domain; 
	}

	/**
	 * This method returns the URL of the current website.
	 *
	 * @return string The URL of the current website.
	 */
	static function url()
	{
		$url = '';
		if (Arr::hasKey($_SERVER, 'HTTP_HOST') && Arr::hasKey($_SERVER, 'REQUEST_URI')) {
			$url = self::requestScheme() . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";
		}

		return $url;
	}

	/**
	 * This method returns the href value of the current website.
	 * If $href is empty, it returns the current href of the website.
	 * If $doc is set to false, it returns the document root.
	 * 
	 * @param string $href The desired href value to return.
	 * @param bool $doc A flag to determine if the document root or the current href of the website should be returned.
	 * @return string The href value of the current website.
	 */
	static function href($href = '', $doc = true)
	{
	    if (Val::isEmpty($href)) {
	        if (!defined('PAGE_EXTENSION')) define('PAGE_EXTENSION', '.php');
	        $protocol = self::requestProtocol();
	        $host = self::serverValue('HTTP_HOST', '');
	        $request_uri = self::serverValue('REQUEST_URI', '');
	        if ($doc === false) {
	            $href = self::serverValue('DOCUMENT_ROOT', '');
	        } else {
	            $href = $protocol . $host . $request_uri;
	            if (Str::rpos($href, PAGE_EXTENSION)) {
	                $href = Str::sub($href, 0, Str::rpos($href, PAGE_EXTENSION) + Str::len(PAGE_EXTENSION));
	            } elseif (Str::rpos($href, '/')) {
	                $href = Str::sub($href, 0, Str::rpos($href, '/') + Str::len('/'));
	            }
	        }
	    }

	    return $href;
	}


	/**
	 * Function to set or retrieve a cookie.
	 * 
	 * @param string $var 			The name of the cookie.
	 * @param mixed $value 			The value to set for the cookie.
	 * @param int $expire 			The number of seconds for the cookie to expire.
	 * @param string $path 			The path for the cookie to be valid on.
	 * @param boolean $secure 		Indicates whether the cookie should only be sent over secure connections.
	 * 
	 * @return mixed 				The value of the cookie if `$value` is null.
	 * 								True on success, False otherwise.
	 */
	static function cookie($var, $value = null, $expire = null, $path = null, $secure = false)
	{
		if (Val::isNull($value))
			return Arr::hasKey($_COOKIE, $var) ? $_COOKIE[$var] : null;

		$domain = ($path) ? Str::sub($path, 0, Str::pos($path, '/')) : HTTP::domain();
		$dir = ($path) ? Str::sub($path, Str::pos($path, '/'), Str::len($path)) : '/';
		$cookiedie = (Num::isValid($expire)) ? time()+(int)$expire : (int)$expire; //expire in one hour
		$cookiesecure = (bool)$secure;
			
		return setcookie ($var, $value, $cookiedie, $dir, $domain, $cookiesecure);
	}

	/**
	 * Function to set or retrieve a session value.
	 * 
	 * @param string $var 			The name of the session variable.
	 * @param mixed $value 			The value to set for the session variable.
	 * @param int $expire 			The number of seconds for the session to expire.
	 * @param string $path 			The path for the session to be valid on.
	 * @param boolean $secure 		Indicates whether the session should only be sent over secure connections.
	 * 
	 * @return mixed 				The value of the session variable if `$value` is null.
	 * 								True on success, False otherwise.
	 */
	static function session($var, $value = null, $expire = null, $path = null, $secure = false)
	{
		if (Val::isNull($value) )
			return Arr::hasKey($_SESSION ?? [], $var) ? $_SESSION[$var] : null;

		if (session_id() == '')
		{
			$domain = ($path) ? Str::sub($path, 0, Str::pos($path, '/')) : HTTP::domain();
			$dir = ($path) ? Str::sub($path, Str::pos($path, '/'), Str::len($path)) : '/';
			$cookiedie = (Num::isValid($expire)) ? time()+(int)$expire : (int)$expire; //expire in one hour
			$cookiesecure = (bool)$secure;
			
			session_set_cookie_params($cookiedie, $dir, $domain, $cookiesecure);
			session_start();
		}
			
		$_SESSION[$var] = $value;
		
		return array_key_exists($var, $_SESSION);
	}

	/**
	 * Function to encode PHP variables as JSON string
	 *
	 * @param mixed $a
	 * @param int $flags Native JSON encoding options.
	 * @param int $depth Maximum nesting depth.
	 * @return string|false
	 */
	static function jsonEncode($a=false, int $flags=0, int $depth=512)
	{
		if (function_exists('json_encode'))
		{
			return json_encode($a, $flags, $depth);
		}

		return self::jsonEncodeFallback($a, $flags, $depth);
	}

	/**
	 * Encode values without relying on the native JSON extension.
	 *
	 * @param mixed $value
	 * @param int $flags
	 * @param int $depth
	 * @return string|false
	 */
	private static function jsonEncodeFallback($value, int $flags=0, int $depth=512): string|false
	{
		if ($flags !== 0 || $depth !== 512) return false;

		if (Val::isNull($value)) return 'null';
		if ($value === false) return 'false';
		if ($value === true) return 'true';

		if (Num::isFloat($value)) {
			return Str::make((string)$value)->replace(',', '.')->val();
		}

		if (Num::isInt($value)) {
			return (string)$value;
		}

		if (Str::is($value)) {
			return '"' . self::escapeJsonStringFallback($value) . '"';
		}

		$values = Arr::make((array)$value);

		if (array_is_list($values->val())) {
			return '[' . $values
				->map(fn ($item) => self::jsonEncodeFallback($item))
				->join(',')
				->val() . ']';
		}

		return '{' . $values
			->map(fn ($item, $key) => self::jsonEncodeFallback((string)$key) . ':' . self::jsonEncodeFallback($item))
			->join(',')
			->val() . '}';
	}

	/**
	 * Escape a string for the legacy JSON encoder.
	 *
	 * @param string $value
	 * @return string
	 */
	private static function escapeJsonStringFallback(string $value): string
	{
		$escaped = Str::make($value);
		$replacements = Arr::make([
			"\\" => '\\\\',
			'/' => '\\/',
			"\n" => '\\n',
			"\t" => '\\t',
			"\r" => '\\r',
			"\x08" => '\\b',
			"\f" => '\\f',
			'"' => '\"',
		]);

		$replacements->each(fn ($replace, $search) => $escaped->replace($search, $replace));

		return $escaped->val();
	}

	/**
	 * Decode a JSON string with a deterministic fallback value.
	 *
	 * @param string $json
	 * @param bool $assoc
	 * @param mixed $default
	 * @param int $depth Maximum nesting depth.
	 * @param int $flags Native JSON decoding options.
	 * @return mixed
	 */
	static function jsonDecode(string $json, bool $assoc = true, mixed $default = null, int $depth = 512, int $flags = 0): mixed
	{
		$value = json_decode($json, $assoc, $depth, $flags);

		if (($flags & JSON_THROW_ON_ERROR) !== 0) {
			return $value;
		}

		if (json_last_error() !== JSON_ERROR_NONE) {
			return $default;
		}

		return $value;
	}

	/**
	 * Function to redirect to specified URL
	 *
	 * @param string $href
	 * @param array $request_r
	 * @param boolean $ssl
	 * @param string $snapshot
	 * @return void
	 */
	static function redirect($href = '', $request_r = [], $snapshot = '') {
	  $href = HTTP::href($href);
	  $request = ($request_r) ? http_build_query($request_r) : "";
	  $protocol = self::requestProtocol();
	  $href = $protocol . str_replace(['http://', 'https://'], '', $href) . (($request != '') ? "?$request" : "");
	  if ($snapshot != '') HTTP::cookie('href_snapshot', $snapshot);
	  header("Location: $href");
	}

	private static function serverValue(string $key, mixed $default = null): mixed
	{
		return Arr::hasKey($_SERVER, $key) ? $_SERVER[$key] : $default;
	}

	private static function requestScheme(): string
	{
		return self::isSecureRequest() ? 'https' : 'http';
	}

	private static function requestProtocol(): string
	{
		return self::requestScheme() . '://';
	}

	private static function isSecureRequest(): bool
	{
		$server = Arr::make($_SERVER);
		$hasHttps = $server->hasKey('HTTPS') && Val::isNotEmpty($server['HTTPS']) && $server['HTTPS'] !== 'off';
		$hasSecurePort = $server->hasKey('SERVER_PORT') && Num::int($server['SERVER_PORT']) == 443;

		return $hasHttps || $hasSecurePort;
	}
}

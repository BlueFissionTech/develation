<?php

namespace BlueFission\Services;

use BlueFission\Arr;
use BlueFission\Connections\Curl;
use BlueFission\Net\HTTP;
use BlueFission\Str;

/**
 * Base service client for HTTP-backed integrations.
 *
 * Subclasses are expected to configure $_baseUrl, $_apiKey, or $_client as
 * needed and may override target(), get(), or post() for provider-specific
 * transport behavior.
 */
abstract class Client extends Service
{
    protected ?Curl $_curl;
    protected ?string $_baseUrl;
    protected ?string $_apiKey;
    protected $_client;

    public function __construct()
    {
        parent::__construct();

        $this->_curl = new Curl([
            'method' => 'post',
        ]);
        $this->traceChild($this->_curl);
    }

    public function get(string $endpoint = '')
    {
        $trace = $this->beginTrace('client.http.get', ['endpoint_type' => get_debug_type($endpoint), 'endpoint_length' => strlen($endpoint)]);
        try {
            $this->_curl->traceParent($trace);
            $this->_curl->config('method', 'get');
            $this->_curl->config('target', $this->target($endpoint));
            $this->_curl->open();
            $this->_curl->query();

            $response = $this->_curl->result();
            $status = $this->_curl->status();
            $httpCode = $this->_curl->httpCode();
            $this->_curl->close();

            $this->completeTrace($trace, [
                'response_type' => get_debug_type($response),
                'status' => $status,
                'http_status' => $httpCode,
            ]);
            return $response;
        } catch (\Throwable $exception) {
            $this->completeTrace($trace, null, [], $exception);
            throw $exception;
        }
    }

    public function post($data, string $endpoint = '')
    {
        $trace = $this->beginTrace('client.http.post', [
            'endpoint_type' => get_debug_type($endpoint),
            'endpoint_length' => strlen($endpoint),
            'payload_type' => get_debug_type($data),
        ]);
        try {
            $this->_curl->traceParent($trace);
            $this->_curl->config('method', 'post');
            $this->_curl->config('target', $this->target($endpoint));
            $this->_curl->open();
            $this->_curl->query(HTTP::query(Arr::toArray($data)));

            $response = $this->_curl->result();
            $status = $this->_curl->status();
            $httpCode = $this->_curl->httpCode();
            $this->_curl->close();

            $this->completeTrace($trace, [
                'response_type' => get_debug_type($response),
                'status' => $status,
                'http_status' => $httpCode,
            ]);
            return $response;
        } catch (\Throwable $exception) {
            $this->completeTrace($trace, null, [], $exception);
            throw $exception;
        }
    }

    protected function target(string $endpoint = ''): string
    {
        return Arr::make([$this->_baseUrl ?? '', $endpoint])
            ->map(fn ($part) => Str::make($part)->trim()->trim('/')->val())
            ->filter(fn ($part) => Str::make($part)->isNotEmpty())
            ->join('/')
            ->val();
    }
}

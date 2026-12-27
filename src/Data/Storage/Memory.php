<?php

namespace BlueFission\Data\Storage;

use BlueFission\IObj;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\DevElation as Dev;
use BlueFission\Ref;
use BlueFission\Data\IMountable;
use BlueFission\Data\IsMountable;

class Memory extends Storage implements IMountable
{
    use IsMountable;
    protected ?Ref $_stream = null;

    public function __construct($config = null)
    {
        parent::__construct($config);
    }

    public function activate(): IObj
    {
        $mode = $this->config('target') ?? 'memory';
        $handle = fopen('php://'.$mode, 'r+');
        if (!$handle) {
            throw new \RuntimeException("Unable to open php://$mode stream");
        }
        $this->_stream = Ref::resource($handle, ['owned' => true, 'target' => 'php://'.$mode]);
        $this->_source = $this->_stream;

        return parent::activate();
    }

    protected function _disconnect(): void
    {
        if ($this->_stream) {
            $this->_stream->close();
        }
    }

    protected function _read(): void
    {
        $handle = $this->_stream?->unwrap();
        if (!Ref::is($handle)) {
            $this->_contents = [];
            return;
        }

        rewind($handle);
        $contents = $this->_stream->read();

        $contents = Dev::apply(null, $contents);

        $this->_contents = $contents ? json_decode($contents, true) : [];
    }

    protected function _write(): void
    {
        $handle = $this->_stream?->unwrap();
        if (!Ref::is($handle)) {
            return;
        }

        ftruncate($handle, 0);
        rewind($handle);

        $contents = Dev::apply(null, $this->_contents);
        
        $this->_stream->write(json_encode($contents));
    }

    protected function _delete(): void
    {
        $handle = $this->_stream?->unwrap();
        if (!Ref::is($handle)) {
            return;
        }

        ftruncate($handle, 0);
        rewind($handle);
    }

    /**
     * Expose decoded stream contents while preserving the stream's current
     * position and the storage object's cached contents.
     */
    protected function mountItems(?string $path, array $options): iterable
    {
        $handle = $this->_stream?->unwrap();
        if (!is_resource($handle)) {
            return [];
        }

        $position = ftell($handle);
        if (!rewind($handle)) {
            return [];
        }

        try {
            $encoded = stream_get_contents($handle);
        } finally {
            if ($position !== false) {
                fseek($handle, $position);
            }
        }

        if (!is_string($encoded) || $encoded === '') {
            return [];
        }

        $decoded = json_decode($encoded, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [];
        }

        $records = is_array($decoded) ? $decoded : ['value' => $decoded];
        if ($path !== null && $path !== '') {
            if (!array_key_exists($path, $records)) {
                return [];
            }

            $records = [$path => $records[$path]];
        }

        $offset = max(0, (int)($options['offset'] ?? 0));
        $limit = isset($options['limit']) ? max(0, (int)$options['limit']) : null;
        $records = array_slice($records, $offset, $limit, true);

        $items = [];
        foreach ($records as $key => $value) {
            $id = (string)$key;
            $items[$id] = [
                'id' => $id,
                'name' => $id,
                'type' => 'storage/record',
                'path' => $id,
                'payload' => $value,
            ];
        }

        return $items;
    }
}

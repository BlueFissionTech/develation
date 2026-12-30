<?php

namespace BlueFission\Data\Storage;

use BlueFission\Arr;
use BlueFission\IObj;
use BlueFission\Data\IMountable;
use BlueFission\Data\IsMountable;
use BlueFission\Connections\Database\MongoLink;
use Traversable;

/**
 * MongoDB document storage and collection traversal.
 */
class Mongo extends Storage implements IMountable
{
    use IsMountable;

    protected $_defaults = [
        'location' => '',
        'name' => '',
    ];

    public function activate(): IObj
    {
        return $this->traceStorageOperation('activate', fn () => $this->performActivate());
    }

    protected function performActivate(): IObj
    {
        $connection = new MongoLink();
        $this->traceChild($connection);
        $connection->traceParent($this->traceActive());
        if ($this->config('location')) {
            $connection->database($this->config('location'));
        }

        // MongoLink does not lazily connect when find() is called. Establish
        // the connection here so Storage activation reflects real readiness.
        $connection->open();
        if ($connection->status() !== MongoLink::STATUS_CONNECTED) {
            $this->_source = null;
            $this->status(self::STATUS_FAILED_INIT);
            return $this;
        }

        $this->_source = $connection;

        return parent::activate();
    }

    public function read(): IObj
    {
        return $this->traceStorageOperation('read', fn () => $this->performRead());
    }

    protected function performRead(): IObj
    {
        $db = $this->_source;
        $collection = (string)$this->config('name');

        if (!$db || $collection === '') {
            $this->status(self::STATUS_FAILED_INIT);
            return $this;
        }

        $db->config('collection', $collection);
        $db->find($collection, $this->_data);
        $cursor = $db->result();

        if ($cursor === false) {
            $this->status($db->status() ?: self::STATUS_FAILED);
            return $this;
        }

        $documents = $this->documents($cursor);
        $this->_result = $documents;
        if (isset($documents[0])) {
            $this->assign($documents[0]);
        } else {
            $this->assign([]);
        }

        $this->status(self::STATUS_SUCCESS);
        return $this;
    }

    public function delete(): IObj
    {
        return $this->traceStorageOperation('delete', fn () => $this->performDelete());
    }

    protected function performDelete(): IObj
    {
        $db = $this->_source;
        if ($db) {
            $collection = (string)$this->config('name');
            $db->config('collection', $collection);
            $db->delete($collection, $this->_data);
            $this->_result = $db->result();
            $this->status($this->_result !== false ? self::STATUS_SUCCESS : ($db->status() ?: self::STATUS_FAILED));
        }
        return $this;
    }

    public function write(): IObj
    {
        return $this->traceStorageOperation('write', fn () => $this->performWrite());
    }

    protected function performWrite(): IObj
    {
        $db = $this->_source;
        if ($db) {
            $db->config('collection', (string)$this->config('name'));
            $db->query($this->_data);
            $this->_result = $db->result();
            if ($this->_result !== false) {
                $this->_last_row_affected = $db->lastRow();
            }
            $this->status($this->_result !== false ? self::STATUS_SUCCESS : ($db->status() ?: self::STATUS_FAILED));
        }
        return $this;
    }

    public function mapReduce($map, $reduce, $output, $action = null)
    {
        return $this->_source?->mapReduce($map, $reduce, $output, $action);
    }

    public function contents($data = null): mixed
    {
        if (func_num_args() > 0) {
            parent::contents($data);
            return $this;
        }

        return $this->_result ?? parent::contents();
    }

    /**
     * Mount documents matching the configured filter. A path addresses an
     * individual document by its MongoDB _id value.
     */
    protected function mountItems(?string $path, array $options): iterable
    {
        $db = $this->_source;
        $collection = (string)$this->config('name');
        if (!$db || $collection === '') {
            return [];
        }

        $filter = $options['filter'] ?? $this->_data;
        $filter = Arr::is($filter) ? Arr::toArray($filter) : [];
        if ($path !== null && $path !== '') {
            $filter['_id'] = $this->mountIdentifier($path, $options);
        }

        $db->config('collection', $collection);
        $db->find($collection, $filter);
        $cursor = $db->result();
        if ($cursor === false || $cursor === null) {
            return [];
        }

        $documents = $this->documents($cursor);
        $offset = max(0, (int)($options['offset'] ?? 0));
        $limit = isset($options['limit']) ? max(0, (int)$options['limit']) : null;
        $documents = array_slice($documents, $offset, $limit);

        $items = [];
        foreach ($documents as $index => $document) {
            $id = isset($document['_id']) ? (string)$document['_id'] : (string)($offset + $index);
            $items[$id] = [
                'id' => $id,
                'name' => $id,
                'type' => 'database/document',
                'path' => $id,
                'payload' => $document,
            ];
        }

        return $items;
    }

    /**
     * MongoDB creates ObjectId values by default. Convert 24-character
     * hexadecimal paths accordingly, while allowing callers to force string
     * identifiers with id_type=string.
     */
    private function mountIdentifier(string $path, array $options): mixed
    {
        $type = strtolower((string)($options['id_type'] ?? 'auto'));
        if ($type === 'string') {
            return $path;
        }

        if (
            in_array($type, ['auto', 'objectid'], true)
            && preg_match('/^[a-f0-9]{24}$/i', $path)
            && class_exists('MongoDB\\BSON\\ObjectId')
        ) {
            $class = 'MongoDB\\BSON\\ObjectId';
            return new $class($path);
        }

        return $path;
    }

    private function documents(mixed $result): array
    {
        if (is_object($result) && method_exists($result, 'toArray')) {
            $result = $result->toArray();
        } elseif ($result instanceof Traversable) {
            $result = iterator_to_array($result, false);
        }

        if (!is_array($result)) {
            return [];
        }

        $documents = [];
        foreach ($result as $document) {
            if ($document instanceof Traversable) {
                $document = iterator_to_array($document);
            } elseif (is_object($document)) {
                $document = get_object_vars($document);
            }
            if (is_array($document)) {
                $documents[] = $document;
            }
        }

        return $documents;
    }
}

<?php
namespace BlueFission\Data\Storage;

use BlueFission\IObj;
use BlueFission\Data\IMountable;
use BlueFission\Data\IsMountable;

class Local extends Storage implements IMountable {
    use IsMountable;
    protected $_data = [];

    public function activate(): IObj {
        $this->_source = &$this->_data;
        return $this;
    }

    protected function _read(): void {
        $this->_contents = $this->_source;
    }

    protected function _write(): void {
        $this->_source = $this->_contents;
    }

    protected function _delete(): void {
        $this->_source = null;
    }

    /**
     * Expose the current in-process records without changing their stored values.
     *
     * A non-empty path addresses one top-level key. Offset and limit apply to
     * the resulting record set.
     */
    protected function mountItems(?string $path, array $options): iterable
    {
        if (!is_array($this->_source)) {
            return [];
        }

        $records = $this->_source;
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

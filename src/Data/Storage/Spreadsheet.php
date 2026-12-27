<?php

namespace BlueFission\Data\Storage;

use BlueFission\IObj;
use BlueFission\Data\IData;
use BlueFission\Data\IMountable;
use BlueFission\Data\IsMountable;

/**
 * CSV-backed tabular storage. The first row is treated as the column header.
 */
class Spreadsheet extends Storage implements IData, IMountable
{
    use IsMountable;

    private int $_index = 0;
    private ?string $_filePath = null;

    protected $_defaults = [
        'location' => '',
        'name' => '',
        'delimiter' => ',',
        'enclosure' => '"',
        'escape' => '\\',
        'headers' => true,
    ];

    public function activate(): IObj
    {
        $location = (string)$this->config('location');
        $name = (string)$this->config('name');

        if ($location !== '' && is_file($location)) {
            $this->_filePath = $location;
        } elseif ($name !== '') {
            $this->_filePath = rtrim($location !== '' ? $location : getcwd(), DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR . $name;
        } else {
            $this->_filePath = null;
        }

        if ($this->_filePath === null || (!is_file($this->_filePath) && !is_dir(dirname($this->_filePath)))) {
            $this->_source = null;
            $this->status(self::STATUS_FAILED_INIT);
            return $this;
        }

        if (!is_file($this->_filePath)) {
            if (@file_put_contents($this->_filePath, '') === false) {
                $this->_source = null;
                $this->status(self::STATUS_FAILED_INIT);
                return $this;
            }
        }

        $this->loadRows();
        $this->status(self::STATUS_SUCCESSFUL_INIT);
        return $this;
    }

    public function read(): IObj
    {
        $rows = is_array($this->_source) ? $this->_source : [];
        if (!array_key_exists($this->_index, $rows)) {
            $this->assign([]);
            return $this;
        }

        $row = $rows[$this->_index];
        if (is_array($row)) {
            $this->assign($row);
        }
        return $this;
    }

    public function write(): IObj
    {
        if ($this->_filePath === null) {
            $this->status(self::STATUS_FAILED_INIT);
            return $this;
        }

        if ($this->_contents !== null) {
            $this->_source = is_array($this->_contents) ? $this->_contents : [];
        }

        $rows = is_array($this->_source) ? $this->_source : [];
        $handle = @fopen($this->_filePath, 'wb');
        if (!$handle) {
            $this->status(self::STATUS_FAILED);
            return $this;
        }

        try {
            foreach ($rows as $row) {
                if (is_array($row)) {
                    fputcsv(
                        $handle,
                        array_values($row),
                        (string)$this->config('delimiter'),
                        (string)$this->config('enclosure'),
                        (string)$this->config('escape')
                    );
                }
            }
        } finally {
            fclose($handle);
        }

        $this->_contents = $this->_source;
        $this->status(self::STATUS_SUCCESS);
        return $this;
    }

    public function delete(): IObj
    {
        if (is_array($this->_source) && array_key_exists($this->_index, $this->_source)) {
            array_splice($this->_source, $this->_index, 1);
            $this->_index = min($this->_index, max(0, count($this->_source) - 1));
        }
        return $this;
    }

    public function index($index = null)
    {
        if ($index !== null) {
            $index = (int)$index;
            if ($index >= 0 && $index < count((array)$this->_source)) {
                $this->_index = $index;
            }
        }
        return $this->_index;
    }

    private function inbounds(): bool
    {
        return $this->_index >= 0 && $this->_index < count((array)$this->_source);
    }

    public function next(): void
    {
        if ($this->_index + 1 < count((array)$this->_source)) {
            $this->_index++;
        }
    }

    public function previous(): void
    {
        if ($this->_index > 0) {
            $this->_index--;
        }
    }

    protected function mountItems(?string $path, array $options): iterable
    {
        $rows = is_array($this->_source) ? $this->_source : [];
        $headersEnabled = (bool)$this->config('headers');
        $headers = $headersEnabled && isset($rows[0]) && is_array($rows[0])
            ? array_map('strval', $rows[0])
            : [];

        $records = [];
        $start = $headersEnabled && $headers ? 1 : 0;
        for ($i = $start; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (!is_array($row)) {
                continue;
            }

            if ($headers) {
                $payload = [];
                foreach (array_values($row) as $column => $value) {
                    $key = $headers[$column] ?? (string)$column;
                    $payload[$key] = $value;
                }
            } else {
                $payload = array_values($row);
            }
            $records[(string)$i] = $payload;
        }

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
        foreach ($records as $key => $payload) {
            $id = (string)$key;
            $items[$id] = [
                'id' => $id,
                'name' => $id,
                'type' => 'storage/record',
                'path' => $id,
                'payload' => $payload,
            ];
        }
        return $items;
    }

    private function loadRows(): void
    {
        $rows = [];
        $handle = @fopen($this->_filePath, 'rb');
        if ($handle) {
            try {
                while (($row = fgetcsv(
                    $handle,
                    0,
                    (string)$this->config('delimiter'),
                    (string)$this->config('enclosure'),
                    (string)$this->config('escape')
                )) !== false) {
                    $rows[] = $row;
                }
            } finally {
                fclose($handle);
            }
        }
        $this->_source = $rows;
        $this->_contents = $rows;
        $this->_index = 0;
    }
}

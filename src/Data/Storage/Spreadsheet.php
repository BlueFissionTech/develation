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


    /**
     * Read and validate the first logical CSV record without consuming a later
     * record or allowing the first record to exceed the supplied byte limit.
     */
    public static function firstCsvRecordBounded(
        string $path,
        int $maxBytes,
        string $delimiter = ',',
        string $enclosure = '"',
        string $escape = '',
        bool $stripBom = false
    ): ?array {
        if ($maxBytes < 0) {
            throw new \InvalidArgumentException('The byte limit cannot be negative.');
        }

        if (
            strlen($delimiter) !== 1
            || strlen($enclosure) !== 1
            || $delimiter === $enclosure
            || ($escape !== '' && strlen($escape) !== 1)
            || $escape === $delimiter
            || $escape === $enclosure
        ) {
            throw new \InvalidArgumentException('Invalid CSV dialect.');
        }

        $isStreamTarget = preg_match('/^[a-z][a-z0-9+.-]*:\\/\\//i', $path) === 1;
        if ($isStreamTarget || (file_exists($path) && !is_file($path))) {
            throw new \InvalidArgumentException('The CSV target must be a regular file.');
        }

        if (!is_file($path)) {
            throw new \RuntimeException('The CSV file does not exist.');
        }

        $size = filesize($path);
        if ($size === false) {
            throw new \UnexpectedValueException('Unable to determine the CSV file size.');
        }

        $handle = @fopen($path, 'rb');
        if (!$handle) {
            throw new \RuntimeException('Unable to open the CSV file.');
        }

        try {
            $bytesRead = 0;
            $field = '';
            $row = [];
            $state = 'start';

            // Detect a UTF-8 BOM without reading beyond the byte budget.
            if ($maxBytes >= 3 && $size >= 3) {
                $prefix = fread($handle, 3);
                if ($prefix === "\xef\xbb\xbf") {
                    $bytesRead = 3;
                    if (!$stripBom) {
                        $field = $prefix;
                    }
                } else {
                    rewind($handle);
                }
            }

            while (true) {
                if ($bytesRead >= $maxBytes) {
                    if ($size > $bytesRead) {
                        throw new \LengthException('The first CSV record exceeds the byte limit.');
                    }
                    $char = false;
                } else {
                    $char = fgetc($handle);
                    if ($char !== false) {
                        $bytesRead++;
                    }
                }

                if ($char === false) {
                    if ($state === 'quoted') {
                        throw new \DomainException('The first CSV record contains an unterminated quoted field.');
                    }

                    if ($bytesRead === 0) {
                        return null;
                    }

                    $row[] = $field;
                    return $row;
                }

                if ($state === 'quoted') {
                    if ($escape !== '' && $char === $escape) {
                        if ($bytesRead >= $maxBytes || $size <= $bytesRead) {
                            throw new \DomainException('The first CSV record ends with an incomplete escape sequence.');
                        }

                        $escaped = fgetc($handle);
                        if ($escaped === false) {
                            throw new \DomainException('The first CSV record ends with an incomplete escape sequence.');
                        }
                        $bytesRead++;

                        if ($escaped !== $enclosure && $escaped !== $escape) {
                            throw new \DomainException('The first CSV record contains an invalid escape sequence.');
                        }

                        $field .= $escaped;
                        continue;
                    }

                    if ($char === $enclosure) {
                        $state = 'closed';
                    } else {
                        $field .= $char;
                    }
                    continue;
                }

                if ($state === 'closed') {
                    if ($char === $enclosure) {
                        $field .= $enclosure;
                        $state = 'quoted';
                        continue;
                    }

                    if ($char === $delimiter) {
                        $row[] = $field;
                        $field = '';
                        $state = 'start';
                        continue;
                    }

                    if ($char === "\n") {
                        $row[] = $field;
                        return $row;
                    }

                    if ($char === "\r") {
                        if ($bytesRead >= $maxBytes && $size > $bytesRead) {
                            throw new \LengthException('The first CSV record exceeds the byte limit.');
                        }
                        if ($size > $bytesRead) {
                            $next = fgetc($handle);
                            if ($next === "\n") {
                                $bytesRead++;
                                if ($bytesRead > $maxBytes) {
                                    throw new \LengthException('The first CSV record exceeds the byte limit.');
                                }
                            } elseif ($next !== false) {
                                fseek($handle, -1, SEEK_CUR);
                            }
                        }
                        $row[] = $field;
                        return $row;
                    }

                    throw new \DomainException('Unexpected data follows a closing CSV enclosure.');
                }

                if ($char === $delimiter) {
                    $row[] = $field;
                    $field = '';
                    $state = 'start';
                    continue;
                }

                if ($char === "\n") {
                    $row[] = $field;
                    return $row;
                }

                if ($char === "\r") {
                    if ($bytesRead >= $maxBytes && $size > $bytesRead) {
                        throw new \LengthException('The first CSV record exceeds the byte limit.');
                    }
                    if ($size > $bytesRead) {
                        $next = fgetc($handle);
                        if ($next === "\n") {
                            $bytesRead++;
                            if ($bytesRead > $maxBytes) {
                                throw new \LengthException('The first CSV record exceeds the byte limit.');
                            }
                        } elseif ($next !== false) {
                            fseek($handle, -1, SEEK_CUR);
                        }
                    }
                    $row[] = $field;
                    return $row;
                }

                if ($state === 'start' && $char === $enclosure) {
                    $state = 'quoted';
                    continue;
                }

                if ($char === $enclosure) {
                    throw new \DomainException('A CSV enclosure appeared inside an unquoted field.');
                }

                $field .= $char;
                $state = 'unquoted';
            }
        } finally {
            fclose($handle);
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

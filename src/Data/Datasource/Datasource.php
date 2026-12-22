<?php

namespace BlueFission\Data\Datasource;

use BlueFission\Num;
use BlueFission\Arr;
use BlueFission\IObj;
use BlueFission\Data\Data;
use BlueFission\Data\IData;
use BlueFission\Data\IsMountable;
use BlueFission\Data\IMountable;

/**
 * Class Datasource
 *
 * The Datasource class extends the base Data class and implements the IData interface.
 * It provides an abstract representation of a data source and implements basic read, write, delete and navigation operations.
 *
 * @package BlueFission\Data\Datasource
 *
 */
class Datasource extends Data implements IData, IMountable
{
    use IsMountable;
    /**
     * The current index in the collection of data.
     *
     * @var int $_index
     */
    private $_index;

    /**
     * The collection of data being managed by the Datasource.
     *
     * @var array $_collection
     */
    private $_collection;

    /**
     * Datasource constructor.
     *
     * @param null $config
     */
    public function __construct($config = null)
    {
        parent::__construct($config);
        $this->_index = -1;
        $this->_collection = [];
    }

    /**
     * Reads the current data record from the collection.
     *
     * @return IObj
     */
    /**
     * Expose the in-memory collection through the mountable source contract.
     * A supplied path addresses one collection key; otherwise original keys are preserved.
     *
     * @return iterable
     */
    protected function mountItems(?string $path, array $options): iterable
    {
        $items = $this->_collection;

        if ($path !== null && $path !== '') {
            return Arr::hasKey($items, $path) ? [$path => $items[$path]] : [];
        }

        $offset = Num::max(0, (int)($options['offset'] ?? 0));
        $limit = isset($options['limit']) ? Num::max(0, (int)$options['limit']) : null;

        return array_slice($items, $offset, $limit, true);
    }

    public function read(): IObj
    {
        $this->assign($this->_collection[ $this->_index ]);

        return $this;
    }

    /**
     * Writes the current data record to the collection.
     *
     * @return IObj
     */
    public function write(): IObj
    {
        $this->_collection[ $this->_index ] = $this->_data;

        return $this;
    }

    /**
     * Deletes the current data record from the collection.
     *
     * @return IObj
     */
    public function delete(): IObj
    {
        unset($this->_collection[ $this->_index ]);

        return $this;
    }

    /**
     * Returns the contents of the current data record.
     *
     * @return string
     */
    public function contents($data = null): mixed
    {
        if ($data !== null) {
            return $this->assign($data);
        }

        return serialize($this->_data);
    }

    /**
     * Sets the current index in the collection of data.
     *
     * @param int $index
     * @return int
     */
    public function index($index = 0)
    {
        if ($index && $this->inbounds($index)) {
            $this->_index = $index;
        }
        return $this->_index;
    }

    /**
     * Check if the specified index is within the bounds of the data collection.
     *
     * @param int|null $index
     * @return bool
     */
    private function inbounds($index = null)
    {
        $index = Num::isValid($index) ? $index : $this->_index;
        return ($index <= Arr::size($this->_collection) && $index >= 0);
    }

    /**
     * Increments the current index in the collection of data.
     *
     * @return void
     */
    public function next()
    {
        if ($this->inbounds()) {
            $this->_index++;
        }
    }

    /**
     * Decrements the internal index by 1, if the index is within the bounds of the collection
     *
     * @return void
     */
    public function previous()
    {
        if ($this->inbounds()) {
            $this->_index--;
        }
    }
}

<?php

namespace BlueFission\Data;

use BlueFission;
use BlueFission\Behavioral\Dispatches;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Collections\ICollection;
use BlueFission\Collections\Hierarchical;
use BlueFission\Data\Support\ResolvesFilesystemPath;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\DevElation as Dev;
use BlueFission\Val;
use BlueFission\Data\Exceptions\UnboundBlobException;

/**
 * Class File
 *
 * Represents a virtual file that can read from or write to an underlying storage system.
 * Supports dispatch behavior and hierarchical structure.
 *
 * @package BlueFission\Data
 */
use BlueFission\Data\Exceptions\FileReadException;

class File extends Hierarchical implements IDispatcher, IBlob
{
    use Dispatches {
        Dispatches::__construct as private __dispatchesConstruct;
    }
    use ResolvesFilesystemPath;

    /**
     * The contents of the file.
     *
     * @var string
     */
    private $_contents;

    /**
     * The character used to separate path segments.
     */
    public const PATH_SEPARATOR = DIRECTORY_SEPARATOR;

    /**
     * File constructor.
     *
     * Initializes the hierarchy and dispatch system.
     */
    public function __construct()
    {
        parent::__construct(); // Set up hierarchy
        $this->__dispatchesConstruct(); // Initialize Dispatches trait
    }


    /** Bind a persistence resource; the IGlob owns target configuration. */
    public function bind(IGlob $glob): self
    {
        $this->_root = $glob;
        return $this;
    }

    public function isBound(): bool
    {
        return $this->_root instanceof IGlob;
    }

    private function requireGlob(): IGlob
    {
        if (!$this->_root instanceof IGlob) {
            $message = 'This File is buffer-only; bind an IGlob before reading or writing.';
            $this->trigger(Event::FAILURE);
            throw new UnboundBlobException($message);
        }
        return $this->_root;
    }

    /**
     * Get or set the contents of the file.
     *
     * @param string|null $data If provided, sets the file contents. If null, returns current contents.
     * @return string|self
     */
    public function contents($data = null): mixed
    {
        if (Val::isNull($data)) {
            return $this->_contents;
        }

        $this->_contents = $data;
        return $this;
    }

    /**
     * Check whether a filesystem file target exists without creating it.
     *
     * @param string|null $path
     * @return bool
     */
    public function exists(?string $path = null): bool
    {
        $target = $this->targetPath($path, static::PATH_SEPARATOR);
        $exists = FileSystem::fileExists($target);

        return (bool)Dev::apply('_out', $exists);
    }

    /**
     * Check whether a filesystem file target exists and is readable.
     *
     * @param string|null $path
     * @return bool
     */
    public function isReachable(?string $path = null): bool
    {
        $target = $this->targetPath($path, static::PATH_SEPARATOR);
        $isReachable = FileSystem::fileExists($target) && FileSystem::isReadable($target);

        return (bool)Dev::apply('_out', $isReachable);
    }

    /**
     * Append content to the file.
     *
     * @param string $data Content to append.
     * @return ICollection Returns self for chaining.
     */
    public function append($data): ICollection
    {
        $this->_contents .= $data;
        return $this;
    }

    /**
     * Read content and metadata from the storage backend into this file.
     *
     * @return ICollection Returns self for chaining.
     */
    public function read(): ICollection
    {
        $glob = $this->requireGlob();
        $glob->read();
        $contents = $glob->contents();
        if (!is_string($contents)) {
            throw new FileReadException('The bound IGlob did not return readable string content.');
        }
        $this->contents($contents);
        return $this;
    }

    /** Persist the buffer as a byte-exact replacement through IGlob. */
    public function write(): ICollection
    {
        $glob = $this->requireGlob();
        $contents = $this->contents();
        if (!is_string($contents)) {
            throw new \InvalidArgumentException('File contents must be a string before writing.');
        }
        $glob->replace($contents);
        return $this;
    }
}

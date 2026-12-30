<?php
namespace BlueFission\Data\Storage;

use BlueFission\Val;
use BlueFission\Str;
use BlueFission\Arr;
use BlueFission\IObj;
use BlueFission\Net\HTTP;
use BlueFission\Data\IData;
use BlueFission\Data\FileSystem;
use BlueFission\Data\IsMountable;
use BlueFission\Data\IMountable;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\DevElation as Dev;

class Disk extends Storage implements IData, IMountable
{
    use IsMountable;

	/**
	 * Holds the configuration data for the disk storage object.
	 * 
	 * @var array 
	 */
	protected $_default = [ 
		'location'=>null, 
		'name'=>null 
	];

	/** Whether the cached contents came from a JSON object read. */
	protected bool $_contentsFromRead = false;

	/** A FileSystem save event, not the fluent write return, confirms a write. */
	private ?object $_observedWriteSource = null;
	private bool $_sourceWriteConfirmed = false;
	private ?object $_observedReadSource = null;
	private bool $_sourceReadConfirmed = false;
	private ?object $_observedDeleteSource = null;
	private bool $_sourceDeleteConfirmed = false;

	public function contents($data = null): mixed
	{
		if (!Val::isNull($data)) {
			$this->_contentsFromRead = false;
		}

		return parent::contents($data);
	}
	
	/**
	 * Activates the disk storage object.
	 * 
	 * @return IObj
	 */
	public function activate( ): IObj
	{
		// A repeated activation owns the previous source and must release its handle.
		if ($this->_source !== null) {
			$this->deactivate();
		}

		$path = Str::make((string)($this->config('location') ?? sys_get_temp_dir()));
		$name = Str::make((string)($this->config('name') ?? ''));

		if ($name->isEmpty())	{
			$name->val(basename(tempnam($path->val(), 'store_')));
		}

		$filesystem = new FileSystem( [
			'mode'=>'c+',
			'filter'=>'file',
			'root'=>$path->val()
		] );

		$filesystem->filename = $name->val();
		$filesystem
		->when(Event::CONNECTED, (function ($b, $m) use ($filesystem) {
			$this->_source = $filesystem;

			$this->status( self::STATUS_SUCCESSFUL_INIT );
		})->bindTo($this, $this))
		->when(Event::FAILURE, (function ($b, $m) {
			if ( $m->when == Action::CONNECT ) {
				$this->status( self::STATUS_FAILED_INIT );
				return;
			}
			error_log('Failed: ' . $m->info);
		})->bindTo($this, $this))
		->when(Event::ERROR, (function ($b, $m) {
			if ( $m->when == Action::CONNECT ) {
				$this->status( self::STATUS_FAILED_INIT );
				return;
			}
			error_log('Error: ' . $m->info);
		})->bindTo($this, $this))
		->open();

		return parent::activate();
	}
	
	/**
	 * Writes data to disk storage object.
	 * 
	 * @return void
	 */
	protected function _write(): void
	{
		$source = $this->_source;
		$status = self::STATUS_FAILED;
		if (!$source) {
			$this->status( $status );
			return;
		}

		$unsupportedExplicitContents = !$this->_contentsFromRead
			&& (is_array($this->_contents)
				|| (is_object($this->_contents) && !($this->_contents instanceof \Stringable)));
		if ($this->_contentsFromRead) {
			$data = HTTP::jsonEncode((object)$this->_data->val());
		} elseif ($this->_contents === '' || !Val::isEmpty($this->_contents)) {
			// An explicitly supplied empty string replaces the file with empty bytes.
			$data = $this->_contents;
		} else {
			$data = HTTP::jsonEncode($this->_data->val());
		}

		$data = Dev::apply(null, $data);
		if ($unsupportedExplicitContents || is_array($data)
			|| (is_object($data) && !($data instanceof \Stringable))) {
			$this->status(self::STATUS_FAILED);
			$this->perform(
				[Event::ACTION_FAILED, Event::FAILURE],
				new Meta(when: Action::SAVE, info: 'Disk cannot write array or non-stringable object contents; use fields for JSON objects.')
			);
			return;
		}

		if ($this->_observedWriteSource !== $source) {
			$source->when(Event::SAVED, function (): void {
				$this->_sourceWriteConfirmed = true;
			});
			$this->_observedWriteSource = $source;
		}

		$this->_sourceWriteConfirmed = false;
		$source->flush()->contents($data)->write();
		if (!$this->_sourceWriteConfirmed) {
			$this->status(self::STATUS_FAILED);
			$this->perform(
				[Event::ACTION_FAILED, Event::FAILURE],
				new Meta(when: Action::SAVE, info: 'Disk source did not confirm the write.')
			);
			return;
		}

		$this->status(self::STATUS_SUCCESS);
	}
	
	/**
	 * Reads data from disk storage object.
	 * 
	 * @return void 
	 */
	protected function _read(): void
	{	
		$source = $this->_source;
		if (!$source) {
			$status = self::STATUS_FAILED;
			$this->status( $status );

			return;
		}
		if ($this->_observedReadSource !== $source) {
			$source->when(Event::READ, function (): void {
				$this->_sourceReadConfirmed = true;
			});
			$this->_observedReadSource = $source;
		}

		$this->_sourceReadConfirmed = false;
		$source->read();
		if (!$this->_sourceReadConfirmed) {
			$this->status(self::STATUS_FAILED);
			$this->perform(
				[Event::ACTION_FAILED, Event::FAILURE],
				new Meta(when: Action::READ, info: 'Disk source did not confirm the read.')
			);
			return;
		}

		$value = $source->contents();

		$value = Dev::apply(null, $value);

		$invalidJson = new \stdClass();
		$decoded = HTTP::jsonDecode((string)$value, true, $invalidJson);

		if (is_array($decoded) && str_starts_with(ltrim((string)$value), '{')) {
			$this->contents($decoded);
			if ($decoded) {
				$this->assign(Arr::make($decoded)->val());
			}
			$this->_contentsFromRead = true;
		} else {
			$this->contents($value);
		}
		$this->status(self::STATUS_SUCCESS);
	}
	
	/**
	 * Delete the stored data in the underlying source
	 *
	 * @return void
	 */
	protected function _delete(): void
	{
		$source = $this->_source;
		if (!$source) {
			$status = self::STATUS_FAILED;
			$this->status( $status );
			return;
		}

		if ($this->_observedDeleteSource !== $source) {
			$source->when(Event::DELETED, function (): void {
				$this->_sourceDeleteConfirmed = true;
			});
			$this->_observedDeleteSource = $source;
		}

		$this->_sourceDeleteConfirmed = false;
		// Release the local handle before unlinking (notably on Windows).
		$source->close();
		$source->delete();

		// A delete acknowledgement is not enough: verify the target is absent.
		if (!$this->_sourceDeleteConfirmed || $source->exists()) {
			$this->status(self::STATUS_FAILED);
			$this->perform(
				[Event::ACTION_FAILED, Event::FAILURE],
				new Meta(when: Action::DELETE, info: 'Disk source did not confirm deletion and absence.')
			);
			return;
		}

		$this->status(self::STATUS_SUCCESS);
		$this->perform(Event::SUCCESS, new Meta(when: Action::DELETE, info: 'Disk source deletion verified.'));
	}

		/**
	 * List the directory files
	 * 
	 * @param boolean $table (if true, return the files in a table format)
	 * @param mixed $href (base URL for the files)
	 * @param mixed $query_r (query string for the URL)
	 * @return mixed (string or array of file names)
	 */
	/**
	 * Expose the current directory as mountable filesystem entries.
	 * Traversal is read-only, non-recursive, and excludes symbolic links.
	 *
	 * @return iterable
	 */
	protected function mountItems(?string $path, array $options): iterable
	{
		if (!$this->_source instanceof FileSystem) {
			return [];
		}

		$base = realpath($this->_source->path());
		$root = realpath($this->_source->config('root') ?: $this->_source->path());
		if ($base === false || $root === false) {
			return [];
		}

		$target = $base;
		if ($path !== null && $path !== '') {
			$isAbsolute = str_starts_with($path, DIRECTORY_SEPARATOR)
				|| preg_match('~^[A-Z]:[\\\\/]~i', $path) === 1;
			$target = realpath($isAbsolute ? $path : $base . DIRECTORY_SEPARATOR . $path);
		}
		if ($target === false || !is_dir($target) || !is_readable($target)) {
			return [];
		}

		$rootPrefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
		if ($target !== $root && !str_starts_with($target . DIRECTORY_SEPARATOR, $rootPrefix)) {
			return [];
		}

		$includeFiles = (bool)($options['include_files'] ?? true);
		$includeDirectories = (bool)($options['include_directories'] ?? true);
		$includeHidden = (bool)($options['include_hidden'] ?? false);
		$pattern = $options['pattern'] ?? '*';
		$entries = @scandir($target, SCANDIR_SORT_NONE);
		if ($entries === false) {
			return [];
		}

		$items = [];
		foreach ($entries as $entry) {
			if ($entry === '.' || $entry === '..' || (!$includeHidden && str_starts_with($entry, '.'))) {
				continue;
			}
			if (!is_string($pattern) || !fnmatch($pattern, $entry)) {
				continue;
			}

			$entryPath = $target . DIRECTORY_SEPARATOR . $entry;
			if (is_link($entryPath)) {
				continue;
			}
			$isDirectory = is_dir($entryPath);
			if (($isDirectory && !$includeDirectories) || (!$isDirectory && (!$includeFiles || !is_file($entryPath)))) {
				continue;
			}

			$relativePath = ltrim(substr($entryPath, strlen(rtrim($root, DIRECTORY_SEPARATOR))), DIRECTORY_SEPARATOR);
			$items[$entry] = [
				'id' => $relativePath,
				'name' => $entry,
				'type' => $isDirectory ? 'filesystem/directory' : 'filesystem/file',
				'path' => $relativePath,
				'payload' => [
					'path' => $entryPath,
					'size' => $isDirectory ? null : filesize($entryPath),
					'modified' => filemtime($entryPath),
				],
			];
		}
		ksort($items, SORT_STRING);

		return $items;
	}

	protected function _disconnect() {
        if (Val::is($this->_source)) {
            $this->_source->close();
        }
    }

	/**
	 * Close the connection to the underlying source and finalize this storage object
	 *
	 * @return void
	 */
	public function __destruct()
    {
        try {
            if (Val::is($this->_source)) {
                $this->_source->close();
            }
        } finally {
            $this->finalizeBehaves();
        }
    }

}

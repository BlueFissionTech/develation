<<<<<<< HEAD
<?php
namespace BlueFission\Data;

use BlueFission\Val;
use BlueFission\Str;
use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\Ref;
use BlueFission\IObj;
use BlueFission\Collections\Collection;
use BlueFission\DataTypes;
use BlueFission\HTML\HTML;
use BlueFission\Net\HTTP;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\DevElation as Dev;

class FileSystem extends Data implements IData, IMountable {
	use IsMountable;
	/**
	 * The file handle for the file being processed
	 *
	 * @var Ref|null $_handle
	 */
	private ?Ref $_handle = null;

	/**
	 * The contents of the file being processed
	 *
	 * @var string $_contents
	 */
	private $_contents;

	/**
	 * Indicates whether the file is locked or not
	 *
	 * @var bool $_isLocked
	 */
	private $_isLocked = false;

	/**
	 * The configuration options for the FileSystem class
	 *
	 * @var array $_config
	 */
	protected $_config = [
		'mode'=>'r', 
		'filter'=>['..','.htm','.html','.pl','.txt'], 
		'root'=>'', 
		'doNotConfirm'=>'false', 
		'lock'=>false 
	];

	/**
	 * The data stored for the file being processed
	 *
	 * @var array $_data
	 */
	protected $_data = [
		'filename'=>'',
		'basename'=>'',
		'extension'=>'',
		'dirname'=>'',
	];

	/**
	 * They datatypes for local properties
	 *
	 * @var array $_types
	 */
	protected $_types = [
		'filename'=>DataTypes::STRING,
		'basename'=>DataTypes::STRING,
		'extension'=>DataTypes::STRING,
		'dirname'=>DataTypes::STRING,
	];
	
	/**
	 * Constructor for the FileSystem class
	 *
	 * @param mixed $config 
	 */
	public function __construct( $config = null ) {	
		parent::__construct();
		
		// Set the root directory to the current working directory
		if ( Val::isNotNull($config) ) {
			if ( Arr::isAssoc($config) ) {
				$this->config($config);
			} elseif ( Str::is($config) ) {
				$this->loadInfo($config);
			}
		}

		$this->behavior(new Action( Action::CONNECT ), function($behavior) {
            $this->open();
        });
        $this->behavior(new Action( Action::DISCONNECT ), function($behavior) {
            $this->close();
        });
	}

	/**
	 * Returns the lock status of the file being processed
	 *
	 * @return bool
	 */
	public function isLocked(): bool
	{
		return $this->_isLocked;
	}

	/**
	 * Opens a file and sets up the file handle and lock status
	 *
	 * @param string $file
	 * @return IObj
	 */
	public function open( $file = null ): IObj
	{
		$this->close();

		$this->perform( new State(State::CONNECTING) );
		if ( $file ) {
			$this->loadInfo( $file );
		}
		$success = false;
		$path = $this->path();
		$file = $this->file();
		$status = "File opened successfully";


		if (!$this->allowedDir($path)) {
			$status = "Location is outside of allowed path.";
			$this->status( $status );
			$this->trigger( Event::FAILURE, new Meta(info: $status) );

			return $this;
		}

		$filepath = $path.DIRECTORY_SEPARATOR.$file;

		if ($file) {
			if (
				!$this->exists($filepath) 
				&& Str::pos($this->config('mode'), 'x') === false 
				&& (
					Str::pos($this->config('mode'), 'w') !== false 
					|| Str::pos($this->config('mode'), 'a') !== false
				)
			) {
				$status = "File '$file' does not exist. Creating.";
				$this->perform( State::CREATING );
				touch($filepath);
				$this->halt( State::CREATING );
			}
			
			if (!$handle = @fopen($filepath, $this->config('mode'))) {
				$status = "Cannot access file ($filepath)";
				$this->halt( State::CONNECTING );
				$this->perform( Event::FAILURE, new Meta(info: $status) );
			} else {
				$ref = Ref::resource($handle, ['owned' => true, 'target' => $filepath, 'mode' => $this->config('mode')]);
				if ($this->config('lock') && flock($handle, LOCK_EX)) {
					$this->_isLocked = true;
					$this->_handle = $ref;
					$this->perform( Event::CONNECTED );
				} elseif (!$this->config('lock')) {
					$this->_handle = $ref;
					$this->perform( Event::CONNECTED );
				} else {
					$this->_isLocked = false;
					$status = "Couldn't acquire lock on file {$filepath}.";
					$this->perform( Event::CONNECTED );
					$this->perform(Event::ERROR, new Meta(when: Action::OPEN, info: $status));
				}
			}
		} else {
			$status = "No file specified for opening";
			$this->perform( Event::FAILURE, new Meta(info: $status) );
		}
		
		$this->status($status);
		
		return $this;
	}

	/**
	 * Close file handle
	 */
	public function close(): IObj
	{
		$this->perform( new State(State::DISCONNECTING) );
		if ($this->_handle) {
			$this->_handle->close();
		}
		$this->_handle = null;
		$this->_isLocked = false;

		$this->trigger(Event::DISCONNECTED);

		return $this;
	}

	// Determines the root directory of the system whether it is Windows or Unix
	private function getSystemRoot(): string
	{
		$root = '/';
		if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
			$root = '';
			if (preg_match('/^[A-Z]:/', $this->_info['dirname'], $matches)) {
				$root = $matches[0];
			} else {
				$root = substr(__DIR__, 0, 3);
			}

			if ($root == '') {
				$drives = range('A', 'Z');
				foreach ($drives as $drive) {
					if (is_dir($drive.':\\')) {
						$root = $drive.':\\';
						break;
					}
				}
			}
		}

		$root = Dev::apply(null, $root);

		return $root;
	}

	/**
	 * Get information about the path
	 * @param string $path
	 */
	private function loadInfo( $path ): IObj
	{
		$info = pathinfo($path);

		$root = $this->config('root') ?? $this->getSystemRoot();
		$isAbsolutePath = Str::pos($path, DIRECTORY_SEPARATOR) === 0;
		if (!$isAbsolutePath && Str::is($path)) {
			$isAbsolutePath = preg_match('~^[A-Z]:[\\\\/]~i', $path) === 1;
		}
		if ( $isAbsolutePath && Arr::is($info) ) {
			$root = $info['dirname'] ?? $root;
		}

		$this->config('root', $root);
		
		if (Arr::is($info)) {
			$dir = $info['dirname'] ?? '';

			if ($this->allowedDir($dir)) {
				$info['dirname'] = Str::sub($dir, Str::len($this->config('root')), Str::len($dir) );
			}
			
			$this->assign($info);
		}

		return $this;
	}

	/**
	 * Get the file name
	 * @return string|null
	 */
	private function file(): string|null
	{
		if ( !$this->basename && $this->extension ) {
			$this->basename = Arr::join([$this->filename, $this->extension], '.');
		} elseif ( !$this->basename ) {
			$this->basename = $this->filename;
		}

		return $this->basename;
	}

	/**
	 * Get the full path of the file
	 * @return string|null
	 */
	public function path(): string|null
	{
		$pathParts = [];

		if ( $this->config('root') ) {
			$pathParts[] = $this->config('root');
		}

		if ( $this->dirname ) {
			$pathParts[] = $this->dirname;

		}

		$path = Arr::join($pathParts, DIRECTORY_SEPARATOR);
		$realpath = realpath($path);

		return $realpath ? $realpath : $path;
	}

	/**
	 * Read a file
	 * @return void
	 */
	protected function _read(): void
	{
		$file = $this->file();
		$path = $this->path();
		$filepath = $path.DIRECTORY_SEPARATOR.$file;

		if (!$file) {
			$this->status("No file specified");
			$this->trigger([Event::FAILURE], new Meta(when: Action::READ, info: $this->status()));
			return;
		}

		if (!$this->allowedDir($path)) {
			$this->status( "Location is outside of allowed path.");
			$this->trigger([Event::FAILURE], new Meta(when: Action::READ, info: $this->status()));
			return;
		}
		
		if ( $this->exists($filepath) && !$this->config('lock'))
		{
			$this->contents(file_get_contents($filepath));
			
			$this->status("File $file read successfully");

			$this->trigger([Event::SUCCESS, Event::READ], new Meta(when: Action::READ, info: $this->status()));
			return;
		}
		elseif ( $this->_handle )
		{
			$size = filesize($filepath);
			// fread() rejects a zero length on PHP 8.2+, but an empty file is a valid read.
			$this->contents($size === 0 ? '' : $this->_handle->read($size));
			if ( $this->contents() === false )
			{
				$this->status( "File $file could not be read" );
				$this->trigger([Event::FAILURE], new Meta(when: Action::READ, info: $this->status()));
			}
			
			return;
		}
		else	
		{
			$this->status( "No such file. File does not exist" );
			$this->trigger([Event::FAILURE], new Meta(when: Action::READ, info: $this->status()));
			return;
		}
	}

	/**
	 * Write contents to file
	 * @return void
	 */
	protected function _write(): void
	{
		$path = $this->path();
		$file = $this->file();

		if (!$file) {
			$status = "No file specified";
			$this->status($status);
			$this->trigger([Event::ACTION_FAILED, Event::FAILURE], new Meta(when: Action::SAVE, info: $status));
			return;
		}

		if (!$this->allowedDir($path)) {
			$status = "Location is outside of allowed path.";
			$this->status($status);
			$this->trigger([Event::ACTION_FAILED, Event::FAILURE], new Meta(when: Action::SAVE, info: $status));
			return;
		}

		$finfo = finfo_open(FILEINFO_MIME);

		$filepath = $path.DIRECTORY_SEPARATOR.$file;

		$content = $this->contents();

		$mimeType = null;
		if ($filepath && file_exists($filepath) && is_readable($filepath)) {
			$mimeType = @finfo_file($finfo, $filepath);
		}
		$content = (is_string($content) && $mimeType && Str::sub($mimeType, 0, 4) == 'text')
			? stripslashes($content) : $content;

		$status = '';
		$isNewFile = false;

		if ($file && !$this->config('lock')) {
			if (is_writable($path)) {
				if ($content === null) {
					if (!$this->exists($filepath)) {
						$this->perform( State::PERFORMING_ACTION, new Meta(when: Action::CREATE) );
						$isNewFile = true;
						if ( touch($filepath) ) {
							$status = "File '$file' has been created";
						}
					} else {
						$status = "File '$file' already exists";
						$this->perform( State::PERFORMING_ACTION, new Meta(when: Action::UPDATE) );
					}
				} elseif (file_put_contents($filepath, $content) === false) {
					$status = "Cannot write to file ($file)";
				} else {	
					$status = "Successfully wrote to file '$file'";
					$this->status($status);

					if ( $isNewFile ) {
						$this->trigger([Event::SUCCESS, Event::SAVED, Event::CREATED], new Meta(when: Action::CREATE, info: $status));
					} else {
						$this->trigger([Event::SUCCESS, Event::SAVED, Event::UPDATED], new Meta(when: Action::UPDATE, info: $status));
					}

					return;
				}
			} else {
				$status = "The file '$file' is not writable";
			}
		} elseif ($this->_handle) {
			if ( $this->_handle->write($content) !== false)
			{
				$status = "Successfully wrote to file '$file'";
				$this->status($status);
				$this->trigger([Event::SUCCESS, Event::SAVED], new Meta(when: Action::SAVE, info: $status));

				return;
			}
			else
			{
				$status = "Failed to write to file '$file'";
			}
		} else {
			$status = "No file specified for edit";
		}
		
		$this->status($status);
		$this->trigger([Event::FAILURE], new Meta(when: Action::SAVE, info: $status));
	}
	
	/**
	 * Flushes the contents of a file.
	 * 
	 * @return IObj
	 */
	public function flush() {
		$path = $this->path();
		$file = $this->file();

		if (!$this->file()) {
			$this->status("No file specified");
			return $this;
		}

		if (!$this->allowedDir($path)) {
			$this->status( "Location is outside of allowed path.");
			return $this;
		}

		$filepath = $path.DIRECTORY_SEPARATOR.$file;

		$content = (Val::isNotEmpty($this->contents()) && Str::is($this->contents()) ) ? stripslashes($this->contents()) : $this->contents();
		$status = '';

		if ($this->_handle) {
			$handle = $this->_handle->unwrap();
			if (is_resource($handle) && ftruncate($handle, 0) !== false) {
				$status = "Successfully emptied '$file'";
				$this->status($status);
				$this->trigger([Event::SUCCESS], new Meta(when: Action::UPDATE, info: $this->status()));
				return $this;
			} else {
				$status = "Failed to empty file '$file'";
			}
		} elseif ($file != '') {
			if (!$this->exists($filepath)) {
				$status = "File '$file' does not exist.";
			}
			elseif (is_writable($filepath) && !$this->config('lock')) {
				if (!file_put_contents($filepath, "") ) {
					$status = "Cannot empty file ($file)";
				} else {	
					$status = "Successfully emptied '$file'";
					$this->status($status);
					$this->trigger([Event::SUCCESS], new Meta(when: Action::UPDATE, info: $this->status()));
					return $this;
				}
			} else {
				$status = "The file '$file' is not writable";
			}
		} else {
			$status = "No file specified for edit";
		}
		
		$this->status($status);
		$this->trigger([Event::FAILURE], new Meta(when: Action::UPDATE, info: $this->status()));

		return $this;
	}

	/**
	 * Deletes a file.
	 * 
	 * @param boolean $confirm Confirm deletion
	 * 
	 * @return void
	 */
	protected function _delete(): void
	{
		$status = false;
		$path = $this->path();
		$file = $this->file();

		if (!$this->file()) {
			$this->status("No file specified");
			$this->trigger([Event::ACTION_FAILED, Event::FAILURE], new Meta(when: Action::DELETE, info: $this->status()));
			return;
		}

		if (!$this->allowedDir($path)) {
			$this->status( "Location is outside of allowed path.");
			$this->trigger([Event::FAILURE], new Meta(when: Action::DELETE, info: $this->status()));
			return;
		}

		$filepath = $path.DIRECTORY_SEPARATOR.$file;

		if ($filepath) {
			if ($this->exists($filepath)) {
				if (is_writable($filepath)) {
					if (unlink($filepath) === false) {
						$status = "Cannot delete file ($file)";
					} else {
						$status = "Successfully deleted file '$file'";
						$this->status($status);
						$this->trigger([Event::SUCCESS, Event::DELETED], new Meta(when: Action::DELETE, info: $this->status()));
						return;
					}
				} else {
					$status = "The file '$file' is not editable";
				}
			} else {
				$status = "File '$file' does not exist";
			}
		} else {
			$status = "No file specified for deletion";
		}
		
		$this->status($status);
		$this->trigger([Event::ACTION_FAILED, Event::FAILURE], new Meta(when: Action::DELETE, info: $this->status()));

		return;
	}
	/**
	 * Check if the file exists at the given path
	 * 
	 * @param string|null $path The path to the file, if null, the file name is obtained from the $this->file() function
	 * @return bool True if file exists, false otherwise
	 */
	public function exists($path = null): bool
	{
		$file = Val::isNotNull($path) ? self::fileBasename($path) : $this->file();
		$directory = Val::isNotNull($path) ? self::pathDirectory($path) : $this->path();
		$directory = realpath($directory);

		if (!$file || !$directory) {
			return false;
		}

		$path = Arr::join([$directory, $file], DIRECTORY_SEPARATOR);

		if (!$this->allowedDir($path)) {
			$this->status("Location is outside of allowed path.");
			return false;
		}

		return file_exists($path);
	}

	/**
	 * Check whether a concrete file path exists without initializing storage state.
	 *
	 * @param string|null $path
	 * @return bool
	 */
	public static function fileExists(?string $path): bool
	{
		if (Val::isNull($path) || $path === '') {
			return (bool)Dev::apply('_out', false);
		}

		$path = Dev::apply('_in', $path);
		$exists = is_string($path) && is_file($path);

		return (bool)Dev::apply('_out', $exists);
	}

	/**
	 * Check whether a concrete directory path exists without initializing storage state.
	 *
	 * @param string|null $path
	 * @return bool
	 */
	public static function directoryExists(?string $path): bool
	{
		if (Val::isNull($path) || $path === '') {
			return (bool)Dev::apply('_out', false);
		}

		$path = Dev::apply('_in', $path);
		$exists = is_string($path) && is_dir($path);

		return (bool)Dev::apply('_out', $exists);
	}

	/**
	 * Check whether a concrete path is readable without initializing storage state.
	 *
	 * @param string|null $path
	 * @return bool
	 */
	public static function isReadable(?string $path): bool
	{
		if (Val::isNull($path) || $path === '') {
			return (bool)Dev::apply('_out', false);
		}

		$path = Dev::apply('_in', $path);
		$isReadable = is_string($path) && is_readable($path);

		return (bool)Dev::apply('_out', $isReadable);
	}

	/**
	 * Advise whether an existing file, or the parent of a missing file, is writable.
	 * This does not create a file or guarantee that a later write will succeed.
	 *
	 * @param string|null $path Concrete target file path.
	 * @return bool
	 */
	public static function isWritable(?string $path): bool
	{
		if (Val::isNull($path) || $path === '') {
			return (bool)Dev::apply('_out', false);
		}

		$path = Dev::apply('_in', $path);
		if (!is_string($path) || $path === '') {
			return (bool)Dev::apply('_out', false);
		}

		if (is_file($path)) {
			$writable = is_writable($path);
		} elseif (file_exists($path) || is_link($path)) {
			$writable = false;
		} else {
			$parent = dirname($path);
			$writable = is_dir($parent) && is_writable($parent);
		}

		return (bool)Dev::apply('_out', $writable);
	}

	/**
	 * Read concrete file contents without initializing storage state.
	 *
	 * @param string|null $path
	 * @return string|null
	 */
	public static function fileContents(?string $path): ?string
	{
		if (Val::isNull($path) || $path === '') {
			return Dev::apply('_out', null);
		}

		$path = Dev::apply('_in', $path);
		if (!is_string($path) || !is_file($path) || !is_readable($path)) {
			return Dev::apply('_out', null);
		}

		$contents = file_get_contents($path);

		return Dev::apply('_out', $contents === false ? null : $contents);
	}

	/**
	 * Read raw bytes from a local regular file without creating it.
	 *
	 * Unlike fileContents(), this explicit bounded read does not apply content
	 * filters: a filter could expand the result beyond the requested byte limit.
	 *
	 * @throws \InvalidArgumentException For an invalid limit or non-local path.
	 * @throws \UnexpectedValueException For a non-regular target.
	 * @throws \RuntimeException For a missing or unreadable file or read failure.
	 * @throws \LengthException When the file exceeds the byte limit.
	 */
	public static function fileContentsBounded(string $path, int $maxBytes): string
	{
		if ($maxBytes < 0) {
			throw new \InvalidArgumentException('Maximum file bytes must not be negative.');
		}

		$hasScheme = preg_match('~^[a-z][a-z0-9+.-]*:~i', $path) === 1;
		$isDrivePath = preg_match('~^[a-z]:(?!//)~i', $path) === 1;
		if ($path === '' || Str::contains($path, "\0") || ($hasScheme && !$isDrivePath)) {
			throw new \InvalidArgumentException('A local file path is required.');
		}

		if (!file_exists($path)) {
			throw new \RuntimeException('File does not exist.');
		}

		if (!is_file($path)) {
			throw new \UnexpectedValueException('Target is not a regular file.');
		}

		if (!is_readable($path)) {
			throw new \RuntimeException('File is not readable.');
		}

		$handle = @fopen($path, 'rb');
		if ($handle === false) {
			throw new \RuntimeException('File could not be opened for reading.');
		}

		try {
			$stat = fstat($handle);
			if ($stat === false || ($stat['mode'] & 0170000) !== 0100000) {
				throw new \UnexpectedValueException('Target is not a regular file.');
			}

			if ($stat['size'] > $maxBytes) {
				throw new \LengthException('File exceeds the maximum byte count.');
			}

			return self::readBoundedHandle($handle, $maxBytes);
		} finally {
			fclose($handle);
		}
	}

	/**
	 * Read no more than the limit plus one probe byte from an already checked handle.
	 * The probe detects growth after the initial size check without returning a
	 * partial result. Keep this separate to exercise that race deterministically.
	 *
	 * @param resource $handle
	 */
	private static function readBoundedHandle($handle, int $maxBytes): string
	{
		$contents = '';
		while (true) {
			$remaining = $maxBytes - strlen($contents);
			$chunk = fread($handle, $remaining === 0 ? 1 : min(8192, $remaining));
			if ($chunk === false) {
				throw new \RuntimeException('File could not be read.');
			}

			if ($chunk === '') {
				if (!feof($handle)) {
					throw new \RuntimeException('File read stopped before end of file.');
				}
				return $contents;
			}

			if ($remaining === 0) {
				throw new \LengthException('File exceeds the maximum byte count.');
			}

			$contents .= $chunk;
		}
	}

	/**
	 * Return the basename for a concrete file path.
	 *
	 * @param string|null $path
	 * @return string|null
	 */
	public static function fileBasename(?string $path): ?string
	{
		if (Val::isNull($path) || $path === '') {
			return Dev::apply('_out', null);
		}

		$path = Dev::apply('_in', $path);
		if (!is_string($path)) {
			return Dev::apply('_out', null);
		}

		return Dev::apply('_out', basename($path));
	}

	/**
	 * Upload a file
	 *
	 * @param array $document The file to be uploaded
	 * @param bool $overwrite Whether to overwrite the file if it already exists
	 * @return IObj
	 */
	public function upload( $document, $overwrite = false ): IObj
	{
		$status = '';
			
		if ($document['name'] != '') {
			
			$extensions = $this->filter();
			
			if (preg_match($extensions, $document['name'])) {
				$location = $this->dirname .'/'. (($this->filename == '') ? basename($document['name']) : $this->file());
				if ($document['size'] > 1) {
					if (is_uploaded_file($document['tmp_name'])) {

						if (!$this->allowedDir($location)) {
							$this->status( "Location is outside of allowed path.");
							return $this;
						}

						if (!$this->exists( $location ) || $overwrite) {
							if (move_uploaded_file( $document['tmp_name'], $location )) {
								$status = 'Upload Completed Successfully';
								$this->trigger([Event::SUCCESS], new Meta(when: Action::CREATE, info: $this->status()));
							} else {
								$status = 'Transfer aborted for file ' . basename($document['name']) . '. Could not copy file';
							}
						} else {
							$status = 'Transfer aborted for file ' . basename($document['name']) . '. Cannot be overwritten'; 
						}
					} else {
						$status = 'Transfer aborted for file ' . basename($document['name']) . '. Not a valid file';
					}
				} else {
					$status = 'Upload of file ' . basename($document['name']) . ' Unsuccessful';
				}
			} else {
				$status = 'File "' . basename($document['name']) . '" is not an appropriate file type. Expecting '.$type.'. Upload failed.';
			}
		}
		
		$this->status($status);
		$this->trigger([Event::ACTION_FAILED, Event::FAILURE], new Meta(when: Action::CREATE, info: $this->status()));

		return $this;
	}

	/**
	 * Filter the files based on the specified type
	 * 
	 * @param mixed $type (null, 'image', 'document', 'file', 'web', or an array)
	 * @return IObj|string|array
	 */
	public function filter($type = null): Obj|string|array
	{
		if ( Val::isNull($type) ) {
			return $this->config('filter');
		}
		
		if ( Arr::is($type) ) {
			$array = $type;
			$type = 'custom';
		}
		
		switch ($type) {
		case 'image':
			$extensions = ['.gif','.jpeg','.tiff','.jpg','.tif','.png','.bmp'];
		  	break;
		case 'document':
			$extensions = ['.pdf','.doc','.docx','.txt'];
		  	break;
		default:
		case 'file':
			$extensions = [];
			break;
		case 'web':
			$extensions = ['.htm','.html','.pl','.txt'];
			break;
		case 'custom':
			$extensions = $array;
			break;
		}
		
		$this->config('filter', $extensions);

		return $this;
	}

	/**
	 * Get the regular expression pattern for the filter type
	 * 
	 * @return string (regex pattern)
	 */
	private function filter_regex (): string
	{
		$type = $this->config('filter');
		$pattern = '';
		if ( Arr::is($type) ) {
			$pattern = "/\\" . Arr::join($type, '$|\\') . "$/i";
		}
		return $pattern;
	}

	public function listDir($table = false, $href = null, $query_r = null) {
		$output = '';
		$href = HTML::href($href, false);
		$extensions = $this->filter();
		$dir = $this->path();

		if (!$this->allowedDir($dir)) {
			$this->status( "Location is outside of allowed path.");
			return false;
		}

		$filters = $this->config('filter');

		$filter = (Arr::is($filters) && Arr::isNotEmpty($filters))
			? '{'.Arr::join(Arr::map($filters, fn ($extension) => '*' . $extension), ',').'}'
			: '*';

		$files = glob($this->path().DIRECTORY_SEPARATOR.$filter, GLOB_BRACE);

		$files = (new Collection($files ?: []))
			->map(fn ($file) => basename($file))
			->contents();

		// $files = scandir($this->path());
		
		if ($table) {
			$output = HTML::table($files, '', $href, $query_r, '#c0c0c0', '', 1, 1, $dir, $dir);
		} else {
			$output = $files;
		}

		$this->status('Success');

		return $output;
	}

	/**
	 * Return directory entries as a predictable iterable list.
	 *
	 * This helper only inspects the target directory. Missing or disallowed
	 * directories return an empty list and are not created.
	 *
	 * @return array
	 */
	public function entries(): array
	{
		$entries = $this->listDir(false);

		if (!Arr::is($entries)) {
			return Dev::apply('_out', []);
		}

		$entries = Arr::sort($entries);

		return Dev::apply('_out', $entries);
	}

	/**
	 * List matching regular-file basenames from exactly one local directory.
	 * `*` matches zero or more Unicode characters and `?` one character;
	 * other pattern characters are literal. Hidden names are included, matching
	 * is case-sensitive on every host, and symlinks are excluded. The byte-order
	 * sort and lack of content filters keep this read-only result predictable.
	 *
	 * @return array<string> Sorted basenames, or [] for no matches.
	 * @throws \InvalidArgumentException For invalid local path or pattern.
	 * @throws \UnexpectedValueException For a non-directory target.
	 * @throws \RuntimeException For missing/unreadable directory or scan error.
	 */
	public static function matchingFiles(string $directory, string $pattern = '*'): array
	{
		$hasScheme = preg_match('~^[a-z][a-z0-9+.-]*:~i', $directory) === 1;
		$isDrivePath = preg_match('~^[a-z]:(?!//)~i', $directory) === 1;
		if ($directory === '' || Str::has($directory, "\0") || ($hasScheme && !$isDrivePath)) {
			throw new \InvalidArgumentException('A local directory path is required.');
		}
		if ($pattern === '' || $pattern === '..' || Str::has($pattern, '/')
			|| Str::has($pattern, '\\') || Str::has($pattern, "\0")
			|| Str::has($pattern, '[') || Str::has($pattern, ']')
			|| preg_match('//u', $pattern) !== 1) {
			throw new \InvalidArgumentException('Pattern must be a UTF-8 basename using only * and ? wildcards.');
		}
		if (!file_exists($directory)) {
			throw new \RuntimeException('Directory does not exist.');
		}
		if (!is_dir($directory)) {
			throw new \UnexpectedValueException('Target is not a directory.');
		}
		if (!is_readable($directory)) {
			throw new \RuntimeException('Directory is not readable.');
		}

		// Compile the validated bytes directly: value filters must not rewrite
		// the caller's pattern during this read-only directory scan.
		$wildcards = '';
		for ($index = 0, $length = strlen($pattern); $index < $length; $index++) {
			$byte = $pattern[$index];
			$wildcards .= $byte === '*' ? '.*' : ($byte === '?' ? '.' : preg_quote($byte, '~'));
		}
		$expression = '~\A' . $wildcards . '\z~us';
		$entries = @scandir($directory, SCANDIR_SORT_NONE);
		if ($entries === false) {
			throw new \RuntimeException('Directory could not be listed.');
		}

		$matches = [];
		$last = substr($directory, -1);
		$prefix = $directory . ($last === '/' || $last === DIRECTORY_SEPARATOR ? '' : DIRECTORY_SEPARATOR);
		foreach ($entries as $entry) {
			if ($entry === '.' || $entry === '..' || preg_match($expression, $entry) !== 1) {
				continue;
			}
			$target = $prefix . $entry;
			if (!is_link($target) && is_file($target)) {
				$matches[] = $entry;
			}
		}
		sort($matches, SORT_STRING);
		return $matches;
	}

	/**
	 * Return file contents split into iterable line values.
	 *
	 * This helper reads the current file target when one is configured,
	 * otherwise it splits the in-memory contents value. Missing files return
	 * an empty list and are not created.
	 *
	 * @param string $eol
	 * @return array
	 */
	public function lines(string $eol = PHP_EOL): array
	{
		$eol = Dev::apply('_in', $eol);
		$contents = null;
		$file = $this->file();

		if ($file) {
			$path = $this->path();
			$filepath = $path.DIRECTORY_SEPARATOR.$file;

			if (!$this->allowedDir($filepath) || !$this->exists($filepath) || !is_readable($filepath)) {
				return Dev::apply('_out', []);
			}

			$contents = file_get_contents($filepath);
		} elseif (Val::isNotNull($this->contents())) {
			$contents = $this->contents();
		}

		if (!Str::is($contents) || $contents === '') {
			return Dev::apply('_out', []);
		}

		if ($eol === '') {
			return Dev::apply('_out', [$contents]);
		}

		return Dev::apply('_out', Str::split($contents, $eol));
	}

	/**
	 * Get or set the contents of the file
	 *
	 * @param string|null $data The data to set as the contents of the file
	 *
	 * @return mixed The contents of the file
	 */
	public function contents($data = null): mixed
	{
		if (Val::isNull($data)) return $this->_contents;
		
		$this->_contents = $data;

		return $this;
	}

	/**
	 * Copy a file to a specified destination
	 *
	 * @param string      $dest      The destination to copy the file to
	 * @param string|null $original  The path to the original file, if not the file property of the object
	 * @param bool        $remove_orig If true, the original file will be removed after the copy is complete
	 *
	 * @return string A status message indicating the result of the copy
	 */
	public function copy( $dest, $original = null, $remove_orig = false, bool $overwrite = false ): IObj
	{
		if (!$original && !$this->file()) {
			$this->status("No file specified");
			return $this;
		}

		$file = Val::isNotNull($original) ? $original : $this->path().DIRECTORY_SEPARATOR.$this->file();

		if (!$this->allowedDir($file)) {
			$this->status( "Location is outside of allowed path.");
			return $this;
		}

		if (!$this->allowedDir($dest)) {
			$this->status( "Destination is outside of allowed path.");
			return $this;
		}

		$target = self::directoryExists($dest)
			? Arr::join([$this->normalizeDirectoryPath($dest), self::fileBasename($file)], DIRECTORY_SEPARATOR)
			: $dest;
		$targetDirectory = self::pathDirectory($target);

		if ($target === '' || !self::directoryExists($targetDirectory)) {
			$status = "No file destination specified or destination does not exist";
		} elseif (!$this->allowedDir($target)) {
			$status = "Destination is outside of allowed path.";
		} elseif (!self::fileExists($file)) {
			$status = "File '$file' does not exist";
		} else {
			$targetExists = self::fileExists($target);
			if ($targetExists && !$overwrite) {
				$status = "Copy aborted. File cannot be overwritten";
			} elseif (!copy($file, $target)) {
				$status = "Copy failed: file could not be moved";
			} else {
				$status = "Successfully copied file";
				$this->status($status);
				$this->trigger([Event::SUCCESS], new Meta(when: $targetExists && $overwrite ? Action::UPDATE : Action::CREATE, info: $this->status(), data: $target));

				if ($remove_orig && unlink($file)) {
					$this->dirname = $targetDirectory;
				}

				return $this;
			}
		}

		$this->status($status);
		$this->trigger([Event::FAILURE], new Meta(when: Action::CREATE, info: $this->status(), data: $target ?? $dest));

		return $this;
	}

	/**
	 * move function
	 *
	 * This function moves a file or directory to the specified destination.
	 *
	 * @param string $dest    The destination to move the file or directory to.
	 * @param string $original The original file or directory to be moved. If not provided, the current file or directory will be used.
	 *
	 * @return IObj
	 */
	public function move( $dest, $original = null): IObj
	{
		$this->copy( $dest, $original, true );

		return $this;
	}

	/**
	 * allowedDir function
	 *
	 * This function checks if the directory is within the allowed base directory.
	 *
	 * @param string $path The path of the directory to be checked.
	 *
	 * @return bool Returns true if the directory is within the allowed base directory, and false otherwise.
	 */
	private function allowedDir( $path )
	{
		$root = @realpath ( $this->config('root') );
		$dir = @realpath($path);


		if ( !$root ) {
			// return false;
			$root = @realpath($this->dirname) ? @realpath($this->dirname) : ( $this->dirname ? $this->dirname : DIRECTORY_SEPARATOR );
		}

		if ( !$dir ) {
			$dir = Str::make($path)
				->replace('..'.DIRECTORY_SEPARATOR, '')
				->replace(DIRECTORY_SEPARATOR.'..', '')
				->val();
		}

		$len1 = Str::len($root);
		$len2 = Str::len($dir);

		$position = ( $len2 > 0 ) ? Str::pos($dir, $root) : 0;

		$allowed = ( $len1 <= $len2 && $position === 0 ) ? true : false;

		return $allowed;
	}

	/**
	 * __destruct function
	 *
	 * This function is automatically called when the object is destroyed. It closes any open connections.
	 *
	 * @return void
	 */
	public function __destruct() {
		$this->close();
		parent::__destruct();
	}

	/**
	 * Create a new directory.
	 *
	 * @param string|null $dir The directory path, relative to the configured target path.
	 * @param bool $recursive Whether to create missing parent directories.
	 * @param int $permissions Directory permissions used for newly created directories.
	 * @return IObj
	 */
	public function mkdir( $dir = null, bool $recursive = false, int $permissions = 0777 ): IObj
	{
		$dir = $dir ? $this->path().DIRECTORY_SEPARATOR.$dir : $this->path();

		if (!$this->allowedDirectoryTarget($dir)) {
			$this->status( "Location is outside of allowed path.");
			$this->trigger([Event::FAILURE], new Meta(when: Action::CREATE, info: $this->status(), data: $dir));
			return $this;
		}

		if (self::directoryExists($dir)) {
			$this->status("Directory already exists");
			return $this;
		}

		if (mkdir($dir, $permissions, $recursive)) {
			$this->status("Directory created successfully");
			$this->trigger([Event::SUCCESS], new Meta(when: Action::CREATE, info: $this->status(), data: $dir));
			return $this;
		}

		$this->status("Directory could not be created");
		$this->trigger([Event::FAILURE], new Meta(when: Action::CREATE, info: $this->status(), data: $dir));

		return $this;
	}

	private function allowedDirectoryTarget(string $path): bool
	{
		$root = realpath($this->config('root'));
		if (!$root) {
			return $this->allowedDir($path);
		}

		$target = realpath($path) ?: $this->resolvePendingPath($path);
		$root = $this->normalizeDirectoryPath($root);
		$target = $this->normalizeDirectoryPath($target);

		return $target === $root || Str::pos($target, $root.DIRECTORY_SEPARATOR) === 0;
	}

	private function resolvePendingPath(string $path): string
	{
		$tail = Arr::make([]);
		$cursor = $path;

		while (!realpath($cursor)) {
			$parent = self::pathDirectory($cursor);
			if ($parent === $cursor) {
				break;
			}

			$tail->unshift(self::fileBasename($cursor));
			$cursor = $parent;
		}

		$base = realpath($cursor) ?: $cursor;

		return $tail->isNotEmpty()
			? Arr::join([$base, $tail->join(DIRECTORY_SEPARATOR)->val()], DIRECTORY_SEPARATOR)
			: $base;
	}

	/**
	 * Return the directory component for a concrete path.
	 *
	 * @param string $path
	 * @return string
	 */
	public static function pathDirectory(string $path): string
	{
		$info = pathinfo($path);

		return Arr::make($info)->get('dirname') ?? '';
	}

	private function normalizeDirectoryPath(string $path): string
	{
		return rtrim(
			Str::make($path)
				->replace('/', DIRECTORY_SEPARATOR)
				->replace('\\', DIRECTORY_SEPARATOR)
				->val(),
			DIRECTORY_SEPARATOR
		);
	}
}
=======
<?php
namespace BlueFission\Data;

use BlueFission\Val;
use BlueFission\Str;
use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\Ref;
use BlueFission\IObj;
use BlueFission\Collections\Collection;
use BlueFission\DataTypes;
use BlueFission\HTML\HTML;
use BlueFission\Net\HTTP;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\DevElation as Dev;
use BlueFission\Exceptions\NotImplementedException;
use BlueFission\Data\Exceptions\InvalidFileTargetException;
use BlueFission\Data\Exceptions\FileWriteDeniedException;
use BlueFission\Data\Exceptions\PartialFileWriteException;
use BlueFission\Data\Exceptions\FileReadException;

class FileSystem extends Data implements IGlob {
	/**
	 * The file handle for the file being processed
	 *
	 * @var Ref|null $_handle
	 */
	private ?Ref $_handle = null;

	/** The contents of the file being processed. */
	private $_contents;

	/** Indicates whether the current file handle holds an exclusive lock. */
	private $_isLocked = false;

	/** Process-local diagnostics only; this does not provide cross-process locking. */
	private static array $_lockRegistry = [];

	/** Configuration options for this filesystem instance. */
	protected $_config = [
		'mode' => 'r',
		'filter' => ['..', '.htm', '.html', '.pl', '.txt'],
		'root' => '',
		'doNotConfirm' => 'false',
		'lock' => false,
		'stripSlashes' => false,
		'atomicReplace' => false,
	];

	/** Data stored for the file being processed. */
	protected $_data = [
		'filename' => '',
		'basename' => '',
		'extension' => '',
		'dirname' => '',
	];

	/** Datatypes for local properties. */
	protected $_types = [
		'filename' => DataTypes::STRING,
		'basename' => DataTypes::STRING,
		'extension' => DataTypes::STRING,
		'dirname' => DataTypes::STRING,
	];

	/**
	 * Constructor for the FileSystem class.
	 *
	 * @param mixed $config
	 */
	public function __construct($config = null)
	{
		parent::__construct();

		if (Val::isNotNull($config)) {
			if (Arr::isAssoc($config)) {
				$this->config($config);
			} elseif (Str::is($config)) {
				$this->loadInfo($config);
			}
		}

		$this->behavior(new Action(Action::CONNECT), function ($behavior) {
			$this->open();
		});
		$this->behavior(new Action(Action::DISCONNECT), function ($behavior) {
			$this->close();
		});
	}

	/** Returns the lock status of the current file handle. */
	public function isLocked(): bool
	{
		return $this->_isLocked;
	}

	/**
	 * Opens a file and sets up the file handle and lock status.
	 *
	 * @param string|null $file
	 * @return IObj
	 */
	public function open($file = null): IObj
	{
		$this->close();

		$this->perform(new State(State::CONNECTING));
		if ($file) {
			$this->loadInfo($file);
		}
		$success = false;
		$path = $this->path();
		$file = $this->file();
		$status = "File opened successfully";


		if (!$this->allowedDir($path)) {
			$status = "Location is outside of allowed path.";
			$this->status( $status );
			$this->trigger( Event::FAILURE, new Meta(info: $status) );

			return $this;
		}

		$filepath = $path.DIRECTORY_SEPARATOR.$file;

		if ($file) {
			if (
				!$this->exists($filepath) 
				&& Str::pos($this->config('mode'), 'x') === false 
				&& (
					Str::pos($this->config('mode'), 'w') !== false 
					|| Str::pos($this->config('mode'), 'a') !== false
				)
			) {
				$status = "File '$file' does not exist. Creating.";
				$this->perform( State::CREATING );
				touch($filepath);
				$this->halt( State::CREATING );
			}
			
			if (!$handle = @fopen($filepath, $this->config('mode'))) {
				$status = "Cannot access file ($filepath)";
				$this->halt( State::CONNECTING );
				$this->perform( Event::FAILURE, new Meta(info: $status) );
			} else {
				$ref = Ref::resource($handle, ['owned' => true, 'target' => $filepath, 'mode' => $this->config('mode')]);
				if ($this->config('lock') && flock($handle, LOCK_EX)) {
					$this->_isLocked = true;
					$this->_handle = $ref;
					$this->perform( Event::CONNECTED );
				} elseif (!$this->config('lock')) {
					$this->_handle = $ref;
					$this->perform( Event::CONNECTED );
				} else {
					$this->_isLocked = false;
					$status = "Couldn't acquire lock on file {$filepath}.";
					$this->perform( Event::CONNECTED );
					$this->perform(Event::ERROR, new Meta(when: Action::OPEN, info: $status));
				}
			}
		} else {
			$status = "No file specified for opening";
			$this->perform( Event::FAILURE, new Meta(info: $status) );
		}
		
		$this->status($status);
		
		return $this;
	}

	/**
	 * Close file handle
	 */
	public function close(): IObj
	{
		$this->perform( new State(State::DISCONNECTING) );
		if ($this->_handle) {
			$this->_handle->close();
		}
		$this->_handle = null;
		$this->_isLocked = false;

		$this->trigger(Event::DISCONNECTED);

		return $this;
	}

	// Determines the root directory of the system whether it is Windows or Unix
	private function getSystemRoot(): string
	{
		$root = '/';
		if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
			$root = '';
			if (preg_match('/^[A-Z]:/', $this->_info['dirname'], $matches)) {
				$root = $matches[0];
			} else {
				$root = substr(__DIR__, 0, 3);
			}

			if ($root == '') {
				$drives = range('A', 'Z');
				foreach ($drives as $drive) {
					if (is_dir($drive.':\\')) {
						$root = $drive.':\\';
						break;
					}
				}
			}
		}

		$root = Dev::apply(null, $root);

		return $root;
	}

	/**
	 * Get information about the path
	 * @param string $path
	 */
	private function loadInfo( $path ): IObj
	{
		$info = pathinfo($path);

		$root = $this->config('root') ?? $this->getSystemRoot();
		$isAbsolutePath = Str::pos($path, DIRECTORY_SEPARATOR) === 0;
		if (!$isAbsolutePath && Str::is($path)) {
			$isAbsolutePath = preg_match('~^[A-Z]:[\\\\/]~i', $path) === 1;
		}
		if ( $isAbsolutePath && Arr::is($info) ) {
			$root = $info['dirname'] ?? $root;
		}

		$this->config('root', $root);
		
		if (Arr::is($info)) {
			$dir = $info['dirname'] ?? '';

			if ($this->allowedDir($dir)) {
				$info['dirname'] = Str::sub($dir, Str::len($this->config('root')), Str::len($dir) );
			}
			
			$this->assign($info);
		}

		return $this;
	}

	/**
	 * Get the file name
	 * @return string|null
	 */
	private function file(): string|null
	{
		if ( !$this->basename && $this->extension ) {
			$this->basename = Arr::join([$this->filename, $this->extension], '.');
		} elseif ( !$this->basename ) {
			$this->basename = $this->filename;
		}

		return $this->basename;
	}

	/**
	 * Get the full path of the file
	 * @return string|null
	 */
	public function path(): string|null
	{
		$pathParts = [];

		if ( $this->config('root') ) {
			$pathParts[] = $this->config('root');
		}

		if ( $this->dirname ) {
			$pathParts[] = $this->dirname;

		}

		$path = Arr::join($pathParts, DIRECTORY_SEPARATOR);
		$realpath = realpath($path);

		return $realpath ? $realpath : $path;
	}

	/**
	 * Read a file
	 * @return void
	 */

	protected function _read(): void
	{
		$file = $this->file();

		try {
			$filepath = $this->persistenceTarget();
		} catch (InvalidFileTargetException $exception) {
			$this->status($exception->getMessage());
			$this->trigger([Event::FAILURE], new Meta(when: Action::READ, info: $exception->getMessage()));
			throw $exception;
		}

		if (!$this->allowedDir($path)) {
			$message = "Location is outside of allowed path.";
			$this->status($message);
			$this->trigger([Event::FAILURE], new Meta(when: Action::READ, info: $message));
			return;
		}

		if (!$this->exists($filepath) || !is_readable($filepath)) {
			$message = "File $file does not exist or is not readable";
			$this->status($message);
			$this->trigger([Event::FAILURE], new Meta(when: Action::READ, info: $message, data: $filepath));
			return;
		}

		if (!$this->config('lock')) {
			$contents = @file_get_contents($filepath);
		} elseif ($this->_handle) {
			$size = @filesize($filepath);
			$contents = $size === false
				? false
				: ($size === 0 ? '' : $this->_handle->read($size));
		} else {
			$contents = false;
		}

		if (!is_string($contents)) {
			$message = "File $file could not be read";
			$this->status($message);
			$this->trigger([Event::FAILURE], new Meta(when: Action::READ, info: $message, data: $filepath));
			return;
		}

		$this->contents($contents);
		$this->status("File $file read successfully");
		$this->trigger([Event::SUCCESS, Event::READ], new Meta(when: Action::READ, info: $this->status(), data: $filepath));
	}

	/**
	 * Write contents to file.
	 * @return void
	 */
	protected function _write(): void
	{
		$path = $this->path();
		$file = $this->file();

		if (!$file) {
			$status = "No file specified";
			$this->status($status);
			$this->trigger([Event::ACTION_FAILED, Event::FAILURE], new Meta(when: Action::SAVE, info: $status));
			return;
		}

		if (!$this->allowedDir($path)) {
			$status = "Location is outside of allowed path.";
			$this->status($status);
			$this->trigger([Event::ACTION_FAILED, Event::FAILURE], new Meta(when: Action::SAVE, info: $status));
			return;
		}

		$finfo = finfo_open(FILEINFO_MIME);
		$filepath = $path.DIRECTORY_SEPARATOR.$file;
		$content = $this->contents();

		$mimeType = null;
		if ($filepath && file_exists($filepath) && is_readable($filepath)) {
			$mimeType = @finfo_file($finfo, $filepath);
		}

		$content = ($this->config('stripSlashes') && $mimeType && Str::sub($mimeType, 0, 4) == 'text') ? stripslashes($content) : $content;

		$status = '';
		$isNewFile = false;

		if ($file && !$this->config('lock')) {
			if (is_writable($path)) {
				if ($content === null) {
					if (!$this->exists($filepath)) {
						$this->perform( State::PERFORMING_ACTION, new Meta(when: Action::CREATE) );
						$isNewFile = true;
						if ( touch($filepath) ) {
							$status = "File '$file' has been created";
						}
					} else {
						$status = "File '$file' already exists";
						$this->perform( State::PERFORMING_ACTION, new Meta(when: Action::UPDATE) );
					}
				} elseif (file_put_contents($filepath, $content) === false) {
					$status = "Cannot write to file ($file)";
				} else {	
					$status = "Successfully wrote to file '$file'";
					$this->status($status);

					if ( $isNewFile ) {
						$this->trigger([Event::SUCCESS, Event::SAVED, Event::CREATED], new Meta(when: Action::CREATE, info: $status));
					} else {
						$this->trigger([Event::SUCCESS, Event::SAVED, Event::UPDATED], new Meta(when: Action::UPDATE, info: $status));
					}

					return;
				}
			} else {
				$status = "The file '$file' is not writable";
			}
		} elseif ($this->_handle) {
			if ( $this->_handle->write($content) !== false)
			{
				$status = "Successfully wrote to file '$file'";
				$this->status($status);
				$this->trigger([Event::SUCCESS, Event::SAVED], new Meta(when: Action::SAVE, info: $status));

				return;
			}
			else
			{
				$status = "Failed to write to file '$file'";
			}
		} else {
			$status = "No file specified for edit";
		}
		
		$this->status($status);
		$this->trigger([Event::FAILURE], new Meta(when: Action::SAVE, info: $status));
	}
	
	/**
	 * Flushes the contents of a file.
	 * 
	 * @return IObj
	 */
	public function flush() {
		$path = $this->path();
		$file = $this->file();

		if (!$this->file()) {
			$this->status("No file specified");
			return $this;
		}

		if (!$this->allowedDir($path)) {
			$this->status( "Location is outside of allowed path.");
			return $this;
		}

		$filepath = $path.DIRECTORY_SEPARATOR.$file;

		$content = ($this->config('stripSlashes') && Val::isNotEmpty($this->contents()) && Str::is($this->contents()) ) ? stripslashes($this->contents()) : $this->contents();
		$status = '';

		if ($this->_handle) {
			$handle = $this->_handle->unwrap();
			if (is_resource($handle) && ftruncate($handle, 0) !== false) {
				$status = "Successfully emptied '$file'";
				$this->status($status);
				$this->trigger([Event::SUCCESS], new Meta(when: Action::UPDATE, info: $this->status()));
				return $this;
			} else {
				$status = "Failed to empty file '$file'";
			}
		} elseif ($file != '') {
			if (!$this->exists($filepath)) {
				$status = "File '$file' does not exist.";
			}
			elseif (is_writable($filepath) && !$this->config('lock')) {
				if (!file_put_contents($filepath, "") ) {
					$status = "Cannot empty file ($file)";
				} else {	
					$status = "Successfully emptied '$file'";
					$this->status($status);
					$this->trigger([Event::SUCCESS], new Meta(when: Action::UPDATE, info: $this->status()));
					return $this;
				}
			} else {
				$status = "The file '$file' is not writable";
			}
		} else {
			$status = "No file specified for edit";
		}
		
		$this->status($status);
		$this->trigger([Event::FAILURE], new Meta(when: Action::UPDATE, info: $this->status()));

		return $this;
	}

	/**
	 * Deletes a file.
	 * 
	 * @param boolean $confirm Confirm deletion
	 * 
	 * @return void
	 */
	protected function _delete(): void
	{
		$status = false;
		$path = $this->path();
		$file = $this->file();

		if (!$this->file()) {
			$this->status("No file specified");
			$this->trigger([Event::ACTION_FAILED, Event::FAILURE], new Meta(when: Action::DELETE, info: $this->status()));
			return;
		}

		if (!$this->allowedDir($path)) {
			$this->status( "Location is outside of allowed path.");
			$this->trigger([Event::FAILURE], new Meta(when: Action::DELETE, info: $this->status()));
			return;
		}

		$filepath = $path.DIRECTORY_SEPARATOR.$file;

		if ($filepath) {
			if ($this->exists($filepath)) {
				if (is_writable($filepath)) {
					if (unlink($filepath) === false) {
						$status = "Cannot delete file ($file)";
					} else {
						$status = "Successfully deleted file '$file'";
						$this->status($status);
						$this->trigger([Event::SUCCESS, Event::DELETED], new Meta(when: Action::DELETE, info: $this->status()));
						return;
					}
				} else {
					$status = "The file '$file' is not editable";
				}
			} else {
				$status = "File '$file' does not exist";
			}
		} else {
			$status = "No file specified for deletion";
		}
		
		$this->status($status);
		$this->trigger([Event::ACTION_FAILED, Event::FAILURE], new Meta(when: Action::DELETE, info: $this->status()));

		return;
	}
	/**
	 * Check if the file exists at the given path
	 * 
	 * @param string|null $path The path to the file, if null, the file name is obtained from the $this->file() function
	 * @return bool True if file exists, false otherwise
	 */
	public function exists($path = null): bool
	{
		$file = Val::isNotNull($path) ? self::fileBasename($path) : $this->file();
		$directory = Val::isNotNull($path) ? self::pathDirectory($path) : $this->path();
		$directory = realpath($directory);

		if (!$file || !$directory) {
			return false;
		}

		$path = Arr::join([$directory, $file], DIRECTORY_SEPARATOR);

		if (!$this->allowedDir($path)) {
			$this->status("Location is outside of allowed path.");
			return false;
		}

		return file_exists($path);
	}

	/**
	 * Check whether a concrete file path exists without initializing storage state.
	 *
	 * @param string|null $path
	 * @return bool
	 */
	public static function fileExists(?string $path): bool
	{
		if (Val::isNull($path) || $path === '') {
			return (bool)Dev::apply('_out', false);
		}

		$path = Dev::apply('_in', $path);
		$exists = is_string($path) && is_file($path);

		return (bool)Dev::apply('_out', $exists);
	}

	/**
	 * Check whether a concrete directory path exists without initializing storage state.
	 *
	 * @param string|null $path
	 * @return bool
	 */
	public static function directoryExists(?string $path): bool
	{
		if (Val::isNull($path) || $path === '') {
			return (bool)Dev::apply('_out', false);
		}

		$path = Dev::apply('_in', $path);
		$exists = is_string($path) && is_dir($path);

		return (bool)Dev::apply('_out', $exists);
	}

	/**
	 * Check whether a concrete path is readable without initializing storage state.
	 *
	 * @param string|null $path
	 * @return bool
	 */
	public static function isReadable(?string $path): bool
	{
		if (Val::isNull($path) || $path === '') {
			return (bool)Dev::apply('_out', false);
		}

		$path = Dev::apply('_in', $path);
		$isReadable = is_string($path) && is_readable($path);

		return (bool)Dev::apply('_out', $isReadable);
	}

	/**
	 * Advise whether an existing file, or the parent of a missing file, is writable.
	 * This does not create a file or guarantee that a later write will succeed.
	 *
	 * @param string|null $path Concrete target file path.
	 * @return bool
	 */
	public static function isWritable(?string $path): bool
	{
		if (Val::isNull($path) || $path === '') {
			return (bool)Dev::apply('_out', false);
		}

		$path = Dev::apply('_in', $path);
		if (!is_string($path) || $path === '') {
			return (bool)Dev::apply('_out', false);
		}

		if (is_file($path)) {
			$writable = is_writable($path);
		} elseif (file_exists($path) || is_link($path)) {
			$writable = false;
		} else {
			$parent = dirname($path);
			$writable = is_dir($parent) && is_writable($parent);
		}

		return (bool)Dev::apply('_out', $writable);
	}

	/**
	 * Read concrete file contents without initializing storage state.
	 *
	 * @param string|null $path
	 * @return string|null
	 */
	public static function fileContents(?string $path): ?string
	{
		if (Val::isNull($path) || $path === '') {
			return Dev::apply('_out', null);
		}

		$path = Dev::apply('_in', $path);
		if (!is_string($path) || !is_file($path) || !is_readable($path)) {
			return Dev::apply('_out', null);
		}

		$contents = file_get_contents($path);

		return Dev::apply('_out', $contents === false ? null : $contents);
	}

	/**
	 * Read raw bytes from a local regular file without creating it.
	 *
	 * Unlike fileContents(), this explicit bounded read does not apply content
	 * filters: a filter could expand the result beyond the requested byte limit.
	 *
	 * @throws \InvalidArgumentException For an invalid limit or non-local path.
	 * @throws \UnexpectedValueException For a non-regular target.
	 * @throws \RuntimeException For a missing or unreadable file or read failure.
	 * @throws \LengthException When the file exceeds the byte limit.
	 */
	public static function fileContentsBounded(string $path, int $maxBytes): string
	{
		if ($maxBytes < 0) {
			throw new \InvalidArgumentException('Maximum file bytes must not be negative.');
		}

		$hasScheme = preg_match('~^[a-z][a-z0-9+.-]*:~i', $path) === 1;
		$isDrivePath = preg_match('~^[a-z]:(?!//)~i', $path) === 1;
		if ($path === '' || Str::contains($path, "\0") || ($hasScheme && !$isDrivePath)) {
			throw new \InvalidArgumentException('A local file path is required.');
		}

		if (!file_exists($path)) {
			throw new \RuntimeException('File does not exist.');
		}

		if (!is_file($path)) {
			throw new \UnexpectedValueException('Target is not a regular file.');
		}

		if (!is_readable($path)) {
			throw new \RuntimeException('File is not readable.');
		}

		$handle = @fopen($path, 'rb');
		if ($handle === false) {
			throw new \RuntimeException('File could not be opened for reading.');
		}

		try {
			$stat = fstat($handle);
			if ($stat === false || ($stat['mode'] & 0170000) !== 0100000) {
				throw new \UnexpectedValueException('Target is not a regular file.');
			}

			if ($stat['size'] > $maxBytes) {
				throw new \LengthException('File exceeds the maximum byte count.');
			}

			return self::readBoundedHandle($handle, $maxBytes);
		} finally {
			fclose($handle);
		}
	}

	/**
	 * Read no more than the limit plus one probe byte from an already checked handle.
	 * The probe detects growth after the initial size check without returning a
	 * partial result. Keep this separate to exercise that race deterministically.
	 *
	 * @param resource $handle
	 */
	private static function readBoundedHandle($handle, int $maxBytes): string
	{
		$contents = '';
		while (true) {
			$remaining = $maxBytes - strlen($contents);
			$chunk = fread($handle, $remaining === 0 ? 1 : min(8192, $remaining));
			if ($chunk === false) {
				throw new \RuntimeException('File could not be read.');
			}

			if ($chunk === '') {
				if (!feof($handle)) {
					throw new \RuntimeException('File read stopped before end of file.');
				}
				return $contents;
			}

			if ($remaining === 0) {
				throw new \LengthException('File exceeds the maximum byte count.');
			}

			$contents .= $chunk;
		}
	}

	/**
	 * Return the basename for a concrete file path.
	 *
	 * @param string|null $path
	 * @return string|null
	 */
	public static function fileBasename(?string $path): ?string
	{
		if (Val::isNull($path) || $path === '') {
			return Dev::apply('_out', null);
		}

		$path = Dev::apply('_in', $path);
		if (!is_string($path)) {
			return Dev::apply('_out', null);
		}

		return Dev::apply('_out', basename($path));
	}

	/**
	 * Upload a file
	 *
	 * @param array $document The file to be uploaded
	 * @param bool $overwrite Whether to overwrite the file if it already exists
	 * @return IObj
	 */
	public function upload( $document, $overwrite = false ): IObj
	{
		$status = '';
			
		if ($document['name'] != '') {
			
			$extensions = $this->filter();
			
			if (preg_match($extensions, $document['name'])) {
				$location = $this->dirname .'/'. (($this->filename == '') ? basename($document['name']) : $this->file());
				if ($document['size'] > 1) {
					if (is_uploaded_file($document['tmp_name'])) {

						if (!$this->allowedDir($location)) {
							$this->status( "Location is outside of allowed path.");
							return $this;
						}

						if (!$this->exists( $location ) || $overwrite) {
							if (move_uploaded_file( $document['tmp_name'], $location )) {
								$status = 'Upload Completed Successfully';
								$this->trigger([Event::SUCCESS], new Meta(when: Action::CREATE, info: $this->status()));
							} else {
								$status = 'Transfer aborted for file ' . basename($document['name']) . '. Could not copy file';
							}
						} else {
							$status = 'Transfer aborted for file ' . basename($document['name']) . '. Cannot be overwritten'; 
						}
					} else {
						$status = 'Transfer aborted for file ' . basename($document['name']) . '. Not a valid file';
					}
				} else {
					$status = 'Upload of file ' . basename($document['name']) . ' Unsuccessful';
				}
			} else {
				$status = 'File "' . basename($document['name']) . '" is not an appropriate file type. Expecting '.$type.'. Upload failed.';
			}
		}
		
		$this->status($status);
		$this->trigger([Event::ACTION_FAILED, Event::FAILURE], new Meta(when: Action::CREATE, info: $this->status()));

		return $this;
	}


	/**
	 * Resolve the configured target. Parent directories must already exist.
	 */
	private function persistenceTarget(): string
	{
		$file = $this->file();
		$directory = $this->path();
		if (!$file || !$directory || !is_dir($directory)) {
			throw new InvalidFileTargetException('A file name and existing parent directory are required.');
		}
		if (str_contains($file, "\0") || basename($file) !== $file || $file === '.' || $file === '..') {
			throw new InvalidFileTargetException('The file name must be a single safe path segment.');
		}
		$root = realpath($this->config('root') ?: $directory);
		$parent = realpath($directory);
		if ($root === false || $parent === false || !($parent === $root || str_starts_with($parent, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))) {
			throw new InvalidFileTargetException('The parent directory is outside the configured root.');
		}
		$target = $parent.DIRECTORY_SEPARATOR.$file;
		if (is_link($target) || (file_exists($target) && !is_file($target))) {
			throw new InvalidFileTargetException('The target must be a regular file and must not be a symbolic link.');
		}
		return $target;
	}

	private function writeAll($handle, string $contents, string $target): void
	{
		$length = strlen($contents);
		$written = 0;
		while ($written < $length) {
			$count = @fwrite($handle, substr($contents, $written));
			if ($count === false || $count === 0) {
				throw new PartialFileWriteException("Write did not complete for {$target}.");
			}
			$written += $count;
		}
		if (!fflush($handle)) {
			throw new PartialFileWriteException("Could not flush the completed write for {$target}.");
		}
	}

	/**
	 * Replace the target with exactly the supplied bytes. Atomic replacement
	 * is opt-in and limited to the host filesystem's rename semantics.
	 */
	public function replace(string $contents): IObj
	{
		$target = null;
		$temporary = null;
		try {
			$target = $this->persistenceTarget();
			$directory = dirname($target);
			if (!is_writable($directory) || (file_exists($target) && !is_writable($target))) {
				throw new FileWriteDeniedException("The target is not writable: {$target}");
			}
			$destination = $target;
			if ($this->config('atomicReplace')) {
				$temporary = @tempnam($directory, '.bf-replace-');
				if ($temporary === false) {
					throw new FileWriteDeniedException("Could not create a temporary replacement in {$directory}.");
				}
				$destination = $temporary;
			}
			$handle = @fopen($destination, 'wb');
			if ($handle === false) {
				throw new FileWriteDeniedException("Could not open target for replacement: {$destination}");
			}
			try {
				$this->writeAll($handle, $contents, $destination);
			} finally {
				fclose($handle);
			}
			$written = @file_get_contents($destination);
			if ($written === false || $written !== $contents) {
				throw new PartialFileWriteException("Byte verification failed for {$destination}.");
			}
			if ($temporary !== null) {
				if (file_exists($target)) {
					$permissions = @fileperms($target);
					if ($permissions !== false) {
						@chmod($temporary, $permissions & 0777);
					}
				} else {
					@chmod($temporary, 0666 & ~umask());
				}
				if (!@rename($temporary, $target)) {
					throw new PartialFileWriteException("Could not move the completed temporary file into place: {$target}");
				}
			}
			$verified = @file_get_contents($target);
			if ($verified === false || $verified !== $contents) {
				throw new PartialFileWriteException("Final target byte verification failed for {$target}.");
			}
			$this->contents($contents);
			$status = "Successfully replaced file '" . basename($target) . "'";
			$this->status($status);
			$this->trigger([Event::SUCCESS, Event::SAVED, Event::UPDATED], new Meta(when: Action::UPDATE, info: $status, data: $target));
			return $this;
		} catch (InvalidFileTargetException|FileWriteDeniedException|PartialFileWriteException $exception) {
			$this->status($exception->getMessage());
			$this->trigger([Event::FAILURE, Event::ACTION_FAILED], new Meta(when: Action::UPDATE, info: $exception->getMessage(), data: $target));
			throw $exception;
		} finally {
			if ($temporary !== null && file_exists($temporary)) {
				@unlink($temporary);
			}
		}
	}

	/** Append bytes to the configured target without transforming them. */
	public function append(string $contents): IObj
	{
		$target = null;
		try {
			$target = $this->persistenceTarget();
			if (!is_writable(dirname($target)) || (file_exists($target) && !is_writable($target))) {
				throw new FileWriteDeniedException("The target is not writable: {$target}");
			}
			$handle = @fopen($target, 'ab');
			if ($handle === false) {
				throw new FileWriteDeniedException("Could not open target for append: {$target}");
			}
			try {
				$this->writeAll($handle, $contents, $target);
			} finally {
				fclose($handle);
			}
			$status = "Successfully appended to file '" . basename($target) . "'";
			$this->status($status);
			$this->trigger([Event::SUCCESS, Event::SAVED], new Meta(when: Action::SAVE, info: $status, data: $target));
			return $this;
		} catch (InvalidFileTargetException|FileWriteDeniedException|PartialFileWriteException $exception) {
			$this->status($exception->getMessage());
			$this->trigger([Event::FAILURE, Event::ACTION_FAILED], new Meta(when: Action::SAVE, info: $exception->getMessage(), data: $target));
			throw $exception;
		}
	}

	/** NOT IMPLEMENTED: record boundaries and idempotency semantics need review. */
	public function appendOnce(string $contents): IObj
	{
		throw new NotImplementedException('FileSystem::appendOnce() is NOT IMPLEMENTED.');
	}

	/** NOT IMPLEMENTED: shared cross-process coordination is not yet implemented or tested. */
	public function lock(): IObj
	{
		$target = $this->persistenceTarget();
		self::$_lockRegistry[$target] = [
			'state' => 'not_implemented',
			'pid' => getmypid(),
			'requested_at' => microtime(true),
		];
		throw new NotImplementedException('FileSystem::lock() is NOT IMPLEMENTED; the request was recorded for diagnostics only.');
	}

	/** NOT IMPLEMENTED: shared cross-process coordination is not yet implemented or tested. */
	public function unlock(): IObj
	{
		$target = $this->persistenceTarget();
		self::$_lockRegistry[$target] = [
			'state' => 'unlock_not_implemented',
			'pid' => getmypid(),
			'requested_at' => microtime(true),
		];
		throw new NotImplementedException('FileSystem::unlock() is NOT IMPLEMENTED; no lock state was changed.');
	}

	/** Process-local diagnostics only; this registry does not provide locking. */
	public static function lockRegistry(): array
	{
		return self::$_lockRegistry;
	}

	/**
	 * Filter the files based on the specified type
	 * 
	 * @param mixed $type (null, 'image', 'document', 'file', 'web', or an array)
	 * @return IObj|string|array
	 */
	public function filter($type = null): IObj|string|array
	{
		if ( Val::isNull($type) ) {
			return $this->config('filter');
		}
		
		if ( Arr::is($type) ) {
			$array = $type;
			$type = 'custom';
		}
		
		switch ($type) {
		case 'image':
			$extensions = ['.gif','.jpeg','.tiff','.jpg','.tif','.png','.bmp'];
		  	break;
		case 'document':
			$extensions = ['.pdf','.doc','.docx','.txt'];
		  	break;
		default:
		case 'file':
			$extensions = [];
			break;
		case 'web':
			$extensions = ['.htm','.html','.pl','.txt'];
			break;
		case 'custom':
			$extensions = $array;
			break;
		}
		
		$this->config('filter', $extensions);

		return $this;
	}

	/**
	 * Get the regular expression pattern for the filter type
	 * 
	 * @return string (regex pattern)
	 */
	private function filter_regex (): string
	{
		$type = $this->config('filter');
		$pattern = '';
		if ( Arr::is($type) ) {
			$pattern = "/\\" . Arr::join($type, '$|\\') . "$/i";
		}
		return $pattern;
	}

	/**
	 * List the directory files
	 * 
	 * @param boolean $table (if true, return the files in a table format)
	 * @param mixed $href (base URL for the files)
	 * @param mixed $query_r (query string for the URL)
	 * @return mixed (string or array of file names)
	 */
	public function listDir($table = false, $href = null, $query_r = null) {
		$output = '';
		$href = HTML::href($href, false);
		$extensions = $this->filter();
		$dir = $this->path();

		if (!$this->allowedDir($dir)) {
			$this->status( "Location is outside of allowed path.");
			return false;
		}

		$filters = $this->config('filter');

		$filter = (Arr::is($filters) && Arr::isNotEmpty($filters))
			? '{'.Arr::join(Arr::map($filters, fn ($extension) => '*' . $extension), ',').'}'
			: '*';

		$files = glob($this->path().DIRECTORY_SEPARATOR.$filter, GLOB_BRACE);

		$files = (new Collection($files ?: []))
			->map(fn ($file) => basename($file))
			->contents();

		// $files = scandir($this->path());
		
		if ($table) {
			$output = HTML::table($files, '', $href, $query_r, '#c0c0c0', '', 1, 1, $dir, $dir);
		} else {
			$output = $files;
		}

		$this->status('Success');

		return $output;
	}

	/**
	 * Return directory entries as a predictable iterable list.
	 *
	 * This helper only inspects the target directory. Missing or disallowed
	 * directories return an empty list and are not created.
	 *
	 * @return array
	 */
	public function entries(): array
	{
		$entries = $this->listDir(false);

		if (!Arr::is($entries)) {
			return Dev::apply('_out', []);
		}

		$entries = Arr::sort($entries);

		return Dev::apply('_out', $entries);
	}

	/**
	 * List matching regular-file basenames from exactly one local directory.
	 * `*` matches zero or more Unicode characters and `?` one character;
	 * other pattern characters are literal. Hidden names are included, matching
	 * is case-sensitive on every host, and symlinks are excluded. The byte-order
	 * sort and lack of content filters keep this read-only result predictable.
	 *
	 * @return array<string> Sorted basenames, or [] for no matches.
	 * @throws \InvalidArgumentException For invalid local path or pattern.
	 * @throws \UnexpectedValueException For a non-directory target.
	 * @throws \RuntimeException For missing/unreadable directory or scan error.
	 */
	public static function matchingFiles(string $directory, string $pattern = '*'): array
	{
		$hasScheme = preg_match('~^[a-z][a-z0-9+.-]*:~i', $directory) === 1;
		$isDrivePath = preg_match('~^[a-z]:(?!//)~i', $directory) === 1;
		if ($directory === '' || Str::has($directory, "\0") || ($hasScheme && !$isDrivePath)) {
			throw new \InvalidArgumentException('A local directory path is required.');
		}
		if ($pattern === '' || $pattern === '..' || Str::has($pattern, '/')
			|| Str::has($pattern, '\\') || Str::has($pattern, "\0")
			|| Str::has($pattern, '[') || Str::has($pattern, ']')
			|| preg_match('//u', $pattern) !== 1) {
			throw new \InvalidArgumentException('Pattern must be a UTF-8 basename using only * and ? wildcards.');
		}
		if (!file_exists($directory)) {
			throw new \RuntimeException('Directory does not exist.');
		}
		if (!is_dir($directory)) {
			throw new \UnexpectedValueException('Target is not a directory.');
		}
		if (!is_readable($directory)) {
			throw new \RuntimeException('Directory is not readable.');
		}

		// Compile the validated bytes directly: value filters must not rewrite
		// the caller's pattern during this read-only directory scan.
		$wildcards = '';
		for ($index = 0, $length = strlen($pattern); $index < $length; $index++) {
			$byte = $pattern[$index];
			$wildcards .= $byte === '*' ? '.*' : ($byte === '?' ? '.' : preg_quote($byte, '~'));
		}
		$expression = '~\A' . $wildcards . '\z~us';
		$entries = @scandir($directory, SCANDIR_SORT_NONE);
		if ($entries === false) {
			throw new \RuntimeException('Directory could not be listed.');
		}

		$matches = [];
		$last = substr($directory, -1);
		$prefix = $directory . ($last === '/' || $last === DIRECTORY_SEPARATOR ? '' : DIRECTORY_SEPARATOR);
		foreach ($entries as $entry) {
			if ($entry === '.' || $entry === '..' || preg_match($expression, $entry) !== 1) {
				continue;
			}
			$target = $prefix . $entry;
			if (!is_link($target) && is_file($target)) {
				$matches[] = $entry;
			}
		}
		sort($matches, SORT_STRING);
		return $matches;
	}

	/**
	 * Return file contents split into iterable line values.
	 *
	 * This helper reads the current file target when one is configured,
	 * otherwise it splits the in-memory contents value. Missing files return
	 * an empty list and are not created.
	 *
	 * @param string $eol
	 * @return array
	 */
	public function lines(string $eol = PHP_EOL): array
	{
		$eol = Dev::apply('_in', $eol);
		$contents = null;
		$file = $this->file();

		if ($file) {
			$path = $this->path();
			$filepath = $path.DIRECTORY_SEPARATOR.$file;

			if (!$this->allowedDir($filepath) || !$this->exists($filepath) || !is_readable($filepath)) {
				return Dev::apply('_out', []);
			}

			$contents = file_get_contents($filepath);
		} elseif (Val::isNotNull($this->contents())) {
			$contents = $this->contents();
		}

		if (!Str::is($contents) || $contents === '') {
			return Dev::apply('_out', []);
		}

		if ($eol === '') {
			return Dev::apply('_out', [$contents]);
		}

		return Dev::apply('_out', Str::split($contents, $eol));
	}

	/**
	 * Get or set the contents of the file
	 *
	 * @param string|null $data The data to set as the contents of the file
	 *
	 * @return mixed The contents of the file
	 */
	public function contents($data = null): mixed
	{
		if (Val::isNull($data)) return $this->_contents;
		
		$this->_contents = $data;

		return $this;
	}

	/**
	 * Copy a file to a specified destination
	 *
	 * @param string      $dest      The destination to copy the file to
	 * @param string|null $original  The path to the original file, if not the file property of the object
	 * @param bool        $remove_orig If true, the original file will be removed after the copy is complete
	 *
	 * @return string A status message indicating the result of the copy
	 */
	public function copy( $dest, $original = null, $remove_orig = false, bool $overwrite = false ): IObj
	{
		if (!$original && !$this->file()) {
			$this->status("No file specified");
			return $this;
		}

		$file = Val::isNotNull($original) ? $original : $this->path().DIRECTORY_SEPARATOR.$this->file();

		if (!$this->allowedDir($file)) {
			$this->status( "Location is outside of allowed path.");
			return $this;
		}

		if (!$this->allowedDir($dest)) {
			$this->status( "Destination is outside of allowed path.");
			return $this;
		}

		$target = self::directoryExists($dest)
			? Arr::join([$this->normalizeDirectoryPath($dest), self::fileBasename($file)], DIRECTORY_SEPARATOR)
			: $dest;
		$targetDirectory = self::pathDirectory($target);

		if ($target === '' || !self::directoryExists($targetDirectory)) {
			$status = "No file destination specified or destination does not exist";
		} elseif (!$this->allowedDir($target)) {
			$status = "Destination is outside of allowed path.";
		} elseif (!self::fileExists($file)) {
			$status = "File '$file' does not exist";
		} else {
			$targetExists = self::fileExists($target);
			if ($targetExists && !$overwrite) {
				$status = "Copy aborted. File cannot be overwritten";
			} elseif (!copy($file, $target)) {
				$status = "Copy failed: file could not be moved";
			} else {
				$status = "Successfully copied file";
				$this->status($status);
				$this->trigger([Event::SUCCESS], new Meta(when: $targetExists && $overwrite ? Action::UPDATE : Action::CREATE, info: $this->status(), data: $target));

				if ($remove_orig && unlink($file)) {
					$this->dirname = $targetDirectory;
				}

				return $this;
			}
		}

		$this->status($status);
		$this->trigger([Event::FAILURE], new Meta(when: Action::CREATE, info: $this->status(), data: $target ?? $dest));

		return $this;
	}

	/**
	 * move function
	 *
	 * This function moves a file or directory to the specified destination.
	 *
	 * @param string $dest    The destination to move the file or directory to.
	 * @param string $original The original file or directory to be moved. If not provided, the current file or directory will be used.
	 *
	 * @return IObj
	 */
	public function move( $dest, $original = null): IObj
	{
		$this->copy( $dest, $original, true );

		return $this;
	}

	/**
	 * allowedDir function
	 *
	 * This function checks if the directory is within the allowed base directory.
	 *
	 * @param string $path The path of the directory to be checked.
	 *
	 * @return bool Returns true if the directory is within the allowed base directory, and false otherwise.
	 */
	private function allowedDir( $path )
	{
		$root = @realpath ( $this->config('root') );
		$dir = @realpath($path);


		if ( !$root ) {
			// return false;
			$root = @realpath($this->dirname) ? @realpath($this->dirname) : ( $this->dirname ? $this->dirname : DIRECTORY_SEPARATOR );
		}

		if ( !$dir ) {
			$dir = Str::make($path)
				->replace('..'.DIRECTORY_SEPARATOR, '')
				->replace(DIRECTORY_SEPARATOR.'..', '')
				->val();
		}

		$len1 = Str::len($root);
		$len2 = Str::len($dir);

		$position = ( $len2 > 0 ) ? Str::pos($dir, $root) : 0;

		$allowed = ( $len1 <= $len2 && $position === 0 ) ? true : false;

		return $allowed;
	}

	/**
	 * __destruct function
	 *
	 * This function is automatically called when the object is destroyed. It closes any open connections.
	 *
	 * @return void
	 */
	public function __destruct() {
		$this->close();
		parent::__destruct();
	}

	/**
	 * Create a new directory.
	 *
	 * @param string|null $dir The directory path, relative to the configured target path.
	 * @param bool $recursive Whether to create missing parent directories.
	 * @param int $permissions Directory permissions used for newly created directories.
	 * @return IObj
	 */
	public function mkdir( $dir = null, bool $recursive = false, int $permissions = 0777 ): IObj
	{
		$dir = $dir ? $this->path().DIRECTORY_SEPARATOR.$dir : $this->path();

		if (!$this->allowedDirectoryTarget($dir)) {
			$this->status( "Location is outside of allowed path.");
			$this->trigger([Event::FAILURE], new Meta(when: Action::CREATE, info: $this->status(), data: $dir));
			return $this;
		}

		if (self::directoryExists($dir)) {
			$this->status("Directory already exists");
			return $this;
		}

		if (mkdir($dir, $permissions, $recursive)) {
			$this->status("Directory created successfully");
			$this->trigger([Event::SUCCESS], new Meta(when: Action::CREATE, info: $this->status(), data: $dir));
			return $this;
		}

		$this->status("Directory could not be created");
		$this->trigger([Event::FAILURE], new Meta(when: Action::CREATE, info: $this->status(), data: $dir));

		return $this;
	}

	private function allowedDirectoryTarget(string $path): bool
	{
		$root = realpath($this->config('root'));
		if (!$root) {
			return $this->allowedDir($path);
		}

		$target = realpath($path) ?: $this->resolvePendingPath($path);
		$root = $this->normalizeDirectoryPath($root);
		$target = $this->normalizeDirectoryPath($target);

		return $target === $root || Str::pos($target, $root.DIRECTORY_SEPARATOR) === 0;
	}

	private function resolvePendingPath(string $path): string
	{
		$tail = Arr::make([]);
		$cursor = $path;

		while (!realpath($cursor)) {
			$parent = self::pathDirectory($cursor);
			if ($parent === $cursor) {
				break;
			}

			$tail->unshift(self::fileBasename($cursor));
			$cursor = $parent;
		}

		$base = realpath($cursor) ?: $cursor;

		return $tail->isNotEmpty()
			? Arr::join([$base, $tail->join(DIRECTORY_SEPARATOR)->val()], DIRECTORY_SEPARATOR)
			: $base;
	}

	/**
	 * Return the directory component for a concrete path.
	 *
	 * @param string $path
	 * @return string
	 */
	public static function pathDirectory(string $path): string
	{
		$info = pathinfo($path);

		return Arr::make($info)->get('dirname') ?? '';
	}

	private function normalizeDirectoryPath(string $path): string
	{
		return rtrim(
			Str::make($path)
				->replace('/', DIRECTORY_SEPARATOR)
				->replace('\\', DIRECTORY_SEPARATOR)
				->val(),
			DIRECTORY_SEPARATOR
		);
	}
}
>>>>>>> master

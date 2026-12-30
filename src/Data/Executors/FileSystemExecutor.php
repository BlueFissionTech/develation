<?php

namespace BlueFission\Data\Executors;

use BlueFission\Prototypes\Contracts\Executor;
use BlueFission\Prototypes\Macro;
use BlueFission\Prototypes\Statement;
use RuntimeException;
use SplFileInfo;

/**
 * Executes filesystem-oriented Macros without making Macro or Operation
 * dependent on filesystem APIs. A root optionally constrains all targets.
 */
final class FileSystemExecutor implements Executor
{
    private ?string $root;

    public function __construct(?string $root = null)
    {
        if ($root === null) {
            $this->root = null;
            return;
        }

        $resolved = realpath($root);
        if ($resolved === false || !is_dir($resolved)) {
            throw new RuntimeException('Filesystem executor root must be an existing directory.');
        }

        $this->root = rtrim($resolved, DIRECTORY_SEPARATOR);
    }

    /**
     * Callable executor contract:
     * (Macro $macro, array $arguments, array $context, mixed $operation)
     */
    public function __invoke(
        Macro $macro,
        array $arguments = [],
        array $context = [],
        mixed $operation = null
    ): mixed {
        return $this->execute(
            $macro,
            $arguments,
            $context,
            $operation instanceof \BlueFission\Prototypes\Operation ? $operation : null
        );
    }

    public function execute(
        Macro $macro,
        array $arguments = [],
        array $context = [],
        ?\BlueFission\Prototypes\Operation $operation = null
    ): mixed {
        $action = $this->action($macro);
        $subject = $macro->subject();

        if ($subject === null) {
            $subject = $this->descriptor($macro)['resource'] ?? null;
        }

        $path = $this->resolvePath($subject, $macro->indirectObject());
        $payload = array_key_exists('contents', $arguments)
            ? $arguments['contents']
            : (array_key_exists('data', $arguments)
                ? $arguments['data']
                : $macro->object());

        return match ($action) {
            'read' => $this->read($path),
            'create' => $this->create($path, $payload, (bool) ($arguments['overwrite'] ?? false)),
            'update' => $this->update($path, $payload),
            'delete' => $this->delete($path),
            default => throw new RuntimeException("Unsupported filesystem macro action: {$action}"),
        };
    }

    /**
     * Optional observer suitable for Operation's observer callback.
     * It inspects the filesystem independently of the executor's return value.
     */
    public function observe(
        mixed $result,
        array $arguments,
        array $context,
        mixed $operation
    ): Statement {
        if (!is_object($operation) || !method_exists($operation, 'macro')) {
            throw new RuntimeException('Filesystem observation requires an operation-like carrier.');
        }
        $macro = $operation->macro();
        if (!$macro instanceof Macro) {
            throw new RuntimeException('Filesystem observation requires a Macro-bearing operation.');
        }
        $action = $this->action($macro);
        $subject = $macro->subject();
        if ($subject === null) {
            $subject = $this->descriptor($macro)['resource'] ?? null;
        }
        $path = $this->resolvePath($subject, $macro->indirectObject());

        if ($action === 'delete') {
            $parent = dirname($path);
            if (!is_dir($parent) || !is_readable($parent)) {
                throw new RuntimeException('Cannot establish file absence because the parent directory is not readable.');
            }

            return new Statement([
                'subject' => $subject,
                'predicate' => 'exists',
                'object' => file_exists($path) || is_link($path),
                'modality' => 'assertion',
            ]);
        }

        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Filesystem target is not readable for observation.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Filesystem target could not be observed.');
        }

        return new Statement([
            'subject' => $subject,
            'predicate' => 'contents',
            'object' => $contents,
            'modality' => 'assertion',
        ]);
    }

    private function action(Macro $macro): string
    {
        $predicate = $macro->predicate();
        if (is_string($predicate) && $predicate !== '') {
            return strtolower($predicate);
        }

        $action = $this->descriptor($macro)['action'] ?? null;
        return is_string($action) ? strtolower($action) : '';
    }

    private function descriptor(Macro $macro): array
    {
        foreach ($macro->operations() as $operation) {
            if (is_array($operation)) {
                return $operation;
            }
        }
        return [];
    }

    private function resolvePath(mixed $subject, mixed $base = null): string
    {
        if ($subject instanceof SplFileInfo) {
            $subject = $subject->getPathname();
        } elseif (is_object($subject)) {
            if (method_exists($subject, 'getPathname')) {
                $subject = $subject->getPathname();
            } elseif (method_exists($subject, 'path')) {
                $base = $subject->path();
                $name = $subject->basename ?? $subject->filename ?? null;
                $subject = is_string($name) && $name !== ''
                    ? $base . DIRECTORY_SEPARATOR . $name
                    : $base;
            } elseif ($subject instanceof \Stringable) {
                $subject = (string) $subject;
            }
        }

        if (!is_string($subject) || trim($subject) === '' || str_contains($subject, "\0")) {
            throw new RuntimeException('Filesystem Macro requires a valid path subject.');
        }

        $isSubjectAbsolute = str_starts_with($subject, DIRECTORY_SEPARATOR)
            || (strlen($subject) >= 3 && ctype_alpha($subject[0])
                && $subject[1] === ':' && ($subject[2] === '/' || $subject[2] === chr(92)));
        if (!$isSubjectAbsolute && $base !== null) {
            $basePath = $this->basePath($base);
            if ($basePath !== null && $basePath !== '') {
                $subject = rtrim($basePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $subject;
            }
        }

        if ($this->root === null) {
            return $subject;
        }

        $isDriveAbsolute = strlen($subject) >= 3
            && ctype_alpha($subject[0])
            && $subject[1] === ':'
            && ($subject[2] === '/' || $subject[2] === chr(92));
        $isAbsolute = str_starts_with($subject, DIRECTORY_SEPARATOR) || $isDriveAbsolute;

        if ($isAbsolute) {
            $candidate = $subject;
        } else {
            $candidate = $this->root . DIRECTORY_SEPARATOR . $subject;
        }

        $parent = realpath(dirname($candidate));
        if ($parent === false || !$this->isWithinRoot($parent)) {
            throw new RuntimeException('Filesystem target is outside the configured root or its parent does not exist.');
        }

        if (file_exists($candidate) || is_link($candidate)) {
            $resolved = realpath($candidate);
            if ($resolved === false || !$this->isWithinRoot($resolved)) {
                throw new RuntimeException('Filesystem target resolves outside the configured root.');
            }
            return $parent . DIRECTORY_SEPARATOR . basename($candidate);
        }

        return $parent . DIRECTORY_SEPARATOR . basename($candidate);
    }

    private function basePath(mixed $base): ?string
    {
        if (is_string($base)) return $base;
        if ($base instanceof SplFileInfo) return $base->getPathname();
        if (is_object($base) && method_exists($base, 'path')) {
            $path = $base->path();
            return is_string($path) ? $path : null;
        }
        if ($base instanceof \Stringable) return (string) $base;
        return null;
    }

    private function isWithinRoot(string $path): bool
    {
        if ($this->root === null) return true;
        $root = rtrim($this->root, DIRECTORY_SEPARATOR);
        $path = rtrim($path, DIRECTORY_SEPARATOR);

        return $path === $root
            || str_starts_with($path, $root . DIRECTORY_SEPARATOR);
    }

    private function read(string $path): string
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Filesystem target does not exist as a readable file.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Filesystem read failed.');
        }

        return $contents;
    }

    private function create(string $path, mixed $contents, bool $overwrite): array
    {
        $parent = dirname($path);
        if (!is_dir($parent) || !is_writable($parent)) {
            throw new RuntimeException('Filesystem parent directory is not writable.');
        }
        if ((file_exists($path) || is_link($path)) && !$overwrite) {
            throw new RuntimeException('Filesystem target already exists.');
        }
        if (!is_string($contents) && !is_numeric($contents) && !($contents instanceof \Stringable)) {
            throw new RuntimeException('Filesystem create payload must be string-compatible.');
        }

        $bytes = $this->writeContents($path, (string) $contents, !$overwrite);
        return ['action' => 'create', 'path' => $path, 'bytes' => $bytes];
    }

    private function update(string $path, mixed $contents): array
    {
        if (!is_file($path) || !is_writable($path)) {
            throw new RuntimeException('Filesystem update requires an existing writable file.');
        }
        if (!is_string($contents) && !is_numeric($contents) && !($contents instanceof \Stringable)) {
            throw new RuntimeException('Filesystem update payload must be string-compatible.');
        }

        $bytes = $this->writeContents($path, (string) $contents, false);
        return ['action' => 'update', 'path' => $path, 'bytes' => $bytes];
    }

    private function writeContents(string $path, string $contents, bool $exclusive): int
    {
        $handle = @fopen($path, $exclusive ? 'x+b' : 'c+b');
        if ($handle === false) {
            throw new RuntimeException($exclusive
                ? 'Filesystem create failed or target already exists.'
                : 'Filesystem target could not be opened for writing.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Filesystem target could not be locked for writing.');
            }
            if (!$exclusive && !ftruncate($handle, 0)) {
                throw new RuntimeException('Filesystem target could not be truncated for replacement.');
            }

            $written = 0;
            $length = strlen($contents);
            while ($written < $length) {
                $count = fwrite($handle, substr($contents, $written));
                if ($count === false || $count === 0) {
                    throw new RuntimeException('Filesystem write stopped before all bytes were written.');
                }
                $written += $count;
            }

            if (!fflush($handle)) {
                throw new RuntimeException('Filesystem write could not be flushed.');
            }

            return $written;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function delete(string $path): array
    {
        if (!is_file($path) || !is_writable($path)) {
            throw new RuntimeException('Filesystem delete requires an existing writable file.');
        }
        if (!unlink($path)) {
            throw new RuntimeException('Filesystem delete failed.');
        }

        return ['action' => 'delete', 'path' => $path, 'deleted' => true];
    }
}

<p align="center">
  <img src="docs/assets/develation-circle-logo.png" alt="DevElation logo" width="144">
</p>

# DevElation: A PHP Library for Graceful Development

[![Packagist Version](https://img.shields.io/packagist/v/bluefission/develation.svg)](https://packagist.org/packages/bluefission/develation)
[![Packagist Downloads](https://img.shields.io/packagist/dt/bluefission/develation.svg)](https://packagist.org/packages/bluefission/develation)
[![License](https://img.shields.io/packagist/l/bluefission/develation.svg)](https://packagist.org/packages/bluefission/develation)

Welcome to the central documentation of **DevElation**, a comprehensive PHP library designed to simplify the development of large and complex projects. This library addresses the intricacies of modern PHP development with a suite of tools that cater to a wide range of functionalities, from basic data type handling to advanced system management and beyond. It is a property of Blue Fission Technology and is currently available under the MIT license.

## Philosophy

DevElation is built with the philosophy of reducing code complexity and promoting interconnectedness. It embraces the notion that robust application development can be made more approachable through a suite of well-organized, intuitive modules. The library is not just a bag of utility functions; it is a set of hookable value objects, data objects, behaviors, services, and helpers that are meant to participate in an application lifecycle.

Central to DevElation's design is the principle of rapid prototyping without throwing away architecture. Primitives such as `Val`, `Str`, `Arr`, `Num`, `Flag`, `Date`, `Func`, `Ref`, and `Obj` should be treated as first-class citizens when values are captured, mutated, validated, observed, or passed through more than a trivial boundary. Static helpers remain appropriate for one-off hookable operations, while fluent objects are preferred when a value has a lifecycle.

The library's dependency injection-friendly architecture means that scaling and enhancing functionality is often a matter of changing the injected class or storage backend. File, session, memory, SQL, Mongo, queue, schema, graph, service, connection, CLI, HTTP, HTML, and parsing classes are intentionally shaped around repeatable signatures so consumers can grow from simple scripts to structured systems without rewriting every call site.

The pervasive event-driven approach throughout DevElation, where even simple data types can participate in events, hooks, filters, constraints, snapshots, and dynamic slots, reflects the library's commitment to intricate yet manageable systems. Complexity should live with the object that owns the data or behavior, not in scattered procedural glue.

This granular empowerment leads to a development style where maintainability and readability are not at odds with power. DevElation code should prefer package-owned classes and interfaces when they already exist, keep features general and reusable, avoid consumer-specific coupling, and expose stable APIs that can be inherited, decorated, filtered, or composed.

In practice:

- Use DevElation objects for values and structures that will be worked with repeatedly.
- Use static helpers for single hookable operations.
- Use global helper functions as constructor/factory shortcuts only.
- Let returned objects own their fluent behavior.
- Prefer DevElation data, connection, service, CLI, HTML, parsing, security, and system utilities over ad-hoc raw PHP when the package already owns the capability.
- Keep public features package-owned and broadly useful; consuming projects should consume or extend DevElation, not define its internal concerns.

## Features Overview

### Event Handling (`Behavior`)
DevElation implements a behavior-driven event handling system, which includes `Event`, `State`, and `Action`. These behaviors allow for reactive and decoupled components, making your application more modular and maintainable.

- [Event Handling Documentation](behavior.md)
- [Behavior Lifecycle Patterns](parser-runtime-behaviors.md)
- [Hooks, Filters, And Events Reference](hooks_events.md)

### Data Types
A collection of wrapper classes around PHP's primitive data types that offer enhanced functionality and utility methods.

- [Data Types Documentation](datatypes.md)
- [Opt-in String Entity Decoding](docs/string-entity-decoding-contract.md)
- [Ref Primitive Documentation](ref.md)
- [DevElation Capability Surface](capability_surface.md)
- [Usage Readiness Checklist](usage_readiness_checklist.md)
- [Runtime and Extension Benchmark Matrix](runtime_benchmarks.md)

Static helpers: most `Val`/`Obj`-based classes expose their underscored instance helpers as static shorthand. For example, `Str` has an internal `_pluralize()` instance method which can be invoked statically via `Str::pluralize('comment')` thanks to `Val::__callStatic`. This pattern is used throughout the library and examples.

Global helper functions: Composer autoloads `src/functions.php`, which provides short factory entrypoints for the highest-use object lifecycles. These helpers instantiate or factory-wrap objects; they do not replace object methods. Chain from the returned object for behavior.

```php
use BlueFission\DataTypes;

$title = str(' release notes ')->trim()->capitalize()->val();
$items = arr(['first', 'second'])->reverse()->join(', ')->val();
$record = obj(['count' => 3], ['count' => DataTypes::NUMBER]);
$document = doc()->contents('Draft text');
$handle = ref(fopen('php://temp', 'r+'))->owned(true);
$handle->write('data');
```

Available helpers:

- `val(mixed $value = null): Val`
- `str(mixed $value = null): Str`
- `arr(mixed $value = null): Arr`
- `num(mixed $value = null): Num`
- `flag(mixed $value = null): Flag`
- `func(mixed $value = null): Func`
- `ref(mixed $value = null): Ref`
- `obj(array|object|null $data = null, array $types = []): Obj`
- `collect(mixed $value = null): Collection`
- `datetime(mixed $value = null): Date`
- `filesystem(mixed $config = null): FileSystem`
- `doc(): Data\File`
- `directory(?IData $storage = null): Data\Directory`

The names intentionally avoid PHP built-ins such as `file()` and `date()`. Use
`doc()` for a DevElation file object and `datetime()` for a DevElation date
object.

Helper API notes:

- Prefer an object lifecycle when a value is changed or inspected more than a couple of times. Prefer static helpers for one-off hookable operations.
- Use `Val::make($value)`, `Val::copy()`, `Val::as($target)`, `snapshot()`, `recall()`, `reset()`, and `if(...)->then(...)->otherwise(...)` when generic values need lifecycle, branching, or change tracking. Without an open `if()` chain, `and()`, `or()`, `xor()`, `nor()`, and `not()` apply native bitwise operations to the root value. After `if()` starts a conditional chain, those helpers mutate the temporary logical condition only; `then()` / `otherwise()` consume it, and `endif()` discards it explicitly.
- Use `Arr::has($array, $value)` for value checks. Use `Arr::hasKey($array, $key)` for key checks, and `Arr::hasValue($array, $value, true)` or `Arr::contains($array, $value, true)` when strict value matching matters.
- Use `Arr::merge($base, $next)` when associative keys should be replaced recursively and numeric list values should be appended when unique. Use `Arr::append($base, $next)` for append-only numeric list behavior.
- Use `Arr::replace($base, $next)` or `Arr::make($base)->replace($next)` for shallow `array_replace` semantics: later string and numeric keys overwrite earlier values, including whole nested arrays. Unlike `Arr::merge()`, it does not recurse or append list entries.
- Use `Arr::filter($array, $callback)`, `Arr::map($array, $callback)`, `Arr::diff($left, $right)`, `Arr::diffKey($left, $right, ...$others)`, `Arr::intersect($left, $right)`, `Arr::slice($array, $offset, $length)`, `Arr::splice($array, $replacement, $offset, $length)`, `Arr::join($array, $separator)`, and `Arr::reverse($array, $preserveKeys)` for common array transforms that should stay on the DevElation helper surface. `diffKey()` compares keys only, retains source keys/values, and accepts multiple comparison arrays; its instance form returns a new `Arr` while its static form returns a plain array.
- Use `Arr::sortDesc($map)` for a key-preserving native array result or `Arr::make($map)->sortDesc()` for fluent mutation. It follows PHP `arsort(..., SORT_REGULAR)` comparison and stable tie order; use `Arr::sort()` for reindexed list sorting.
- `Arr::map()` / `Arr::filter()` and `Collection::map()` / `Collection::filter()` share traversal semantics: callbacks may accept `value` or `value, key`, and retained or mapped values preserve their original keys.
- `Arr::isEmpty()` / `isNotEmpty()` describe structural cardinality: any retained element counts, including `false`, `0`, an empty string, or `null`, and sparse numeric keys remain significant after `filter()`. Use `values()` when a dense list is required. Scalar `Val` and `Flag` emptiness semantics remain separate from array cardinality.
- Use `Arr::values($array)` to reindex list values while preserving order. Use `BlueFission\Net\HTTP::pathSegment($segment)` to encode a single URL path segment; `HTTP::urlScheme()`, `HTTP::urlHost()`, `HTTP::urlPort()`, `HTTP::urlPath()`, or `HTTP::urlParts()` for normalized URL component parsing; `HTTP::jsonDecode()` for deterministic JSON fallback handling; and `HTTP::headerLine()`, `HTTP::statusText()`, or `HTTP::statusLine()` for side-effect-free HTTP metadata helpers.
- Use `Arr::sum($array)` or `Arr::make($array)->sum()` for a non-mutating total of integers, floats, and numeric strings. Empty arrays total `0`; non-numeric entries throw `InvalidArgumentException`. Native `array_sum()` remains appropriate at a low-level boundary when its permissive coercion is intentional.
- Use `Arr::lowest($values)` / `Arr::highest($values)` (or the instance helpers) for value-preserving finite numeric collection extrema, for example `Arr::lowest([2.5, 1.25])` returns `1.25`. These non-mutating reads accept only integers and floats, compare mixed integer/float values without rounding large integers to floats, reject non-finite and mixed nonnumeric entries, and throw `UnderflowException` on an empty array. Equal nonzero values keep the first encountered type; negative zero wins a lowest tie and positive zero a highest tie. Existing `min()` / `max()` remain integer-oriented; binary `Num::min()` has a distinct operand contract.
- `HTTP::jsonEncode($value, $flags, $depth)` forwards optional native JSON flags and nesting depth; omitting them preserves the existing output. `HTTP::jsonDecode($json, $assoc, $default, $depth, $flags)` still returns the caller's default on a decode error unless `JSON_THROW_ON_ERROR` is passed. With that flag, native `JsonException` propagates and the default is never used; valid JSON `null` remains distinct from invalid input. Use `JSON_THROW_ON_ERROR` without recovery flags when malformed UTF-8 must be rejected. Recovery flags such as `JSON_INVALID_UTF8_SUBSTITUTE` retain their native behavior when explicitly requested. If the native encoder is unavailable, the legacy fallback accepts only zero flags and default depth; it returns `false` for unsupported options or depth rather than silently ignoring them.
- `Arr::toArray($value)` preserves arrays, wraps scalar and generic object values, and converts DevElation `ICollection` implementations through their explicit `contents()` contract.
- Use `Arr::mergeRecursive($base, $next)` when associative keys should be replaced recursively and numeric lists should append in order while preserving duplicates.
- Use `Str::repeat($value, $times)` or the explicit `Str::strRepeat($value, $times)` alias as the canonical static helper for `str_repeat`-style behavior. Repeat counts must be non-negative; existing instance usage such as `Str::make(' ')->repeat(4)->val()` remains supported.
- Use `Str::startsWith($value, $needle)`, `Str::endsWith($value, $needle)`, `Str::match($left, $right, Str::IGNORE_CASE)`, `Str::snake($value)`, `Str::pluralize($value)`, and `Str::size($value)` for string boundary, equality, casing, inflection, and length checks. Values are string-cast before comparison and whitespace remains significant.
- Use `Str::similarityPercent($first, $second)` or `Str::make($first)->similarityPercent($second)` when the ordered, byte-string percentage from PHP `similar_text()` is required. It returns an unrounded float from 0 to 100, including 0 for two empty strings; reversing the arguments can change the result. The instance call uses normal action dispatch without changing the stored string. This native algorithm has cubic cost in the longest string length. `similarityTo()` remains a different rounded 0–1 helper with its existing empty-input behavior.
- Use `Str::stripTags($text)` for a one-off plain-text conversion or `Str::make($text)->stripTags()` for a fluent string lifecycle. The helper follows one-argument PHP `strip_tags()` behavior: it preserves entity references and whitespace, removes comments with tags, and is not an HTML sanitizer for untrusted output.
- Use `Date::formatTimestamp($timestamp, 'Y-m-d')` as a concise replacement for `date($format, $timestamp)`.
- `new Date($wallTime, $ianaTimezone)` interprets wall times in that timezone. `timestamp()`, no-argument `date()` / `time()`, and `format(...)->val()` use the resulting instant without changing PHP's process timezone. Ambiguous and nonexistent local times follow PHP `DateTime` / `DateTimeZone` resolution (for example, New York's spring 02:30 normalizes to 03:30 and the fall 01:30 selects the first occurrence). Numeric timestamp input remains an epoch; a supplied `DateTime` object retains its own instant and timezone. Without an explicit timezone, construction follows the process default as before.
- Use `Num::plus()`, `Num::minus()`, `Num::times()`, and `Num::by()` as readable aliases for fluent math. Math helpers unwrap `Val` objects when appropriate.
- Use `Num::floor(1.8)` and `Num::ceil(-1.8)` for raw float results (`1.0` and `-1.0`), or `Num::make(1.8)->floor()->val()` for fluent mutation. These helpers follow native PHP `floor`/`ceil`, including signed zero and non-finite floats; invalid nonnumeric input raises `TypeError` rather than being silently converted.
- Use `Num::clamp($value, $lower, $upper)` or `Num::make($value)->clamp($lower, $upper)` for an inclusive, non-mutating numeric bound. Equal bounds return that bound; reversed bounds or non-numeric inputs throw `InvalidArgumentException`. Integers, floats, numeric strings, and `IVal` operands are accepted.
- `Num::cast()` and callable reads (`$number()`) automatically choose an integer only when the value fits the native integer range; large finite floats and negative zero remain floats. Callable reads cast a clone and return the converted scalar, while `val()` reads the stored value without automatic casting. Explicit `cast()` emits a change event; constructor casting uses `new Num($value, cast: true)` and the usual load event. Value filters still apply at the normal `val()` boundary.
- Use `Num::isInt()`, `Num::isFloat()` / `Num::isDouble()`, `Num::isFinite()`, and `Flag::isBool()` / `Flag::isBoolean()` when native scalar type checks must not coerce strings or numeric values. `Num::isFinite()` accepts native integers and finite floats, but rejects numeric strings, `NAN`, and infinities; the instance form checks the stored value.
- Use `Num::deg2rad($degrees)`, `Num::rad2deg($radians)`, `Num::sin($radians)`, `Num::cos($radians)`, and `Num::atan2($y, $x)` for hookable angle and trigonometry helpers. Angles passed to trigonometry helpers are radians.
- Use `Ref::is($value)` as the reference/resource predicate, `Ref::resource($handle, ['owned' => false])` for already-open caller-owned handles, `Ref::open($target, ['mode' => 'r'])` when the primitive should call `fopen()` and own the stream, `Ref::bind($value)` for PHP reference binding, and `ref($value)` / `Ref::make($value)` for generic wrapping. `Ref` supports cursor helpers such as `tell()`, `seek()`, `rewind()`, `eof()`, `truncate()`, and generator-based `chunks()` for streaming reads. Keep native handles where direct PHP interop is clearer.
- `BlueFission\Data\FileSystem::fileExists($path)` checks concrete file paths without initializing storage state. `BlueFission\Data\File::exists()` / `isReachable()` and `BlueFission\Data\Directory::exists()` / `isReachable()` can check explicit paths or hierarchy labels without creating missing paths.
- `FileSystem::isWritable($path)` is a non-mutating advisory probe: existing files require file writability; missing file targets require an existing writable parent; directories, missing parents, and invalid paths return `false`. Permissions can change after the probe, so actual write results and errors remain authoritative.
- Use `BlueFission\Data\FileSystem::lines($eol)` for read-only file line values and `FileSystem::entries()` for sorted directory entry values. Missing targets return empty arrays and are not created. Use `FileSystem::fileBasename($path)` and `FileSystem::pathDirectory($path)` for path components, `FileSystem::mkdir($dir, recursive: true, permissions: 0777)` for bounded nested directory creation, and `copy()` / `move()` for package-owned file transfer operations that preserve status and event metadata.
- `Spreadsheet::firstCsvRecordBounded($path, $maxBytes, $delimiter = ',', $enclosure = '"', $escape = '', $stripBom = false)` reads one logical CSV record from an existing local regular file. It returns `null` for an empty file, otherwise an array of string fields (including `['']` for a blank record). The byte cap includes a leading UTF-8 BOM and the complete first record terminator; later records are not parsed. A bare CR requires at most one lookahead byte to distinguish it from CRLF. If CR occurs exactly at the cap and more file bytes remain, the ambiguous terminator raises `LengthException` rather than reading past the cap. The default preserves BOM bytes in the first field, even before an opening quote; opt in to stripping them with `$stripBom = true`. Quoted delimiters and CRLF/LF are preserved within fields, doubled enclosure characters are decoded, and an optional single-byte escape can be supplied. Invalid path/dialect/limit raises `InvalidArgumentException`, non-regular targets `UnexpectedValueException`, missing or unreadable files and read failures `RuntimeException`, an overlong or ambiguous first record `LengthException`, and malformed quoting or escapes `DomainException`. This explicit byte-bounded read does not apply content filters or change `FileSystem::lines()` or `Spreadsheet::activate()` behavior. Callers should validate untrusted paths separately; this helper does not sandbox them.
- `FileSystem::matchingFiles($directory, $pattern = '*')` returns sorted **basenames** of regular files in one local directory. `*` matches zero or more Unicode characters and `?` one; other supported pattern characters are literal, and matching is case-sensitive even on case-insensitive filesystems. Hidden files can match; symlinks, directories and nested files cannot. Slash/backslash, `..` traversal, bracket classes, empty or invalid UTF-8 patterns are rejected rather than treated as paths. A valid no-match returns `[]`; invalid paths/patterns raise `InvalidArgumentException`, missing or unreadable directories `RuntimeException`, and non-directories `UnexpectedValueException`. The helper neither creates paths nor applies content filters. Callers remain responsible for authorizing the directory path; this is not a sandbox.
- Use `BlueFission\Connections\Stdio::input()` or `Stdio::readInput()` to read request/body streams without interactive `stream_select()` polling. Empty or unreadable input returns an empty string.

### DateTime Handling
Sophisticated date and time manipulation with object-oriented principles, extending PHP's native `DateTime` class.

- [DateTime Documentation](date.md)

### Complex Object Prototyping
An advanced object class, `Obj`, extends the capabilities of `Val` for managing complex data structures.

- [Object Prototyping Documentation](object.md)

### Collections
Manage groups of items with powerful collection classes, providing utilities for array-like operations on objects.

- [Collections Documentation](collections.md)

### Connections
Facilitate connectivity to various data sources and services, such as MySQL, cURL, and streams.

- [Connections Documentation](connections.md)

### Data Management
Handle queues, storage solutions, databases, Redis, MemQ, files, and logs with a unified approach to data manipulation and persistence.

- [Data Management Documentation](data_management.md)
- [SQLite Storage Contract](sqlite.md)
- [Async and Transport Compatibility](async.md)
- [IPC Storage Boundary](docs/ipc-storage-boundary.md)
- [Schema Documentation](schema.md)
- [Graph Documentation](graph.md)
- [Prototypes Documentation](prototypes.md)

### HTML Building Tools
Construct HTML elements for forms, tables, and templating with ease, improving the speed of frontend development.

- [HTML Tools Documentation](html_tools.md)

### Parsing & Templating
Parsing, tag execution, includes, template sections, and scoped loop helpers for declarative templating workflows.

- [Parsing & Templating Documentation](parsing.md)

### Network Services
Tools for handling email, HTTP requests, and IP operations, essential for developing web services and networked applications.

- [Network Services Documentation](network_services.md)

### Application Framework
Beginnings of an application framework, offering service and routing management to pave the way for complex application architectures.

- [Application Framework Documentation](app_framework.md)

### System Tools
A suite of tools for interacting with the operating system, including CLI utilities, process control, machine details, statistics, and asynchronous operations.

- [System Tools Documentation](system_tools.md)
- [CLI Block Text Fonts](docs/cli-block-text-fonts.md)

### Utilities
A set of utility functions and tools for administrative alerts, logging, IP blocking, and safeguards against runaway scripts.

- [Utilities Documentation](utilities.md)

### Security Tools
Hashing helpers for checksums, content IDs, and signatures.

- [Security Documentation](security.md)

### Testing
Guidance for running PHPUnit tests and enabling optional integration coverage.

- [Testing Documentation](tests.md)
- [Coding Standards](coding_standards.md)

### Examples
Sample applications that demonstrate DevElation’s flexibility:

- Browse the hosted examples gallery: [GitHub Pages examples](https://bluefissiontech.github.io/develation/examples/)
- Run the examples online: [Open in GitHub Codespaces](https://codespaces.new/BlueFissionTech/develation)
- Session-backed todo list using `Arr`, `Date`, `Session` storage, HTML helpers, and templates: `examples/todo/index.php`
- Simple comment thread with voting using `Arr`, `Str`, `Session` storage, HTML helpers, and templates: `examples/comments/index.php`
- CLI territory game using the behavioral engine (`Behaves`) and an `Arr`-backed log: `examples/game/gangs.php`
- CLI status report using args, tables, and progress bars: `examples/cli/report.php`
- Block text font specimen for compact, solid, outline, and shadow styles: `examples/cli/block-text.php`
- Helper workflow using global factory helpers plus primitive, file, HTTP, date, flag, and security objects: `examples/helpers/workflow.php`
- HTTP/API packet builder using request normalization, headers, JSON, and status helpers: `examples/http/api_packet.php`
- Additional walkthroughs live in `examples/README.md`

Codespaces runs `composer install` automatically through `.devcontainer/devcontainer.json`. Once it opens, try:

```bash
php examples/helpers/workflow.php
php examples/http/api_packet.php
php examples/cli/report.php --limit 3 --delay 0 --title "Codespaces Demo"
php examples/cli/block-text.php --font=all --charset=ascii
php examples/game/gangs.php script
```

## Quick Start Examples

### Fluent values and global helper entrypoints

```php
use BlueFission\DataTypes;

$names = arr(['Ada Lovelace', 'Grace Hopper'])
    ->map(fn (string $name): string => str($name)->trim()->val())
    ->reverse()
    ->join(', ')
    ->val();

$record = obj(['count' => 3], ['count' => DataTypes::NUMBER]);
$record->exposeValueObject();
$total = $record->field('count')->plus(num(2))->val();

$document = doc()->contents('Processed: ' . $names);
$timestamp = datetime('2026-07-04')->timestamp();
```

Global helpers are entrypoints into DevElation objects. They should create the
object; the object should own the behavior.

`Obj::field()` distinguishes reads from writes by argument count. Call
`$object->field('name')` to read a field, and pass a second argument to write
it, including `false`, `null`, `0`, `''`, or `[]`. Code that previously used
`$object->field('name', null)` as a getter should omit the second argument.

Subclasses may opt into shallow field immutability with `protected $_immutable =
true`. Public Obj setters, assignment, clear, unset, constraint registration,
and data deserialization then reject writes. `data()` and exposed `IVal`
fields return detached top-level snapshots, so callers cannot mutate the
object through those handles. Nested mutable objects are not deeply frozen;
copy or constrain those values separately when their own state must be fixed.
`Configurable` read-only state remains an independent configuration policy and
does not bypass the immutable Obj guard.

### CLI utilities: args, tables, and progress

```php
use BlueFission\Cli\Args;
use BlueFission\Cli\Args\OptionDefinition;
use BlueFission\Cli\Console;

$args = (new Args())
    ->addOption(new OptionDefinition('limit', [
        'short' => 'l',
        'type' => 'int',
        'default' => 5,
        'description' => 'Number of rows to show.',
    ]))
    ->parse($argv);

$options = $args->options();
$limit = $options['limit'] ?? 5;

$console = new Console();
$console->writeln($console->color('Report', 'cyan', ['bold']));
$console->writeln($console->table(['Item', 'Count'], [
    ['alpha', $limit],
]));

for ($i = 1; $i <= $limit; $i++) {
    $console->rewriteLine($console->progress($limit, $i));
}
$console->writeln('');

$spinner = $console->spinner('Working');
for ($i = 0; $i < 12; $i++) {
    $console->rewriteLine($spinner->tick());
    usleep(120000);
}
$spinner->stop();
$console->writeln('');

$result = $console->working('Fetching', function () {
    usleep(250000);
    return 'ok';
});
$console->writeln('Result: ' . $result);
```

For commands with approval or mutation flags, opt in to strict boolean input
when constructing `Args`, or inject that parser with `Application::cliParser()`.
Dispatch side effects only after `parse()` succeeds:

```php
$args = (new Args(['strictBooleans' => true, 'allowUnknown' => false]))
    ->addOption(new OptionDefinition('apply', ['type' => 'bool', 'short' => 'a']))
    ->parse($argv);
$apply = $args->options()['apply'] ?? false;
```

Strict mode accepts bare `--apply`/`-a` as true and bare `--no-apply` as false.
Explicit values (including a following space-separated value) accept `1`,
`true`, `yes`, `on`, `y` and `0`, `false`, `no`, `off`, `n`, case-insensitively
with surrounding whitespace ignored. Empty or unknown explicit values,
valued negations, and repeated assignments to the same boolean (including
aliases) throw `InvalidArgumentException`. A word directly after a bare
boolean must be a recognized value; put `--` between a bare flag and the
first positional argument. Environment fallbacks and non-null defaults are
validated too; the existing default-before-environment precedence remains.
Help flags obey the same rules. A failed strict parse clears previous options
and does not emit the processed event. Existing parsers remain permissive by
default, as does `Flag::parseBool()`; migrate command handlers individually,
and do not rely on the old truthy coercion for write authorization.
`BlueFission\Cli\ArgvTokenizer::tokenize($line, $allowedCommands)` converts one
authored command line to argv for `Args::parse()` without invoking a shell.
`$allowedCommands` is a required array of exact, case-sensitive command names;
an empty or unknown command fails before any dispatcher is called. Single and
double quotes group spaces and can produce empty arguments. A backslash
escapes a quote or another backslash; outside quotes it can also escape an
ASCII space. Other backslashes remain literal, so Windows path separators are
not consumed. Unquoted `;`, `|`, `&`, `<`, `>`, backticks, `$`, `%`, `(`, `)` and
`!` are rejected; inside quotes they remain literal data. NUL, line breaks
and unclosed quotes fail. The tokenizer does not expand variables, wildcards,
paths or home directories, and it never launches a process. Callers must still
authorize command dispatch and validate arguments after tokenization.

For sensitive CLI input, use `BlueFission\Cli\Util\Prompt::askSensitive($message,
$reader, $default = null, $trim = false)` with a caller-supplied reader. The
reader receives only the prompt text and must return a string, `null`, or
`false`; `null`/`false` means EOF or cancellation and never falls back to
ordinary input or the default. An empty string uses a non-null default.
Whitespace is preserved unless trimming is explicitly requested. Reader
exceptions propagate, and repeated calls carry no Prompt response history.
Unlike ordinary `askPrompt()`/`Console::prompt()`, the sensitive path does not
write output or put the response in `lastResponse`, snapshots, hooks, filters,
events, metadata, or diagnostics. The caller-owned reader may still echo or
log its input; this helper does **not** suppress terminal echo or erase PHP
memory. Do not use the ordinary prompt path for a secret unless its retention
and observation behavior is acceptable.

### Application route registration targets

`Mapping::add()` and `Mapping::crud()` retain their default registration on
`Application::instance()`. Pass an `Application` as the last argument to target
a particular instance. For an existing registration script with many static
calls, use a bounded context instead:

```php
use BlueFission\Services\Application;
use BlueFission\Services\Mapping;

$app = new Application(['name' => 'catalog']);
Mapping::withApplication($app, function () {
    Mapping::add('/products', [ProductController::class, 'index']);
    Mapping::crud('/products', 'items', ProductController::class, 'id');
});

Mapping::add('/health', static fn () => 'ok', 'health', 'get', $app);
```

An explicit argument takes precedence over the scoped target; otherwise the
current scope wins over the base default. The scope restores its previous
target on return or exception and does not share targets between Fibers. It
does not change the application's dispatch policy or create a new singleton.

`Loader::load($name)` still uses `require_once`. For repeatable, side-effect-only
registration scripts, `Loader::load($name, false)` opts into `require`; callers
must guard successful registration themselves. Do not repeat-load files that
declare classes or functions, since PHP would redeclare them.

### Storage pipeline: session-backed data

```php
use BlueFission\Data\Storage\Session;

$store = new Session(['name' => 'todos']);
$store->activate()->read();

$todos = (array)($store->contents() ?? []);
$todos[] = ['task' => 'Ship docs', 'due' => '2026-01-10'];

$store->assign($todos);
$store->write();
```

### Template loops: scoped current items and nested partials

```php
use BlueFission\Parsing\Parser;
use BlueFission\Parsing\Registry\TagRegistry;
use BlueFission\Parsing\Registry\RendererRegistry;
use BlueFission\Parsing\Registry\ExecutorRegistry;
use BlueFission\Parsing\Registry\PreparerRegistry;

TagRegistry::registerDefaults();
RendererRegistry::registerDefaults();
ExecutorRegistry::registerDefaults();
PreparerRegistry::registerDefaults();

$parser = new Parser('{#each items=chapters glue="|"}{$current.title}:@include(\'sections.tpl\'){/each}');
$parser->setVariables([
    'chapters' => [
        [
            'title' => 'Chapter 1',
            'sections' => [
                ['title' => 'Section 1'],
                ['title' => 'Section 2'],
            ],
        ],
    ],
]);
$parser->setIncludePaths(['modules' => __DIR__ . '/templates']);

echo $parser->render();
```

Inside `#each`, the current item is available as a scoped `current` value, so `{$current.title}`, `items=current.sections`, `{@current}`, and the shorthand `{.title}` all resolve against the active loop item. Nested `#each` blocks in the same file are supported, and partial/include-based nesting remains the cleaner path when you want reusable template boundaries. Quoted attribute strings can also interpolate scoped values with `[[...]]`, for example `thread="book:[[book.slug|slug]]:chapter:[[chapter|pad:2]]"`.

## Usage

DevElation requires PHP 8.2 or newer. Install the library with Composer:

```bash
composer require bluefission/develation
```

The canonical package source is [bluefission/develation on Packagist](https://packagist.org/packages/bluefission/develation). Packagist resolves the package to the canonical GitHub source repository and is the recommended install path for applications and libraries.

Composer autoload registers DevElation classes and the global helper function
file. After requiring `vendor/autoload.php`, helpers such as `arr()`, `str()`,
`obj()`, `collect()`, `datetime()`, `filesystem()`, `doc()`, and `directory()`
are available.

The core package does not require the optional Ratchet websocket transport. If
you use `BlueFission\Async\Sock`, install Ratchet in applications that can
satisfy its dependency constraints:

```bash
composer require cboden/ratchet
```

The canonical source repository is [`BlueFissionTech/develation`](https://github.com/BlueFissionTech/develation) on GitHub.

```bash
git clone https://github.com/BlueFissionTech/develation.git
```

For package scope and planned work, see [SPEC.md](SPEC.md) and
[roadmap.md](roadmap.md). The [examples](examples/README.md) show runnable
usage, while [tests.md](tests.md) separates the provider-free test baseline
from optional integration setup. Optional service extensions are not required
for a basic Composer installation.

## Contributions

DevElation welcomes contributions from the open-source community. Whether you're a seasoned developer or just starting, your input is valued. If you have ideas on how to expand the library's capabilities, especially in areas of automation, smart technologies, and AI, please consider contributing.

Before proposing a change, check the [coding standards](coding_standards.md),
add focused tests for changed behavior, and run the relevant suite with
`vendor/bin/phpunit --do-not-cache-result`. See [tests.md](tests.md) for
optional integration prerequisites; keep those checks opt-in. DevElation is
licensed under the [MIT license](LICENSE).

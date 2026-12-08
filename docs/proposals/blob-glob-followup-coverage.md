# IBlob / IGlob follow-up: retained regression coverage

This follow-on PR ports selected regression coverage from the superseded #394 and #414 implementation attempts into the IBlob / IGlob design.

## Retained from #394

- Buffer-only `File` objects continue to support in-memory `contents()` and `append()`.
- Both unbound `read()` and `write()` fail deliberately with `UnboundBlobException`, a catchable `LogicException`.
- A failed read does not replace or discard the Blob's existing in-memory buffer.

The #430 implementation already supplied the unbound exception and write guard. This follow-up adds the missing unbound-read regression assertion.

## Retained from #414

- Literal-byte fixtures include NUL and non-UTF-8 bytes, empty content, string zero, backslashes, and shorter/repeated replacement.
- Path names containing spaces are supported.
- Existing parent directories are required; no implicit directory creation occurs.
- Traversal outside the configured root, directory targets, and direct symbolic-link targets are rejected.
- Failed reads preserve the Blob buffer.
- Read and write paths use the same configured-root and target validation.

## Deliberately not retained

The static `File::atPath()` API and `FileSystem::replaceBytesAtPath()` / `readBytesAtPath()` helpers from #414 are not carried forward. They establish a second path-binding and byte-I/O model alongside the selected `File::bind(IGlob)` contract. The Glob owns resource configuration; the Blob binds to that resource. There should be one public route for this behavior.

Likewise, the older `FileSystem::validateBytePath()` helper is not copied verbatim. The current configured-target validation is reused by both replacement and reads, and the regression tests exercise the relevant containment and symlink cases.

## Read failure behavior

The previous implementation could leave a stale or null `FileSystem` buffer after a failed read, while `File::read()` would then overwrite the Blob buffer. This follow-up introduces `FileReadException` and makes failed FileSystem reads throw after dispatching the failure behavior and updating status. `File::read()` only replaces its buffer after the bound Glob has returned string content.

## Configuration defaults

`stripSlashes` and `atomicReplace` are now explicit `FileSystem` configuration defaults, both `false`, rather than relying on missing configuration keys being falsey.

This PR is a follow-on to #430, not a separate public API proposal. It does not claim that path checks eliminate time-of-check/time-of-use races or that atomic rename provides crash durability or concurrency safety.

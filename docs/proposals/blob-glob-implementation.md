# Blob and Glob persistence implementation

This document records the implementation contract introduced on the follow-on branch to PR #393.

## Abstractions

- `IBlob` describes the in-memory content-bearing object. `File` implements it and remains constructible without a backend.
- `IGlob` describes a generic persistence/resource boundary and extends `IData`. A filesystem implementation is one possible Glob; the abstraction does not require a filesystem path.
- A `File` binds explicitly with `bind(IGlob $glob)`. The bound Glob owns its resource target and configuration; the Blob owns its buffer.

## Operations

- `File::append()` appends to the in-memory buffer only.
- `File::write()` delegates to `IGlob::replace()`.
- `FileSystem::replace()` replaces the configured target with the exact supplied byte sequence.
- `FileSystem::append()` appends bytes to the configured target, creating the file if it is missing while requiring the parent directory to exist.
- `FileSystem::appendOnce()` is a **NOT IMPLEMENTED** stub. Its idempotency boundary must be defined before implementation.
- `FileSystem::lock()` and `unlock()` are **NOT IMPLEMENTED** stubs. The process-local registry is diagnostic scaffolding only and does not provide mutual exclusion.

## Configuration

- `stripSlashes` defaults to `false`. Set it to `true` only to request the legacy text-MIME slash transformation from `write()` / `flush()`.
- `atomicReplace` defaults to `false`. When enabled, replacement writes and verifies a temporary sibling before renaming it over the target. Atomicity is limited to the semantics of the host filesystem; this does not promise crash durability or concurrency safety.

## Failure and path policy

- Buffer-only persistence raises `UnboundBlobException`.
- Invalid or unsafe targets raise `InvalidFileTargetException`.
- Denied writes raise `FileWriteDeniedException`.
- Incomplete writes or byte verification failures raise `PartialFileWriteException`.
- Existing behavior/status dispatch is retained as supplementary feedback; exceptions are the catchable failure contract.
- Parent directories must already exist. Use the explicit `mkdir()` operation to create them.
- The new replacement path rejects non-regular targets and direct target symlinks and checks that the resolved parent is under the configured root. This is not a complete defense against concurrent filesystem mutation (TOCTOU); stronger directory-handle-based traversal remains future hardening.

## Verification

The focused tests in `tests/Data/FileBlobTest.php` cover buffer-only behavior, binding, byte-exact replacement, optional atomic replacement, append distinction, missing parents, not-implemented stubs, and slash-stripping configuration. Run with:

```sh
vendor/bin/phpunit --do-not-cache-result tests/Data/FileBlobTest.php tests/Data/FileSystemTest.php
```

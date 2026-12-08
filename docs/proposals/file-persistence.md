# File persistence and byte-exact replacement contract

**Status: decisions adopted; implementation is present in stacked PRs #430 and #431, but verification and the remaining work below are still outstanding.** This document records the selected contract. It is not a release notice or a claim that #259 is complete.

## Current source boundary

The original investigation remains useful as rationale, but its open design questions have been answered. The implemented boundary is:

- `File` is a content-bearing `IBlob`. It owns the in-memory buffer and remains constructible without a persistence backend.
- `IGlob` is the persistence/resource boundary. `FileSystem` implements it; the abstraction does not require every Glob to be filesystem-backed.
- A `File` binds explicitly to an `IGlob` with `bind(IGlob $glob)`. The Glob owns its resource target and configuration; the Blob owns its buffer.
- Generic `IData` alone is not treated as proof of a compatible Blob backend. No separate `IFile` interface or implicit backend inference is introduced.

See [`blob-glob-implementation.md`](blob-glob-implementation.md) for the implementation-level summary and PR #430 for the code.

## Adopted contract

1. **Buffer-only behavior.** No-argument `File` construction, `contents()`, and `append()` remain available without binding. `File::append()` changes only the in-memory buffer. Calling `read()` or `write()` while unbound raises `UnboundBlobException`; it does not silently succeed or discard the buffer.

2. **Binding and delegation.** `File::bind(IGlob $glob)` is the explicit persistence binding. `File::write()` delegates byte-exact replacement to the bound Glob's `replace(string $contents)`; `File::read()` delegates to the Glob's read operation and only replaces its buffer after receiving string content.

3. **Byte-exact replacement.** `FileSystem::replace(string $contents)` replaces the configured target with the supplied bytes unchanged. It handles empty content, string zero, backslashes, NUL and non-UTF-8 bytes, and shorter replacement without leaving trailing bytes. Repeated replacement does not append. The write is checked against the supplied bytes.

4. **Legacy write compatibility.** `FileSystem::write()` and `flush()` remain the legacy write path. Slash stripping is now explicit through `stripSlashes`, which defaults to `false`; setting it to `true` opts into the legacy text-MIME transformation. No character transformation occurs by default.

5. **Atomic replacement.** `atomicReplace` defaults to `false`. When enabled, replacement writes and verifies a temporary sibling before renaming it into place. This is bounded by host filesystem rename semantics; it does not promise crash durability or concurrent-writer safety.

6. **Append distinction.** `File::append()` is in-memory. `FileSystem::append()` appends bytes to the configured disk target and may create the file, but requires its parent directory to exist. It is not replacement.

7. **Parent directories and path safety.** Parent directories are never created implicitly; callers must use explicit `mkdir()`. The configured target must be a safe file name under the configured root. The current implementation rejects traversal, direct target symlinks, and non-regular targets. Reads and replacements use the same configured-target validation.

8. **Failure and observability.** Buffer-only misuse raises `UnboundBlobException`; invalid targets raise `InvalidFileTargetException`; denied writes raise `FileWriteDeniedException`; incomplete or byte-verification-failed writes raise `PartialFileWriteException`; failed or missing reads raise `FileReadException`. Existing behavior dispatch and status messages supplement these catchable exceptions.

9. **Deferred operations.** `FileSystem::appendOnce()`, `lock()`, and `unlock()` are explicit NOT IMPLEMENTED operations. The process-local lock registry is diagnostic only and must not be described as a lock or mutual-exclusion guarantee.

## Implementation and regression coverage

- PR #430 implements `IBlob`, `IGlob`, explicit binding, byte-exact replacement, disk append, configuration defaults, failure exceptions, and explicit deferred-operation stubs.
- PR #431 adds the selected regression coverage from the superseded implementation attempts: unbound read/write behavior and buffer preservation; binary and empty/zero byte fidelity; shorter and repeated replacement; paths with spaces; traversal, directory and symlink target rejection; failed-read buffer preservation; shared read/write target validation; and explicit configuration defaults.
- The parallel `File::atPath()`, `replaceBytesAtPath()`, and `readBytesAtPath()` APIs are intentionally excluded. They would create a second path-binding and persistence route beside `File::bind(IGlob)`.

The tests added in #430 and #431 have not yet been confirmed by a successful execution in this workflow. The focused command is:

```sh
vendor/bin/phpunit --do-not-cache-result tests/Data/FileBlobTest.php tests/Data/FileSystemTest.php
```

## Remaining implementation and verification work

These are the open items. They are not implied to be complete by the adopted contract or by the current stubs.

### Required before treating the persistence slice as verified

- [ ] Run the focused PHPUnit command above on the exact final stacked head and repair any failures.
- [ ] Run the full PHPUnit suite on the supported PHP runtime(s), and record the actual versions, test/assertion counts, skips, and result.
- [ ] Obtain successful CI for the exact PR heads. Earlier CI attempts that ended without a runner do not count as a test result.
- [ ] Review the final #430/#431 stack diff and verify the tests cover the intended read, write, failure, and compatibility boundaries.
- [ ] Check affected call sites and consumer compatibility, especially the change to the default `stripSlashes=false` behavior and the explicit `true` opt-in for legacy transformation.

### Deferred behavior that still needs a separate contract and implementation

- [ ] Define the idempotency boundary for `appendOnce()` (for example, what constitutes one entry, how duplicates are identified, and what concurrency guarantees are required) before implementing it.
- [ ] Define real lock ownership and coordination semantics for `lock()` / `unlock()`, including cross-process behavior, failure, stale-lock recovery, and reentrancy, before replacing the NOT IMPLEMENTED stubs. The diagnostic registry is not a substitute.
- [ ] Harden path resolution against time-of-check/time-of-use races. Current root, traversal, and symlink checks are not a complete defense against concurrent filesystem mutation; evaluate directory-handle-based traversal and add race-oriented tests.
- [ ] Add an independent non-filesystem `IGlob` fixture to prove the Blob contract is genuinely resource-agnostic rather than only demonstrated by `FileSystem`.

### Additional qualification, not implied guarantees

- [ ] Exercise atomic replacement on supported operating systems/filesystems and document observed rename/permission behavior. Do not promote it to crash-durable or concurrency-safe without separate evidence.
- [ ] Confirm platform-conditional symlink and permission tests behave as intended on CI; report skips rather than treating unavailable platform capabilities as passes.
- [ ] Keep release, migration, and #259 completion decisions separate from merging these implementation and coverage PRs.

## Scope boundary

This contract does not authorize a schema migration, automatic directory creation, a second path-binding API, a general locking guarantee, idempotent append semantics, or a release. Close #259 only after the accepted implementation, compatibility review, required tests, and release requirements have been satisfied.

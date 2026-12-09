# Bounded process result contract

This document records the maintainer-approved public contract for issue #263
and the implementation sequence tracked by #287, #288, and #289. It is the
source of truth for the bounded Process API while the implementation is
reviewed in stacked pull requests. The current stack contains the start-safety,
status compatibility, observer-cleanup, and root-child abort slices; the
immutable Result type is included in the current stack. The bounded execution API is not
yet shipped. A child process is untrusted local code, not a deployment,
privilege, or process-tree isolation boundary.

## Existing behavior and compatibility

- `Process::start()` returns the same object. A failed `proc_open()` is
  surfaced through an error event and exception handling; callers must not
  infer a successful exit from missing output.
- `status()` returns a concise human-readable state string. The former
  low-level observation behavior is available through `result()`, which
  returns `true` while running, `false` after an observed exit, or a
  diagnostic string when observation is unavailable. `close()` reuses a
  cached observed nonnegative terminal exit code when `proc_close()` no
  longer supplies one. Existing exit 0 and exit 7 behavior remains covered
  by regression tests.
- `output()` reads stdout. The bounded API provides distinct stdout and
  stderr capture without changing the meaning of `output()`.
- The intentional breaking rename from protected `openProcess()` to
  protected `open()` is part of the start-safety implementation slice.
- The bounded API is opt-in. Existing `start()`, `output()`, `stop()`, and
  `close()` remain available with their established behavior.

## Approved public API

The bounded operation is:

```php
Process::runBounded(int $timeoutMs, int $maxOutputBytes): Result
```

Both arguments must be positive finite integers. There is no unlimited mode.
The method owns the complete process lifecycle: startup, stream draining,
deadline and output-limit supervision, termination request, final observation,
and cleanup. It may only be called on a fresh, unstarted Process instance.
Calling it on an already-started or previously-used instance must fail
explicitly rather than silently reuse or replace a process.

The returned value is an immutable `BlueFission\\System\\Result` value
object, implemented as a `final readonly class`. Its public data contract is:

| Field | Type | Meaning |
| --- | --- | --- |
| `outcome` | string | One of the five values below |
| `exitCode` | ?int | Exact observed terminal exit code, otherwise null; never guessed as zero |
| `stdout` | string | Captured stdout bytes, possibly partial |
| `stderr` | string | Captured stderr bytes, possibly partial |
| `stdoutTruncated` | bool | Additional stdout bytes were discarded |
| `stderrTruncated` | bool | Additional stderr bytes were discarded |
| `terminationRequested` | bool | The supervisor requested child termination |
| `terminationConfirmed` | bool | The supervisor observed that the child had stopped |

The allowed `outcome` values are:

- `exited`: the child was observed to exit. A nonzero exit code is still
  `exited`; callers interpret the actual code.
- `start_failed`: the child could not be started. No exit code is available.
- `timed_out`: the monotonic deadline expired and termination was requested.
- `output_limit`: the combined captured-output limit was exceeded and
  termination was requested.
- `termination_unconfirmed`: no more specific primary cause can be
  established, and the implementation cannot confirm that the child stopped.

### Outcome precedence and termination facts

A known primary cause is not replaced by uncertainty about termination.
Therefore, if a timeout or output-limit event caused termination, the
outcome remains `timed_out` or `output_limit` even when
`terminationConfirmed` is false. The separate termination fields carry that
uncertainty. `termination_unconfirmed` is a fallback only when no more
specific primary outcome can be established.

The supervisor records the first triggering condition it observes as the
primary outcome. A normal observed exit uses `exited`, including nonzero
codes. `terminationConfirmed` is true only after an exited state is
observed; requesting termination alone never makes it true. A start failure
has no child to terminate and therefore has no confirmed termination.

## Timeout and output semantics

- Use a monotonic clock. The timeout begins immediately before process
  startup, so startup time is included.
- The byte limit applies to the combined stdout and stderr capture. The
  total retained bytes across both strings must never exceed
  `maxOutputBytes`.
- Capture stdout and stderr separately. Allocate the shared capture budget
  dynamically as bytes arrive; do not reserve half the budget for each stream.
- Set each stream's truncation flag when bytes from that stream are discarded.
  Once the cap is reached, continue draining both streams while discarding
  excess bytes as needed to prevent pipe deadlock. Do not retain unbounded
  output while waiting for termination.
- Drain both streams concurrently, or use another demonstrated deadlock-free
  strategy. Reading one stream to completion before servicing the other is
  not acceptable.
- Preserve raw child output as untrusted bytes. Do not echo command arguments
  or arbitrary child output in logs or error events by default. Automatic
  sanitization or redaction is not promised.
- Do not promise descendant-process termination, process-tree isolation, or
  interruption of an uninterruptible child unless supported-platform evidence
  proves that behavior.

## Process status and legacy observation

The public `status()` method returns a concise human-readable status string
using named constants, following the sentence-style convention used by
`Data\\Storage\\Storage`. It must not return stderr or arbitrary child
output. The implementation now defines states for not-started, running,
exited, failed-to-start, closed, and unavailable.

The former low-level behavior is available through `result()` so callers
have a direct migration path. `result()` preserves the previous return
semantics and values; it is not the immutable `Result` value object. The
class `Result` and the instance method `result()` are distinct APIs.

## Lifecycle, platform support, and cleanup

The current implementation stack closes owned pipes and process resources
when start/stop/close observers throw, while preserving the original observer
failure. It also makes a best-effort, bounded abort of the owned root child
when a start observer throws. This does not claim descendant-process
termination or process-tree isolation.

The bounded implementation must establish equivalent behavior for ordinary
pipes and the optional Windows file-backed capture path. It must account for
final reads, process-resource state, and cleanup of every owned pipe, process
resource, and temporary capture file on normal exit, nonzero exit, start
failure, timeout, output limit, and exceptions. Cleanup must not mask the
original failure. Repeated observation must not rerun the command.

No platform capability should be claimed solely from a passing test on one
operating system. Document any PHP 8.2+ or platform-specific limitations,
especially where process termination cannot be confirmed.

## Provider-free test contract

Use `PHP_BINARY` with an argument array and deterministic `-r` fixtures.
Do not run external services, network commands, production commands, or real
credentials.

- stdout-only exit 0, stderr-only exit 7, and simultaneous output to both
  streams; assert exact separate bytes and actual exit codes.
- Empty stdout and stderr; distinguish empty output from unavailable result.
- Synthetic process-open failure and thrown startup failure; assert
  `start_failed`, null exit code, safe diagnostics, and cleanup.
- A child that exceeds a short monotonic deadline; assert the termination
  request and observed termination independently.
- A child that exceeds the combined byte cap; assert total retained bytes,
  per-stream truncation flags, continued draining, and termination facts.
- Normal pipes and Windows file-backed capture; assert final reads, cleanup
  of owned temporary files, and no leaked handles.
- Exception paths and repeated observation/close; assert cleanup does not
  mask the original failure and exit codes 0 and 7 remain preserved.
- Run the focused Process/Shell tests and the full available suite on PHP
  8.2+, then run platform-specific checks on each platform the project
  intends to support.

## Stacked implementation sequence

Each implementation pull request is based on the immediately preceding
implementation branch. Stack history is rebased when necessary so each PR
contains only its own change set. Merge only after the exact head has current
review; CI availability is tracked separately from source correctness.

1. **PR #366 — contract and test plan.** Records the approved API and
   semantics. No execution behavior is added here.
2. **PR #391 — start safety and status compatibility.** Includes the
   intentional `openProcess()` to `open()` rename, safe failed-start
   behavior, the human-readable `status()` / legacy `result()` split, and
   Shell polling/cleanup corrections.
3. **PR #412 — observer-failure cleanup.** Ensures owned pipes, process
   resources, and Windows capture files are cleaned up when stop/close
   observers fail, without masking the original observer exception.
4. **PR #413 — bounded root-child abort.** Adds a best-effort bounded abort
   when a start observer throws. This concerns the owned root child only and
   does not promise descendant termination.
5. **PR #435 — immutable Result value object.** Adds the final readonly
   `BlueFission\\System\\Result` type and validates its outcome/termination
   invariants. It does not yet expose bounded process execution.
6. **PR #436 — bounded output accumulator (#287).** Adds an internal
   accumulator that enforces the combined stdout/stderr retained-byte cap,
   preserves the separate streams, and records per-stream truncation without
   reserving fixed shares of the budget. It does not perform pipe I/O.
7. **Next PR — bounded Process execution (#287/#289).** Integrates concurrent
   stream draining with the accumulator and adds `Process::runBounded()`,
   monotonic timeout, termination observation, fresh-instance enforcement,
   platform handling, and complete owned-resource cleanup. Preserve the
   approved incremental/final-read semantics and existing `output()` behavior.
8. **Separate follow-up — Shell generator execution (#275).** Corrects
   generator execution and proves promise settlement against the completed
   Process result contract. Keep it separate from the Process API stack.

Issue #263 remains the umbrella until its acceptance criteria are met. The
sub-issues should be closed only when their corresponding implementation
PRs have landed and their tests/evidence are complete.

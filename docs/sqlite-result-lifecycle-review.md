# SQLite execution outcome and result lifetime

This document records the approved contract for issue #290. It describes the
supported API behavior; it does not assert that an unmeasured native-handle leak
exists or promise streaming behavior.

## Borrowed scaffold operations

`SQLiteScaffold::create()` and `delete()` retain their existing `void` return
and keep the supplied `SQLiteLink` open. On success, they emit the existing
`OnCreated`/`OnDeleted` event with `Meta` containing the operation, entity, and
status. On failure, they emit `OnActionFailed` and `OnFailure` with the same
operation/entity context and the SQLite status/error text in `Meta::info`, then
throw a catchable `RuntimeException` describing that operation. The exception
preserves that operation's failure even if the caller runs a later successful
query and the link's current status changes.

If failure-event observers throw, the operation `RuntimeException` remains the
caller-visible failure and the observer exception is retained as its previous
exception. On success, observer exceptions continue to propagate normally.

The historical omitted-link path is unchanged: it uses the implicit SQLite
storage path and existing status output. This contract does not add borrowed
connection behavior to that legacy path.

## SQLiteLink query results

`SQLiteLink` owns the current native `SQLite3Result` and any prepared statement
that produced it. Callers may read the result returned by `result()`, but its
lifetime ends when the link starts another query or closes. Starting another
query finalizes the previous result/statement before running the new operation;
therefore an abandoned partial cursor is released on replacement or close. A
failed query invalidates the prior result as well, leaves the current result
slot false, and records its status. Direct `query()` calls remain fluent and
non-throwing for SQL failures; callers can inspect the current `status()`. The
borrowed scaffold API throws because its exception is the stable outcome for
that particular operation.

There is no separate early-release method. Closing one link finalizes only its
owned result/statement and releases its connection reference; it does not close
a shared connection while another link still owns a reference. Prepared
statements are closed on execution failure and when their result is replaced or
the link closes.

## Compatibility and boundaries

- Existing `query()->status()` and `result()->fetchArray()` usage remains
  supported while the result is current.
- The supplied link remains borrowed: scaffold operations do not commit or roll
  back a host transaction and do not close the link.
- The legacy omitted-link behavior remains unchanged.
- Exact SQLite error text is useful diagnostic context, not a stable API value.
- Nested transactions/savepoints remain covered by #274.
- No consumer-specific storage adapter, dependency, migration, release, or
  untrusted-input guarantee is implied.

## Validation

Use temporary SQLite databases without external services. Cover successful and
failed borrowed scaffold operations, failure-event `Meta`, catchable
operation-scoped failure after a later successful query, repeated bound queries,
partial cursor replacement, close/reopen, and two links sharing an underlying
connection. Do not label an unmeasured case a leak.

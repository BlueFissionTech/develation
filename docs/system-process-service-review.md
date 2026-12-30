# System, Process, and Service Contract Review

Status: architectural review and bounded integration proof for the current
`general-fixes-2026` branch. This document distinguishes implemented
contracts from integration directions; it does not claim that Develation now
contains a complete system, process, service, or application runtime.

## Decision summary

The existing foundation is sufficient to describe and coordinate many
cross-domain interactions. The review does not justify introducing a generic
`System`, `Machine`, `Process`, `Service`, or `Application` base class.
Those names currently describe different ownership and lifecycle concerns in
different consumers. A shared class would create an inheritance commitment
before a stable common invariant has been demonstrated.

The next durable step is composition and explicit mapping between existing
contracts, followed by narrowly scoped adapters when a real consumer requires
them.

## 1. System and machine

A system is best represented as a domain-scoped composition, not a mandatory
root object. A machine may participate in several systems, and a system may
contain machines, services, processes, filesystems, operators, and resources
that do not share one lifecycle.

Use the existing vocabulary as follows:

- `Domain` scopes membership, subdomains, rules, and boundaries.
- `Collective` describes a grouping or shared context; it is not a synonym
  for Domain.
- `HasMembers` exposes membership without requiring a graph engine.
- `Lattice` is an optional relationship structure, not a mandatory topology.
- `Load`, `Risk`, `Strain`, and `Flow` remain descriptive values. They do
  not calculate aggregate system health without domain-owned rules.
- `Handle` addresses a machine, process, artifact, or resource; it does not
  establish ownership, identity, reachability, or permission.
- `Basis`, `Position`, and `Transformation` allow coordinate projections
  to be related without claiming that unlike coordinate systems are
  interchangeable.

A consumer can therefore model a machine as a member of one or more Domains,
attach descriptive Load or Strain records, and relate it to processes and
resources through Handles and Statements. No generic machine lifecycle is
needed in the base library.

## 2. Process and lifecycle evidence

A process is a runtime concept with an owner: operating system, application
host, worker, or domain engine. Develation should not own process creation,
scheduling, termination, IPC, or supervision.

The current contracts have complementary roles:

| Concern | Existing contract | Boundary |
|---|---|---|
| Cross-domain reference | `Handle` | Addressing, not actor identity or authentication |
| Scoped identifier | `Identifier` | Issuer/domain-specific naming, not universal identity |
| Immediate input | `Pulse` + `Signal` | Value-bearing carrier, not transport or ingestion pipeline |
| Interaction transfer | `Activity` + `Exchange` | Describes transfer context; does not deliver or guarantee receipt |
| Operation coordination | `Operation` | Calls a supplied executor; does not spawn or supervise a process |
| Execution evidence | `Operation::trace()` | Per-operation stage history |
| Host behavioral history | `Behaves` history | Existing lightweight behavior history |
| Portable behavioral ledger | `Traceable` + `Record` | Optional ordered records; separate from Behaves history |
| Resolution | `Resolution` | Portable assessment snapshot, not an execution result or authorization |

A process adapter can record spawn, running, exit, and termination evidence as
Statements in Records, while retaining native process IDs and handles as
domain-owned values. A PID is a process-domain identifier, not the identity
of the application, user, executable, or machine. Parent/child relationships
should be explicit references or graph edges, not inferred from numeric PID
structure.

Trace order establishes recorded sequence only. It does not establish
causation, successful delivery, or complete observation. A missing record is
not evidence that an event did not occur.

## 3. URI, request, response, and service boundaries

The current service-facing concepts should remain small and independently
usable:

- A URI is an address and routing input. Parsed path segments may be mapped
  to Paths, Locations, or Handles by an application, but the mapping policy
  belongs to the router or service.
- A Request is not automatically a Statement. Only semantically meaningful
  request content should be projected into subject/predicate/object terms.
- A Request may be represented as a Pulse at a local boundary when it is
  useful to treat it as an immediate input. This does not make Pulse an HTTP
  envelope, transport packet, or request lifecycle.
- A Response may carry a Resolution when the response includes an explicit
  interpretation or candidate selection. Ordinary response payloads do not
  need one.
- An Operation may coordinate service work after the host has performed
  authentication, authorization, validation, and routing. HasConditions is
  qualification, not security policy.
- Result and Resolution remain distinct. Result describes the outcome of
  work; Resolution describes the outcome of resolving a reference or
  interpretation.

No generic Service or Application lifecycle is introduced. Frameworks and
downstream hosts own request dispatch, middleware, service readiness,
authorization, response envelopes, retries, and process supervision.

## 4. Feedback and StateMachine composition proof

The example `examples/cybernetics/state_machine_feedback.php` composes the
existing behavioral StateMachine with Operation's HasConditions capability.

The host StateMachine decides whether the named `adjust-climate` behavior is
available in its active state. Operation independently evaluates a condition
against that host decision before invoking its executor. The example moves
from a permitted state to maintenance and demonstrates that the same
Operation becomes blocked without invoking its executor.

This is deliberately a composition proof, not a new feedback engine:

1. StateMachine represents host behavioral state and allow/deny rules.
2. HasConditions qualifies one operation against current host context.
3. Operation invokes only the configured executor after qualification.
4. Traceable records the resulting evidence as ordered Records.
5. Any corrective action, policy adaptation, retry, or scheduling remains
   explicit consumer behavior.

The example does not treat HasConditions as authentication or authorization.
A real access-control decision must still be made by the owning security
system before side effects.

## 5. Integration boundaries and next pressure tests

The review confirms the following boundaries:

- **Chronicler:** owns storage authority, artifact retrieval, provenance
  confidence, and graph persistence. Develation Trace and Handle can be
  referenced but do not replace those mechanisms.
- **Synematic:** owns delivery, retries, queues, transport envelopes, and
  durable receipts. Exchange and Pulse are not delivery guarantees.
- **Automata:** owns sensory ingestion, simulation, prediction, and learning
  feedback. Signal and Operation do not absorb those algorithms.
- **Presence:** owns principal identity, authentication, trust, and
  authorization. Conditions cannot grant access.
- **BlueCore / Opus / Wise:** own host lifecycle, routing, command execution,
  process management, and application readiness. Operation is a bounded
  coordinator inside those boundaries.
- **Mix:** owns its protocol-level Pulse and session semantics. Develation
  Pulse is a local carrier, not a substitute for the protocol envelope.

The next integration work should be evidence-led: first test a real process
adapter or service handler in its owning downstream package, then add only
the mapping contract that multiple consumers can demonstrate they need.
Do not preemptively create generic Process, Service, Application, Queue, or
System abstractions in Develation.

## 6. Verification scope

The state-machine example is deterministic and local. It contacts no
hardware, network service, queue, or external process manager. Its smoke test
checks the permitted and blocked outcomes and the retained trace count.

This review is architectural guidance, not proof of downstream compatibility.
The downstream compatibility constraints and release requirements remain
those documented in `docs/downstream-impact-review.md`.

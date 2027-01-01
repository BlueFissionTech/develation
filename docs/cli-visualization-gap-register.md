# CLI Visualization Gap Register

This register records representational capabilities that may be needed to visualize Develation's prototypes and runtime systems through the existing CLI component vocabulary. It is an audit backlog, not authorization to add a component for every prototype.

The CLI is the first executable reference projection. It should prove that semantic structures can be inspected and related using composable terminal primitives. A later graphical consumer may project the same structures differently; Reactor is outside this repository's implementation scope.

## Existing visual vocabulary

The current CLI already provides:

- **Composition and regions:** Screen, Viewer, Container, Panel, and Drawable child composition.
- **Text and structured inspection:** Text, Table, StatusBar, menus, selection controls, and text inputs.
- **Scalar and bounded measures:** Meter, ProgressBar, Spinner, and Working.
- **Spatial and relational views:** Canvas, RasterCanvas, and NodeGraph.
- **Terminal presentation:** ANSI styles, border vocabularies, visible-column composition, Unicode/ASCII fallbacks, and Console semantic style roles.

These should be composed before new primitives are considered.

## Prototype-to-visualization coverage

| Prototype family | Current projection | Coverage |
|---|---|---|
| Domain, Zone, Region, Boundary | Nested Panels/Containers; NodeGraph containment links; Canvas coordinates | Partial: containment is possible, but region geometry and boundary semantics are not first-class |
| Lattice, Basis, Position, Continuum | Canvas/RasterCanvas coordinates and layered fields | Partial: coordinate frames and transforms are not inspectable as a shared model |
| Agent, Entity, Artifact, Collective | NodeGraph nodes, Tables, labels, nested Panels | Good for identity and membership; richer identity/role distinctions remain caller-defined |
| Link, Relation, Path, Flow, Transformation | NodeGraph edges, labels, line styles, RasterCanvas traces | Partial: edge direction, causal meaning, transfer, and constraints are not consistently encoded |
| Activity, Phase, Moment, Pulse | StatusBar, progress/meter elements, RasterCanvas samples, text tables | Partial: point state is possible; sequence and history need a timeline/event view |
| Load, Strain, Risk | Meter, ProgressBar, semantic styles, Tables | Good for supplied values and classifications; interpretation must remain contextual and evidence-backed |
| Signal, Resolution, Statement, Trace | Tables, Panels, text, RasterCanvas history | Partial: no compact semantic inspector for fields, evidence, provenance, and resolution state |
| Macro, Operation, Exchange, Model | NodeGraph, status/progress elements, Tables, Panels | Partial: lifecycle and exchange sequences are not yet represented as a coherent interaction trace |

Coverage describes representational affordance, not automatic introspection. A component should not infer semantics that the underlying prototype does not provide.

## Potential gaps to address after the system display

### 1. Temporal sequence and history

**Need:** Show ordered events, phases, moments, pulse samples, state transitions, and durations without conflating event order with spatial order.

**Current workaround:** Tables, StatusBar, and RasterCanvas can show a short history, but they do not provide a reusable timeline grammar.

**Potential capability:** A compact timeline/sequence projection with event markers, intervals, grouping, and optional value tracks. It should consume explicit timestamps/order and not invent time.

### 2. Spatial containment and boundary projection

**Need:** Make domains, zones, regions, boundaries, coordinate bases, and nested extents legible as parts of one lattice.

**Current workaround:** Nested Panels/Containers and NodeGraph containment links.

**Potential capability:** A region-aware spatial projection that can show bounds, nested regions, adjacency, occupancy, and coordinate basis. It must preserve identity and coordinate references across nested views.

### 3. Directional and typed relationships

**Need:** Distinguish undirected association from direction, causality, transfer, dependency, constraint, and membership.

**Current workaround:** NodeGraph labels and line styles; labels currently carry most semantics.

**Potential capability:** Explicit edge direction and endpoint anchors, with a restrained visual grammar for relationship kind. Line style must not become an overloaded substitute for semantic type.

### 4. Semantic inspection and evidence

**Need:** Inspect a prototype's canonical fields, identity/handle, context, evidence, confidence/integrity where present, and resolution status.

**Current workaround:** Table and Panel composition.

**Potential capability:** A compact inspector/record view that presents only fields actually supplied by the object and distinguishes raw observation, interpretation, expectation, and resolution. Opaque values should remain opaque rather than being stringified destructively.

### 5. Composite scene/layout coordination

**Need:** Combine graph, raster, tables, meters, and nested regions while preserving a common coordinate space, identity, layer ordering, clipping, and alignment.

**Current workaround:** Screen/Viewer/Container composition and manual coordinates.

**Potential capability:** A scene/layout coordinator only if repeated examples demonstrate that manual composition is insufficient. It must not duplicate existing Drawable, Panel, or Stage responsibilities.

### 6. Live sampling and feedback presentation

**Need:** Show a deterministic observation cycle, changes between samples, thresholds, and the distinction between monitoring and control.

**Current workaround:** Caller-managed sampling plus Meter, RasterCanvas, and StatusBar.

**Potential capability:** A small sampling/history contract and explicit feedback-state presentation. Sampling cadence, source, units, and threshold policy must be visible. The display must never imply that a measurement is a control action.

## Audit rules

1. Prefer existing components and combinations.
2. Add a primitive only when at least two real projections need the same missing behavior or an existing component cannot express the required semantics without distortion.
3. Keep data collection, interpretation, and rendering separable.
4. Never infer units, thresholds, confidence, direction, or causal meaning from appearance alone.
5. Preserve stable identity across table, graph, region, and detail projections.
6. Provide ASCII fallbacks where the component is not inherently Unicode-specific. RasterCanvas is intentionally Unicode Braille.
7. Keep the first monitor deterministic and procedural. No AI, Automata, or opaque adaptive behavior is required.
8. Defer Reactor implementation to its own repository.

## Completion order

1. Stabilize current terminal composition and semantic color behavior.
2. Build the system display using existing Machine, System, Process, and CLI components.
3. Build a deterministic monitor from explicit measurements and documented local thresholds.
4. Revisit this register against the completed system display and monitor; implement only demonstrated gaps.

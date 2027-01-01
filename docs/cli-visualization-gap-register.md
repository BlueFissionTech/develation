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

## Per-prototype visualization coverage

This is an affordance audit: each item identifies a reasonable terminal projection using current primitives. It does not imply that the CLI can introspect arbitrary objects automatically or that every semantic distinction already has a dedicated glyph.

| Prototype / capability | Existing CLI composition | Assessment |
|---|---|---|
| `Proto` | Panel + Table for kind, identity, and supplied metadata | Good baseline; a reusable semantic inspector remains a gap |
| `Domain` | Nested Panel/Container and NodeGraph membership/grouping | Partial: no explicit domain geometry |
| `Zone` | Nested Panel/Container, NodeGraph enclosure | Partial: zone boundaries are caller-defined |
| `Region` | Canvas/RasterCanvas coordinates, nested Panel | Partial: extents and coordinate basis are not first-class |
| `Boundary` | Panel borders, blocked/contrasting links, access status | Partial: permeability/rules need explicit inspection |
| `Lattice` | Canvas/RasterCanvas grid and NodeGraph placement | Partial: shared coordinate frame and transforms are not inspectable |
| `Basis` | Labels and coordinate annotations around Canvas/RasterCanvas | Partial: basis conversion has no dedicated projection |
| `Position` | Canvas coordinates, NodeGraph node placement, Table | Good for supplied coordinates |
| `Continuum` | RasterCanvas and Canvas fields/traces | Partial: continuous values are sampled into cells |
| `Agent` | NodeGraph node, Table identity, StatusBar state | Good for identity/state; role distinctions remain data-driven |
| `Entity` | NodeGraph node, Table, Panel | Good |
| `Artifact` | Table/Panel metadata and filesystem mount rows | Good for descriptors; payload inspection depends on payload type |
| `Collective` | NodeGraph clusters, nested Panels, Tables | Partial: cluster boundary/collective semantics are not explicit |
| `HasMembers` | NodeGraph membership links and Table listing | Good for membership; direction/type conventions need strengthening |
| `HasCollectives` | Nested Panel/NodeGraph cluster projection | Partial |
| `Handle` | Table/label identity marker and NodeGraph node key | Good for visible addressing; no dedicated handle inspector |
| `Identifier` | Table and labels | Good |
| `Identity` | Panel/Table identity summary | Good |
| `Authentication` | StatusBar/selection state and Table evidence | Partial: authentication state needs a careful, non-secret summary |
| `Recognition` | Table/StatusBar confidence or recognition state when supplied | Partial: evidence and confidence need explicit provenance |
| `Trust` | StatusBar and Table state/evidence | Partial: no dedicated trust/assurance scale |
| `AccessContext` | Panel/Table context summary | Good for supplied fields |
| `AccessDecision` | StatusBar, warning/risk styles, Table decision evidence | Partial: decision rationale and boundary relationship need inspection |
| `Link` | NodeGraph connection | Good for association; direction and link type need refinement |
| `Relation` | NodeGraph connection with label/style | Partial: relationship semantics mostly remain in labels |
| `Path` | Ordered NodeGraph nodes and connections | Partial: no dedicated route/sequence view |
| `Flow` | NodeGraph links and RasterCanvas traces | Partial: direction/quantity semantics need a stronger grammar |
| `IsCausal` | Labeled NodeGraph edge | Partial: causal direction is not yet structurally distinct from ordinary links |
| `Shift` | Before/after Table, paired nodes, RasterCanvas delta | Partial: time/order and change magnitude are caller-defined |
| `Transformation` | Before/after Panel/Table and NodeGraph path | Partial: transformation stages need sequence semantics |
| `Translation` | Paired coordinate/value Tables and NodeGraph mapping | Partial: source/target basis is not explicit in the view |
| `Activity` | StatusBar, ProgressBar, Meter, NodeGraph | Good for current state; history is a temporal gap |
| `Phase` | StatusBar, ProgressBar, Panel grouping | Good for current phase; transitions/history need a timeline |
| `Moment` | Table event row and RasterCanvas marker | Partial: no timeline axis |
| `Pulse` | RasterCanvas point/trace and StatusBar marker | Good for sampled pulses; history needs a timeline |
| `Signal` | RasterCanvas series, Table metadata | Good for numeric samples; typed signal metadata remains caller-supplied |
| `Trace` | Table/Panel event listing and dimmed RasterCanvas history | Partial: no reusable event-sequence component |
| `Load` | Meter/ProgressBar and Table values | Good when amount/capacity/units are supplied |
| `Strain` | Meter and semantic style classification | Good for supplied magnitude/threshold; interpretation remains contextual |
| `Risk` | Warning/risk styles, Table evidence and controls | Good for descriptive exposure; no universal score is implied |
| `Statement` | Table/Panel field inspector | Partial: no compact canonical grammar/evidence inspector |
| `Resolution` | Panel/Table outcome, evidence, reasons | Partial: snapshot and provenance inspection could be clearer |
| `ResolutionStatus` | StatusBar and semantic status colors | Good |
| `HasConditions` | Checkbox/selection controls and Table condition listing | Good for explicit condition states |
| `HasRoutines` | NodeGraph sequence, ProgressBar, StatusBar | Partial: routine history and nested phase order need timeline support |
| `RunsRoutines` | StatusBar/ProgressBar and NodeGraph activity | Partial: execution sequence and timing need timeline support |
| `Macro` | NodeGraph action/subject relationships and Table parameters | Partial: semantic focus and parameter inspection are manual |
| `Operation` | NodeGraph lifecycle, StatusBar outcome, Table evidence | Partial: execution/resolution trace needs a sequence projection |
| `Exchange` | Paired NodeGraph endpoints and Flow links | Partial: transfer direction and payload details need explicit conventions |
| `Model` | Panel/Table metadata and RasterCanvas field projection | Partial: dimensions/parameters are not a dedicated view |
| `Value` | Table for opaque/structured values; Meter for bounded scalar values | Good when representation and units are known |
| `Blueprint` | NodeGraph structure and nested Panel/Table | Partial: blueprint-to-instance relationship needs explicit projection |
| `Context` | Panel/Table summary with grouped fields | Good for supplied context; no automatic semantic inference |

Contracts under `Prototypes/Contracts` are behavioral constraints rather than visual entities. Their evaluations can be represented through AccessDecision, Resolution, Statement, and Trace projections. Helper traits such as `Support/PrototypeTools` do not require independent visual representations.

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

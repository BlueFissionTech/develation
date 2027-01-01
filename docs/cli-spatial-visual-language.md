# CLI Spatial Visual Language

## Purpose

The CLI is the first concrete projection of Develation's information and interaction model. It is not merely a text interface. It provides a constrained, deterministic spatial representation of the same domains, regions, boundaries, processes, actors, assets, links, flows, states, loads, strains, and risks that higher-level interfaces may later project.

A future GUI should extend this visual grammar rather than invent a separate one. Reactor is a separate repository and remains deferred until the CLI and prototype contracts are mature; the terminal is the compact reference projection, while a later GUI can add resolution, depth, animation, and interaction without changing represented relationships.

This is a representation convention, not a requirement to introduce an AI, Automata, or simulation dependency. Initial monitors and feedback loops can remain procedural and deterministic.

## Representation principles

1. **One semantic space, multiple projections.** A domain, region, process, actor, or asset should retain its identity when represented in a file-system view, process view, terminal panel, or GUI.
2. **Spatial position carries meaning.** Grouping, proximity, containment, boundaries, and precedence should be visible rather than relegated to labels alone.
3. **Layers carry distinction.** Foreground activity, secondary relationships, historical traces, and background context should be distinguishable by contrast, line weight, color, and dimming.
4. **The glyph is semantic.** A line, meter, border, braille dot, icon, or progress bar should communicate a known property or relationship.
5. **Projection is not identity.** A process identifier is a lower-level system shadow of an application; it is not the application itself. A CLI or GUI view is a higher-level projection of application state, not a replacement for that state.
6. **No inferred intelligence is required.** Measurements, thresholds, routing, rendering, and control may be explicit and deterministic.

## Spatial vocabulary

- **Domain:** a bounded conceptual or operational space.
- **Region:** a meaningful subdivision or location within a domain.
- **Boundary:** a visible or enforced transition, access limit, or separation.
- **Lattice:** the coordinate and relationship basis that allows different projections to remain coherent.
- **Cluster:** a group of related members whose proximity or enclosure communicates association.
- **Link:** an explicit relationship between represented entities.
- **Flow:** movement or transfer across links or regions.
- **Shadow:** a lower- or higher-level projection of an entity into another representational layer.

These terms should remain composable. A mounted storage view can expose regions and boundaries; a process view can expose PIDs as system-level shadows; an application view can project both into a common lattice.

## Existing and initial CLI projections

| Semantic information | Natural CLI representation |
| --- | --- |
| Domain, region, boundary | Panel, container, border, grouping, spatial enclosure |
| Asset, actor, process | Node, label, identity marker, status |
| Link and relation | Single, double, dashed, or icon connection |
| Cluster and precedence | Node proximity, nested panels, z/layer order |
| Load, strain, risk | Meter or battery-style indicator |
| Lifecycle and expected outcome | Progress bar or state label |
| Continuous or snapshotted activity | Line chart, bar chart, raster canvas |
| Trace and history | Timeline, dimmed layer, retained chart series |
| Flow and transfer | Directional connection and movement across regions |
| Access and constraint | Boundary, blocked link, warning/alert treatment |

The existing Canvas remains a general character-cell drawing surface. RasterCanvas is a higher-density raster projection intended primarily for charts and pointillized signal displays. NodeGraph provides a simple orthogonal graph that can be embedded in the existing Panel.

## Component composition

Drawable children are composited by visible terminal columns rather than raw byte offsets. Each cell retains its active SGR styling, and an overlay replaces both the glyph and its style at the occupied columns. The renderer then re-establishes the underlying style after the overlay ends. This prevents ANSI color sequences from drifting when colored children overlap or are layered.

The composition path is intended for terminal styling and visible text. It does not turn cursor-control sequences into layout primitives; component position and size remain the source of spatial placement.

## RasterCanvas

A terminal cell represents a 2-by-4 dot matrix. RasterCanvas accepts pixel coordinates, composes named layers, and packs the final dot mask into Unicode Braille.

- Pixel coordinates are 1-based.
- Layers have explicit z-order and opacity.
- Each dot is alpha-composited independently.
- A braille cell has one foreground color; the color is averaged from the active dot colors in that cell. This allows differently colored series to produce a blended phosphor color when their dots share one braille cell.
- fade() reduces retained pixel alpha. A downstream animation loop may call it between frames to approximate phosphor persistence.
- drawText() overlays ordinary characters for axes, labels, and annotations.
- drawPixels() and pixelSink() provide a simple pixel-ingress boundary for downstream bitmap or video adapters. Image decoding and video playback are intentionally outside this library component.

The canvas is suitable for compact line charts, histograms, bars, and low-resolution image projections. More sophisticated interpolation, temporal decay curves, and image/video adapters can be layered on later without changing the basic pixel contract.

## Statement grammar

Statements use one canonical grammatical vocabulary: `Primary`, `Focus`, and `Referent`. The earlier `subject` and `object` names are not aliases and are not interpreted as canonical fields. `Type` is optional. A complete statement may use `Primary + Predicate`, or a relational substatement may use `Primary + Relator + Referent` without a predicate or type.

Two grammatical extensions are intentionally documented but deferred: **Properties** will express adjectival qualities of `Primary` and `Focus`; **Qualifiers** will express adverbial qualification of a `Predicate`. They should be introduced when a concrete application establishes the required data shape and behavior, rather than pre-emptively adding generic fields.

## NodeGraph

NodeGraph is a deterministic orthogonal node and connection renderer.

- Node coordinates are 1-based terminal character cells.
- Node content can contain labels, meters, progress bars, or other text.
- Connection styles include single, double, dashed, and icon.
- Connection layer and dim metadata distinguish foreground relationships from background structure.
- Nodes are drawn after connections and therefore occupy the foreground.
- A graph can be passed directly to Panel, which owns the enclosing panel layout.

The current router is deliberately simple: it uses a horizontal–vertical–horizontal route between node anchors. It is intended as a reliable baseline, not a general graph-layout optimizer. Explicit coordinates keep the projection deterministic and make the spatial lattice inspectable.

## Console style roles

Console exposes named style roles through styles(), style(), and styled(). Default roles include line, shadow, contrast, warning, risk, default, alert, disabled, success, muted, and accent. Warning is yellow; risk is red.

Applications may supply a style map in the constructor configuration or update individual roles. A role maps to an ANSI color name or a definition containing color and styles. This keeps semantic meaning separate from terminal palette choices and gives Reactor a portable vocabulary to reinterpret.

## Progressive system monitor

The intended monitor can be built in small deterministic increments:

1. Read host and process measurements.
2. Project them into explicit load, strain, risk, and flow values.
3. Display those values with existing meters and progress bars.
4. Represent process and service relationships as nodes and links.
5. Retain selected samples as chart series.
6. Add simple thresholds and feedback rules to regulate a bounded system.
7. Introduce persistence, history, and more advanced control only when the use case requires them.

No AI or Automata layer is necessary for these steps. The first goal is a trustworthy, legible instrument panel whose measurements, transformations, and control decisions can all be inspected.


## Visualization gap register

Potential missing capabilities are tracked separately in [CLI Visualization Gap Register](cli-visualization-gap-register.md). The current priority is to validate those gaps against the mounted filesystem view, process/PID view, and deterministic system monitor before implementing additional primitives. The system display's measurement semantics and limitations are documented in [CLI System Display and Deterministic Monitor](cli-system-display-monitor.md).

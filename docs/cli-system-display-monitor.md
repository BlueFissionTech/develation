# CLI System Display and Deterministic Monitor

The terminal example is an integration projection of existing Develation capabilities. It composes the CLI display primitives with the existing Machine, System, Process, and mountable Disk implementations. It is not a new operating-system abstraction or a full process supervisor.

## Observed sources

| Displayed value | Source | Meaning and limitation |
|---|---|---|
| Platform | `Machine::getOS()` | PHP's `PHP_OS_FAMILY` value |
| Runtime memory | `memory_get_usage(false)` | Current PHP heap usage, not total host RAM |
| Allocated memory | `Machine::getMemoryUsage()` | PHP allocator footprint (`memory_get_usage(true)`), not total host RAM |
| Peak memory | `Machine::getMemoryPeakUsage()` | PHP allocator high-water mark |
| Memory limit | `ini_get('memory_limit')` | PHP runtime configuration; unlimited limits cannot produce a utilization ratio |
| CPU/load | `Machine::getCPUUsage()` | Unix-like systems return the one-minute system load average. The example reports Windows CPU utilization as unavailable rather than invoking deprecated/removed WMIC installations; the units are not interchangeable. |
| Process identity | `getmypid()`, optional `getppid()` | Current CLI process and parent PID |
| Child process | `System::start()` with `Process` | A bounded `PHP_BINARY -v` probe, including the child PID where the platform exposes it |
| Filesystem entries | `Disk::mountContents()` | Non-recursive, read-only traversal of the example directory through the mountable storage contract; hidden entries and symbolic links are excluded by the provider defaults/options |

The example deliberately does not label PHP allocator memory as host memory. It also labels the platform-dependent CPU/load reading with the correct unit family.

## Monitor semantics

The example uses four descriptive quantities:

- **Load:** observed PHP heap bytes.
- **Strain:** current PHP heap usage as a percentage of the configured PHP `memory_limit`, when that limit is finite.
- **Risk:** a local display classification derived from the strain percentage.
- **Flow:** the difference between the first and last values in a short series of actual PHP heap samples.

The warning and risk boundaries (70% and 90%) are local demonstration policy. They are not universal Develation risk semantics and are not embedded in the Risk prototype. A missing or unlimited memory limit produces an unrated strain rather than a fabricated score.

The monitor includes a minimal human-in-the-loop feedback path: measurement → local interpretation → operator-facing response. A warning recommends inspection; a risk state recommends reducing allocation or pausing nonessential work. These are prompts to the operator, not actuator commands.

The monitor is deterministic and procedural:

1. Read available measurements.
2. Preserve source and unit distinctions.
3. Derive only the local strain classification and sample delta.
4. Render the observations through Table, Meter, Panel, RasterCanvas, NodeGraph, StatusBar, and Viewer.
5. Emit an explicit operator-facing response recommendation; do not perform automatic remediation or control actions.

The short child-process probe demonstrates the System/Process lifecycle and PID projection. It is not a complete operating-system process inventory.

## Visual composition

- **Mounted filesystem:** Table rows are derived from Disk mount descriptors, not a separate hand-authored file list.
- **Process topology:** NodeGraph shows the command runner, the managed child process, and the machine measurement path.
- **Resource field:** Table presents observed values and interpretation labels.
- **Signal history:** RasterCanvas plots a short series of measured PHP heap samples.
- **Monitor:** Meter and semantic warning/risk colors express the local strain policy.
- **Interaction frame:** Viewer provides a bounded, scrollable Panel with a status bar and footer. The example uses a two-column composition on wide terminals and stacks the panels on narrower terminals.

The example enables ANSI colors explicitly because it is a terminal presentation demonstration. Applications that need to respect terminal auto-detection should leave Console color support unset or set it to false when rendering to a non-ANSI destination. The semantic defaults are yellow for `warning` and red for `risk`.

## What this does not claim

- It does not measure total physical memory, disk throughput, network throughput, or hardware temperature.
- It does not enumerate all operating-system processes.
- It does not treat load, strain, and risk as synonyms.
- It does not infer causal relationships from graph layout.
- It does not run an adaptive controller or alter the host system.
- It does not implement Reactor integration.

## Follow-up audit

After the system display and monitor have been exercised, revisit [the CLI Visualization Gap Register](cli-visualization-gap-register.md). In particular, validate the need for a temporal sequence view, region/boundary projection, typed directional relationships, semantic evidence inspection, and shared composite-scene coordination against real examples before introducing new primitives.

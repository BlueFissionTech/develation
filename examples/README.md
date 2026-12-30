## DevElation Examples Overview

This directory contains small, self-contained example apps that are meant to double as tutorials for “thinking in DevElation”. Each example leans on core library concepts instead of ad-hoc PHP.

The examples favor DevElation primitives, data objects, storage objects, HTML helpers, CLI helpers, and behavior/state machinery when those classes own the capability. Global helper functions such as `arr()`, `str()`, `num()`, `flag()`, `obj()`, `collect()`, `datetime()`, `filesystem()`, `doc()`, and `directory()` are used as object entrypoints only; the returned objects still own traversal, mutation, formatting, IO, and behavior.

Run `composer install` first. The examples share `examples/support.php`, which loads Composer, keeps local runtime files under `.localappdata/examples`, and provides tiny helpers for input normalization, safe HTML output, IDs, and logging.

Online entry points:

- Browse the hosted examples gallery: <https://bluefissiontech.github.io/develation/examples/>
- Run the examples in a prepared environment: <https://codespaces.new/BlueFissionTech/develation>

### 1. Todo List – `examples/todo/index.php`

- **Purpose**: Minimal todo app showing how to track tasks with owners and due dates.
- **Key DevElation concepts**:
  - `Date`: parsing user input, computing timestamps, formatting dates, and detecting overdue tasks.
  - `Arr`: treating the todo set as a value object with mutation and lookup helpers.
  - `Data\Storage\Session`: using the storage pipeline rather than raw `$_SESSION`.
  - `Prototypes\Operation` + `Macro::crud()`: coordinating create/update/delete intent with explicit conditions.
  - `Statement`: recording an expected task condition without claiming that storage has independently verified it.
  - `Activity` + `Exchange`: describing assignment payload, source, target, channel, and staged session persistence.
  - `HTML\Template` + Vibe: declarative rendering.
- **How to run**:
  - Point a PHP-capable web server at the project root and open `examples/todo/index.php` through the web server.

### 2. Comment Thread – examples/comments/index.php

- **Purpose**: Lightweight Reddit-style thread with voting and simple ordering.
- **Key DevElation concepts**:
  - Data Storage Session as the thread backing store and Arr for keyed mutation.
  - Prototypes Operation and Macro::crud() for explicit comment creation and voting updates.
  - Statement for the expected and observed publication state.
  - Activity and Exchange for the comment payload, author, thread target, channel, and staged persistence record.
  - HTML Template and Vibe for rendering comments, votes, and counts.
- **How to run**:
  - Serve the project and load examples/comments/index.php through the web server.

### 3. CLI Territory Game – `examples/game/gangs.php`

- **Purpose**: Text‑based, turn‑driven game where you and an NPC compete for territory.
- **Key DevElation concepts**:
  - `Phase` + `Context`: each faction carries a state-bound environmental context.
  - `Activity` + `Exchange`: player actions retain source, target, channel, payload, delivery status, and lifecycle information.
  - `Pulse` + `Signal`: the rival contributes an immediate pressure signal; the game controller decides how to react.
  - `Operation`, `Macro::crud()`, `HasConditions`, and `Statement`: a guarded attack is executed against a domain state and carries an expectation.
  - `Arr`: the game records a recap while the environment retains state-change Statements and Exchange records.
- **How to run**:
  - From the project root: `php examples/game/gangs.php` in a terminal.

### 4. CLI Status Report – `examples/cli/report.php`

- **Purpose**: Compact CLI demo for argument parsing, output formatting, and progress updates.
- **Key DevElation concepts**:
  - `Cli\Args` + `OptionDefinition`: parse short/long flags and generate usage text.
  - `Cli\Console`: colorized output, tables, progress bars, and prompts.
  - `Cli\Util\StatusBar`: quick status line composed from labeled values.
- **How to run**:
  - From the project root: `php examples/cli/report.php --limit 3 --delay 50`
  - Add `--ask` to prompt for a custom title.

### 5. CLI Components Showcase – `examples/cli/showcase.php`

- **Purpose**: End-to-end tour of the CLI component family, from output and terminal controls through prompts, progress, managed work, and completion.
- **Key DevElation concepts**:
  - `Cli\\Console`: formatting, output/input handlers, tables, progress, spinner/working helpers, prompts, and cursor facade.
  - `Cli\\Args` + `OptionDefinition`: command-line flags for interactive mode, delay, and opt-in cursor controls.
  - `Cli\\Util\\Table`, `StatusBar`, `ProgressBar`, `Spinner`, `Cursor`, and `Screen`: direct utility usage alongside the Console facade.
  - Scripted input by default keeps the example deterministic; `--interactive` switches to terminal input.
- **How to run**:
  - `php examples/cli/showcase.php`
  - `php examples/cli/showcase.php --delay 100`
  - `php examples/cli/showcase.php --interactive`
  - `php examples/cli/showcase.php --cursor` (emits terminal cursor controls).

### 6. Helper Workflow – `examples/helpers/workflow.php`

- **Purpose**: Non-interactive walkthrough of the current helper surface for package users and contributors.
- **Key DevElation concepts**:
  - Global helper functions: `arr()`, `collect()`, `str()`, `num()`, `flag()`, `datetime()`, `filesystem()`, and `doc()` as constructor/factory shortcuts.
  - `Arr`: filtering, mapping, values, reverse ordering, and `count()` through the value object.
  - `Collections\Collection`: key-aware filtering and mapping with the same traversal semantics as `Arr`.
  - `Str`: repeat helpers, case-insensitive `match()`, trimming, casing, and static helper dispatch.
  - `Num`: degree/radian conversion plus sine and cosine through a fluent numeric object.
  - `Flag`: normalized boolean parsing.
  - `Date`: timestamp and date formatting through the `datetime()` entrypoint.
  - `Data\File`, `Data\FileSystem`: safe existence checks, directory entries, and file lines through `doc()` and `filesystem()`.
  - `Net\HTTP`: URL path segment, host, and status-line helpers.
  - `Security\Hash`: deterministic content IDs for structured values.
- **How to run**:
  - From the project root: `php examples/helpers/workflow.php`
  - The example prints a JSON report and does not require a web server or external service.

### 7. HTTP/API Packet – `examples/http/api_packet.php`

- **Purpose**: Build a deterministic API request/response packet without calling an external service.
- **Key DevElation concepts**:
  - `Obj`: request-shaped structured data.
  - `HTTP`: path segment encoding, query strings, header lines, URL parts, status lines, and JSON encoding.
  - `Arr`: header list handling.
  - `Flag`, `Date`, `Str`, and `Hash`: common request normalization and traceability helpers.
- **How to run**:
  - From the project root: `php examples/http/api_packet.php`
  - The example prints JSON and is safe for clean package checkouts because it performs no network request.

### Additional Ideas to Explore

These examples intentionally stay small, but there are several DevElation features that could be layered in when you want to go deeper:

- **Shared datasources** (`Data\Data`, `Data\Storage\*`, `Data\Datasource\Datasource`): the todo and comment examples currently use `Data\Storage\Session`, but any `IData` implementation (file-backed storage, DB-backed datasource, spreadsheet adaptor) can be injected in its place. Controllers only call `read`/`write`/`assign`/`field`, so swapping storage doesn’t require changing application logic.
- **HTML builders** (`HTML\Form`, `HTML\Table`): render the todo or comment UIs directly from DevElation’s HTML helpers instead of hand‑written tags, especially for forms and tabular lists.
- **Logging** (`Data\Log`): capture important events (task created, comment posted, territory shift) into a log file for audit or debugging.
- **Service mappings** (`Services\Mapping`, `Services\Request`/`Response`): wrap the todo or comments example as small services with typed requests/responses, showing how DevElation maps between external APIs and internal objects.
- **Async/queues** (`Async`, `Data\Queues\Queue`): move expensive or periodic work (e.g., nightly purge of stale todos, background scoring) onto a DevElation queue.
- **DevElation hooks** (`DevElation::apply`, `DevElation::do`): add filters/actions around critical points (before saving a todo, after posting a comment, when the NPC changes state) to demonstrate pluggable behavior without touching the core example logic.
- **Example smoke tests** (`tests/Examples/ExamplesSmokeTest.php`): keep non-interactive examples executable as the helper surface evolves. Run them with `vendor/bin/phpunit --do-not-cache-result tests/Examples/ExamplesSmokeTest.php`.

Each of these modules already exists in `src/` and can be layered into the examples as you grow them into more full‑featured reference apps.


## Prototype and cybernetic examples

The comments, todo, and gangs examples demonstrate the prototype substrate.
They use Operation for explicit execution coordination, Statement for
expectations and observations, and Activity / Exchange where an interaction
has a delivery shape. These are composition examples, not requirements for
every application.

Exchange describes payload, source, target, channel, delivery status, receipt,
persistence, and TTL. It does not transport a message or independently verify
delivery. The example that sets a delivery status must be read as recording
application knowledge, not as proof that a remote receiver accepted a message.

### Cybernetics: examples/cybernetics/thermostat.php

A deterministic in-memory thermostat scaffold demonstrates a feedback loop:
desired temperature, sensor observation, conditional actuation, and a
subsequent measurement. It runs without hardware or external services. The
controller is explicit application code; Develation supplies composable
records and execution coordination, not an autonomous control policy.

Run:

```sh
php examples/cybernetics/thermostat.php
```


### Cybernetics and smart-home examples

- `cybernetics/thermostat.php`: deterministic temperature feedback with a sensor Pulse, explicit deadband policy, conditional HVAC Operation, and separate actuator acknowledgement versus subsequent sensor evidence.
- `cybernetics/smart_home_security.php`: a deterministic home composition combining climate control, occupancy and door-contact signals, armed-away security policy, alarm actuation, and conditional lighting response. It is an in-memory simulation and contacts no real devices.

Run both from the project root:

```sh
php examples/cybernetics/thermostat.php
php examples/cybernetics/smart_home_security.php
```

For the ordered review of downstream responsibilities and potential compatibility pressure, see `docs/downstream-impact-review.md`. The review is architectural only; it does not modify downstream packages.

### Cybernetics: StateMachine and Operation feedback

`cybernetics/state_machine_feedback.php` demonstrates how the existing
behavioral StateMachine and prototype Operation can be composed without
creating a second state or policy engine. The host controls behavior
availability; Operation's HasConditions capability checks that availability
before executing. The example records the permitted and blocked outcomes
with Traceable. It is a deterministic local example, not an authorization
system or autonomous controller.

Run:

```sh
php examples/cybernetics/state_machine_feedback.php
```

For the system, process, and service boundary review, see
`docs/system-process-service-review.md`.

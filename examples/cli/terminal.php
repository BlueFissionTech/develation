<?php

declare(strict_types=1);

require __DIR__ . '/../support.php';

use BlueFission\Cli\Console;
use BlueFission\Cli\Output\Components\{Screen, Viewer};
use BlueFission\Cli\Output\Elements\{Meter, NodeGraph, Panel, RasterCanvas, StatusBar, Table};
use BlueFission\Data\Storage\Disk;
use BlueFission\System\Process;
use BlueFission\Cli\Output\Managers\DisplayManager;
use BlueFission\Cli\Output\Support\{DisplayDriver, Draw, TerminalText};
use BlueFission\Cli\Input\Managers\KeyInputManager;
use BlueFission\Cli\Input\Support\KeyCapture;
use BlueFission\Cli\Stage;
use BlueFission\Connections\Stdio;
use BlueFission\System\{Machine, System};

function terminalBytes(string $value): ?int
{
    $value = trim($value);
    if ($value === '' || $value === '-1') {
        return null;
    }

    if (!preg_match('/^([0-9]+(?:\.[0-9]+)?)\s*([KMGTP]?)B?$/i', $value, $match)) {
        return null;
    }

    $power = match (strtoupper($match[2] ?? '')) {
        'K' => 1,
        'M' => 2,
        'G' => 3,
        'T' => 4,
        'P' => 5,
        default => 0,
    };

    return (int)round((float)$match[1] * (1024 ** $power));
}

function terminalSideBySide(string $left, string $right, int $gap = 2): string
{
    $leftLines = preg_split('/\\r\\n|\\r|\\n/', $left) ?: [''];
    $rightLines = preg_split('/\\r\\n|\\r|\\n/', $right) ?: [''];
    $leftWidth = 0;
    foreach ($leftLines as $line) {
        $leftWidth = max($leftWidth, TerminalText::visibleWidth($line));
    }

    $rows = [];
    $height = max(count($leftLines), count($rightLines));
    for ($index = 0; $index < $height; $index++) {
        $leftLine = $leftLines[$index] ?? '';
        $rightLine = $rightLines[$index] ?? '';
        $rows[] = TerminalText::pad($leftLine, $leftWidth) . str_repeat(' ', $gap) . $rightLine;
    }

    return implode(PHP_EOL, $rows);
}

function terminalFormatBytes(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $value = max(0, $bytes);
    $unit = 0;

    while ($value >= 1024 && $unit < count($units) - 1) {
        $value /= 1024;
        $unit++;
    }

    return number_format($value, $unit === 0 ? 0 : 1) . ' ' . $units[$unit];
}

$stdio = new Stdio();
Draw::init($stdio);
KeyCapture::init($stdio);

$keyInputManager = new KeyInputManager(null, false);
$displayDriver = new DisplayDriver();
$displayManager = new DisplayManager($displayDriver);
$stage = new Stage($displayManager, $keyInputManager);
$stage->setDisplayMode(Stage::STATIC_MODE);
$stage->registerInputChannel('stdio');
$stage->registerInputChannel('system');
$stage->registerInputChannel('message');

$console = new Console(['supportsColors' => true]);
$machine = new Machine();
$system = new System();

$os = (string)$machine->getOS();
$runtimeMemory = memory_get_usage(false);
$allocatedMemory = (int)$machine->getMemoryUsage();
$peakMemory = (int)$machine->getMemoryPeakUsage();
$memoryLimitText = (string)ini_get('memory_limit');
$memoryLimit = terminalBytes($memoryLimitText);
$utilization = $memoryLimit !== null && $memoryLimit > 0
    ? min(100.0, ($runtimeMemory / $memoryLimit) * 100)
    : null;

// These are local display thresholds, not universal risk semantics.
$warningThreshold = 70.0;
$riskThreshold = 90.0;
$state = $utilization === null
    ? 'UNRATED'
    : ($utilization >= $riskThreshold
        ? 'RISK'
        : ($utilization >= $warningThreshold ? 'WARNING' : 'NOMINAL'));

$cpuSample = null;
$cpuLabel = $os === 'Windows' ? 'CPU UTILIZATION' : '1M LOAD AVERAGE';
$cpuAvailable = $os === 'Windows'
    ? $system->isValidCommand('wmic')
    : function_exists('sys_getloadavg');
if ($cpuAvailable) {
    try {
        $cpuSample = (float)$machine->getCPUUsage();
    } catch (Throwable) {
        $cpuSample = null;
    }
}

$memorySamples = [];
for ($sample = 0; $sample < 36; $sample++) {
    $memorySamples[] = memory_get_usage(false);
    usleep(1500);
}
$flowDelta = end($memorySamples) - $memorySamples[0];
$flowDirection = abs($flowDelta) < 1024
    ? 'STABLE'
    : ($flowDelta > 0 ? 'RISING' : 'FALLING');

$probeOutput = '';
$probeStatus = 'UNAVAILABLE';
$probePid = null;
try {
    $system->start([PHP_BINARY, '-v']);
    $probe = $system->process();
    if ($probe instanceof Process) {
        $resource = $probe->process;
        if (is_resource($resource)) {
            $processInfo = proc_get_status($resource);
            $probePid = $processInfo['pid'] ?? null;
        }

        $deadline = microtime(true) + 5.0;
        while ($probe->status() === Process::STATUS_RUNNING && microtime(true) < $deadline) {
            usleep(10000);
        }

        $probeStatus = $probe->status();
        if ($probeStatus === Process::STATUS_RUNNING) {
            $probe->stop();
            $probeStatus = 'TIMED OUT';
        } else {
            $probeOutput = trim((string)$probe->output());
            $probe->close();
        }
    }
} catch (Throwable $exception) {
    $probeOutput = $exception->getMessage();
}

$mountedItems = [];
$mountLabel = 'examples/cli';
$disk = null;
try {
    // Disk exposes a bounded, non-recursive directory listing through IMountable.
    $disk = new Disk(['location' => __DIR__, 'name' => basename(__FILE__)]);
    $disk->activate();
    $mountedItems = $disk->mountContents(null, [
        'include_files' => true,
        'include_directories' => true,
        'include_hidden' => false,
    ]);
    $mountedItems = is_array($mountedItems) ? $mountedItems : iterator_to_array($mountedItems);
} catch (Throwable $exception) {
    $mountLabel = 'mount unavailable: ' . $exception->getMessage();
} finally {
    if ($disk instanceof Disk) {
        try {
            $disk->deactivate();
        } catch (Throwable) {
            // The projection is read-only; a failed close must not hide the view.
        }
    }
}

$plot = new RasterCanvas(36, 6, true);
$plot->addLayer('baseline', 0, 0.22);
$plot->addLayer('runtime-memory', 1);
$plot->drawLine(1, $plot->pixelHeight(), $plot->pixelWidth(), $plot->pixelHeight(), 'gray', 'baseline', 0.35);

$minimum = min($memorySamples);
$maximum = max($memorySamples);
$range = max(1, $maximum - $minimum);
$previous = null;

for ($x = 1; $x <= $plot->pixelWidth(); $x++) {
    $index = (int)round(($x - 1) * (count($memorySamples) - 1) / max(1, $plot->pixelWidth() - 1));
    $value = $memorySamples[$index];
    $normalized = ($value - $minimum) / $range;
    $y = $plot->pixelHeight() - (int)round($normalized * ($plot->pixelHeight() - 1));

    if ($previous !== null) {
        $plot->drawLine($previous[0], $previous[1], $x, $y, '#55d6c2', 'runtime-memory');
    } else {
        $plot->setPixel($x, $y, '#55d6c2', 1.0, 'runtime-memory');
    }

    $previous = [$x, $y];
}

$filesystemRows = [];
foreach (array_slice($mountedItems, 0, 5, true) as $item) {
    $payload = is_array($item['payload'] ?? null) ? $item['payload'] : [];
    $size = $payload['size'] ?? null;
    $filesystemRows[] = [
        (string)($item['name'] ?? ''),
        (string)($item['type'] ?? 'unknown'),
        $size === null ? '—' : terminalFormatBytes((int)$size),
    ];
}
$filesystemTable = Table::render(
    ['MOUNTED ENTRY', 'TYPE', 'SIZE'],
    $filesystemRows,
    ['title' => 'READ-ONLY MOUNT: ' . $mountLabel, 'showTitle' => true, 'padding' => 1]
);

$memoryValue = terminalFormatBytes($runtimeMemory);
$limitValue = $memoryLimit === null ? 'unlimited' : terminalFormatBytes($memoryLimit);
$utilizationValue = $utilization === null ? 'not rated' : number_format($utilization, 1) . '%';
$cpuValue = $cpuSample === null
    ? 'unavailable'
    : number_format($cpuSample, 2) . ($os === 'Windows' ? '%' : '');
$flowValue = ($flowDelta >= 0 ? '+' : '') . terminalFormatBytes(abs($flowDelta)) . ' / sample window';

$metrics = Table::render(
    ['FIELD', 'OBSERVATION'],
    [
        ['Platform', $os . ' / PHP ' . PHP_VERSION . ' ' . PHP_SAPI],
        ['CLI process', getmypid() . ' / parent ' . (function_exists('getppid') ? getppid() : 'n/a')],
        ['Runtime heap', $memoryValue . ' / ' . $limitValue . ' limit'],
        ['Allocator', terminalFormatBytes($allocatedMemory) . ' current / ' . terminalFormatBytes($peakMemory) . ' peak'],
        [$cpuLabel, $cpuValue],
        ['Child process', ($probePid === null ? 'PID n/a' : 'PID ' . $probePid) . ' / ' . $probeStatus],
        ['Memory flow', $flowValue . ' / ' . $flowDirection],
    ],
    ['title' => 'LIVE OBSERVATIONS', 'showTitle' => true, 'padding' => 1]
);

$meterText = 'Strain / configured PHP memory limit: ' . $utilizationValue;
if ($utilization !== null) {
    $meter = new Meter(100, 28, 0, null, null, null, [
        'colors' => [
            'filled' => $state === 'RISK' ? 'red' : ($state === 'WARNING' ? 'yellow' : 'cyan'),
            'reserve' => 'gray',
            'boundary' => 'red',
            'overflow' => 'red',
        ],
    ]);
    $meter->setCurrent((int)round($utilization));
    $meter->showOverflow(false);
    $meterText .= PHP_EOL . $meter->render();
} else {
    $meterText .= PHP_EOL . 'No finite memory_limit is configured; strain is not calculated.';
}

$response = match ($state) {
    'RISK' => 'reduce allocation / pause nonessential work',
    'WARNING' => 'inspect allocation trend',
    'NOMINAL' => 'continue observation',
    default => 'collect a usable capacity measurement',
};

$stateText = match ($state) {
    'RISK' => $console->styled('RISK', 'risk'),
    'WARNING' => $console->styled('WARNING', 'warning'),
    'NOMINAL' => $console->styled($state, 'success'),
    default => $console->styled($state, 'default'),
};

$monitorPanel = new Panel(
    implode(PHP_EOL, [
        'LOAD      ' . terminalFormatBytes($runtimeMemory) . ' / ' . $limitValue,
        'STRAIN    ' . $meterText,
        'RISK      ' . $stateText . '  (local thresholds: 70% warning / 90% risk)',
        'FLOW      ' . $flowDirection . '  ' . $flowValue,
        'RESPONSE  ' . $response,
        'CONTROL   operator-only; no automatic actuation',
    ]),
    ['title' => 'DETERMINISTIC RESOURCE MONITOR', 'padding' => 1]
);

$graph = new NodeGraph();
$graph
    ->addNode('system', 'SYSTEM', 2, 2, [
        'width' => 15,
        'height' => 4,
        'border' => 'double',
        'color' => 'cyan',
        'content' => ['SYSTEM', 'runner'],
    ])
    ->addNode('machine', 'MACHINE', 2, 9, [
        'width' => 15,
        'height' => 4,
        'color' => 'green',
        'content' => ['MACHINE', $os],
    ])
    ->addNode('process', 'PROCESS', 23, 2, [
        'width' => 17,
        'height' => 4,
        'color' => 'yellow',
        'content' => ['PHP CLI PROBE', $probePid === null ? 'PID unavailable' : 'PID ' . $probePid],
    ])
    ->addNode('mount', 'MOUNT', 23, 9, [
        'width' => 17,
        'height' => 4,
        'border' => 'dashed',
        'color' => 'magenta',
        'content' => ['DISK MOUNT', count($mountedItems) . ' entries'],
    ])
    ->connect('system', 'process', 'single', ['label' => 'starts', 'color' => 'gray'])
    ->connect('machine', 'system', 'dashed', ['label' => 'delegates probes', 'color' => 'gray', 'dim' => true])
    ->connect('machine', 'mount', 'dashed', ['label' => 'enumerates', 'color' => 'gray', 'dim' => true]);

$graphPanel = new Panel($graph->render(), [
    'title' => 'SYSTEM / PROCESS RELATIONSHIP',
    'padding' => 1,
]);

$signalPanel = new Panel(
    implode(PHP_EOL, [
        'PHP HEAP · 36 samples · 1.5ms cadence',
        $plot->render(),
        'MIN ' . terminalFormatBytes($minimum) . '    MAX ' . terminalFormatBytes($maximum),
    ]),
    ['title' => 'RUNTIME MEMORY SIGNAL', 'padding' => 1]
);

$statusBar = (new StatusBar())
    ->set('MODE', 'OBSERVE')
    ->set('STATE', $state)
    ->set('FLOW', $flowDirection)
    ->set('ACTION', match ($state) { 'RISK' => 'REDUCE', 'WARNING' => 'INSPECT', 'NOMINAL' => 'OBSERVE', default => 'UNRATED' })
    ->set('PROBE', $probeStatus);

$leftColumn = implode(PHP_EOL . PHP_EOL, [
    $metrics,
    $filesystemTable,
    $monitorPanel->render(),
]);
$rightColumn = implode(PHP_EOL . PHP_EOL, [
    $graphPanel->render(),
    $signalPanel->render(),
]);

$width = max(58, min(104, Draw::$screenWidth > 0 ? Draw::$screenWidth - 2 : 82));
$height = max(24, min(38, Draw::$screenHeight > 0 ? Draw::$screenHeight - 2 : 30));
$dashboard = $width >= 104
    ? terminalSideBySide($leftColumn, $rightColumn, 2)
    : implode(PHP_EOL . PHP_EOL, [$leftColumn, $rightColumn]);

$body = implode(PHP_EOL, [
    $console->styled('COORDINATED REALISM // LOCAL SYSTEM DISPLAY', 'accent'),
    $dashboard,
    'PROCESS PROBE  ' . ($probeOutput !== '' ? strtok($probeOutput, "\r\n") : 'No output captured.') . '  [' . $probeStatus . ']',
    $statusBar->render(),
]);

$screen = new Screen();
$viewer = new Viewer(
    1,
    1,
    $width,
    $height,
    $body,
    0,
    false,
    false,
    [
        'title' => 'SYSTEM DISPLAY // OBSERVATION CONSOLE',
        'height' => max(18, $height - 4),
        'colors' => [
            'title' => 'cyan',
            'status' => ['styles' => ['dim']],
        ],
    ]
);

$screen->addChild($viewer);
$stage->addComponent($screen);
$stage->update()->render()->draw();

<?php

declare(strict_types=1);

require __DIR__ . '/../support.php';

use BlueFission\Cli\Console;
use BlueFission\Cli\Output\Components\{Screen, Viewer};
use BlueFission\Cli\Output\Elements\{Meter, NodeGraph, Panel, RasterCanvas, StatusBar, Table};
use BlueFission\Cli\Output\Managers\DisplayManager;
use BlueFission\Cli\Output\Support\{DisplayDriver, Draw};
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
try {
    $cpuSample = (float)$machine->getCPUUsage();
} catch (Throwable) {
    $cpuSample = null;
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
try {
    $probe = $system->run([PHP_BINARY, '-v']);
    $probeOutput = trim((string)$system->response());
    $probeStatus = $probe->status();
} catch (Throwable $exception) {
    $probeOutput = $exception->getMessage();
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

$memoryValue = terminalFormatBytes($runtimeMemory);
$limitValue = $memoryLimit === null ? 'unlimited' : terminalFormatBytes($memoryLimit);
$utilizationValue = $utilization === null ? 'not rated' : number_format($utilization, 1) . '%';
$cpuValue = $cpuSample === null
    ? 'unavailable'
    : number_format($cpuSample, 2) . ($os === 'Windows' ? '%' : '');
$flowValue = ($flowDelta >= 0 ? '+' : '') . terminalFormatBytes($flowDelta) . ' / sample window';

$metrics = Table::render(
    ['OBSERVATION', 'VALUE', 'INTERPRETATION'],
    [
        ['Platform', $os, PHP_VERSION . ' / ' . PHP_SAPI],
        ['Runtime memory', $memoryValue, 'PHP heap in use'],
        ['Allocated memory', terminalFormatBytes($allocatedMemory), 'PHP allocator footprint'],
        ['Peak memory', terminalFormatBytes($peakMemory), 'PHP allocator high-water mark'],
        ['Memory limit', $limitValue, 'PHP runtime configuration'],
        [$cpuLabel, $cpuValue, $os === 'Windows' ? 'OS-reported percentage' : 'system load average'],
        ['Process ID', (string)getmypid(), 'Current CLI process'],
        ['Memory flow', $flowValue, $flowDirection],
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

$stateText = match ($state) {
    'RISK' => $console->styled('RISK', 'risk'),
    'WARNING' => $console->styled('WARNING', 'warning'),
    default => $console->styled($state, 'success'),
};

$monitorPanel = new Panel(
    implode(PHP_EOL, [
        'LOAD      ' . terminalFormatBytes($runtimeMemory) . ' / ' . $limitValue,
        'STRAIN    ' . $meterText,
        'RISK      ' . $stateText . '  (local thresholds: 70% warning / 90% risk)',
        'FLOW      ' . $flowDirection . '  ' . $flowValue,
    ]),
    ['title' => 'DETERMINISTIC RESOURCE MONITOR', 'padding' => 1]
);

$graph = new NodeGraph();
$graph
    ->addNode('system', 'SYSTEM', 2, 2, [
        'width' => 18,
        'height' => 4,
        'border' => 'double',
        'color' => 'cyan',
        'content' => ['SYSTEM', 'command runner'],
    ])
    ->addNode('machine', 'MACHINE', 2, 10, [
        'width' => 18,
        'height' => 4,
        'color' => 'green',
        'content' => ['MACHINE', $os],
    ])
    ->addNode('process', 'PROCESS', 31, 6, [
        'width' => 20,
        'height' => 4,
        'color' => 'yellow',
        'content' => ['PHP CLI PROBE', 'PID ' . getmypid()],
    ])
    ->connect('system', 'process', 'single', ['label' => 'starts', 'color' => 'gray'])
    ->connect('machine', 'system', 'dashed', ['label' => 'measures', 'color' => 'gray', 'dim' => true]);

$graphPanel = new Panel($graph->render(), [
    'title' => 'SYSTEM / PROCESS RELATIONSHIP',
    'padding' => 1,
]);

$signalPanel = new Panel(
    implode(PHP_EOL, [
        'PHP heap samples · 36 observations · 1.5 ms spacing',
        $plot->render(),
        'MIN ' . terminalFormatBytes($minimum) . '    MAX ' . terminalFormatBytes($maximum),
    ]),
    ['title' => 'RUNTIME MEMORY SIGNAL', 'padding' => 1]
);

$statusBar = (new StatusBar())
    ->set('MODE', 'OBSERVE')
    ->set('STATE', $state)
    ->set('FLOW', $flowDirection)
    ->set('PROBE', $probeStatus);

$body = implode(PHP_EOL . PHP_EOL, [
    $console->styled('COORDINATED REALISM // LOCAL SYSTEM DISPLAY', 'accent'),
    $metrics,
    $monitorPanel->render(),
    $signalPanel->render(),
    $graphPanel->render(),
    'PROCESS PROBE  ' . ($probeOutput !== '' ? strtok($probeOutput, "\r\n") : 'No output captured.'),
    $statusBar->render(),
]);

$width = max(58, min(104, Draw::$screenWidth > 0 ? Draw::$screenWidth - 2 : 82));
$height = max(24, min(38, Draw::$screenHeight > 0 ? Draw::$screenHeight - 2 : 30));
$screen = new Screen();
$viewer = new Viewer(
    1,
    1,
    $width,
    $height,
    $body,
    0,
    true,
    false,
    [
        'title' => 'SYSTEM DISPLAY // OBSERVATION CONSOLE',
        'colors' => [
            'title' => 'cyan',
            'status' => ['styles' => ['dim']],
        ],
    ]
);

$screen->addChild($viewer);
$stage->addComponent($screen);
$stage->update()->render()->draw();

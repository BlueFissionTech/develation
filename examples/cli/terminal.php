<?php

declare(strict_types=1);

require __DIR__ . '/../support.php';

// use BlueFission\Date;
// use BlueFission\Arr;
// use BlueFission\Str;
// use BlueFission\Val;
// use BlueFission\Data\Storage\Session;

use BlueFission\Cli\Input\Managers\KeyInputManager;
use BlueFission\Cli\Input\Support\KeyCapture;
use BlueFission\Cli\Output\Managers\DisplayManager;
use BlueFission\Cli\Output\Support\{DisplayDriver, Draw};
use BlueFission\Cli\Output\Components\{Screen, Viewer};
use BlueFission\Cli\Output\Elements\{TextInput, Table, Panel, BrailleCanvas, NodeGraph};
use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Cli\Output\Prompt;
use BlueFission\Cli\Stage;
use BlueFission\Cli\Console;

use BlueFission\Connections\Stdio;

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

$screen = new Screen();

$plot = new BrailleCanvas(34, 5);
$plot->addLayer('series-blue', 1);
for ($x = 1; $x <= $plot->pixelWidth(); $x++) {
    $redY = 10 + (int)round(sin($x / 7) * 7);
    $blueY = 10 + (int)round(cos($x / 9) * 6);
    $plot->setPixel($x, $redY, '#ff526f', 0.95, 'default');
    $plot->setPixel($x, $blueY, '#4c9dff', 0.95, 'series-blue');
}

$graph = new NodeGraph();
$graph
    ->addNode('system', 'SYSTEM', 2, 2, ['width' => 12, 'height' => 3, 'border' => 'double', 'color' => 'cyan'])
    ->addNode('process', 'PROCESS', 25, 2, ['width' => 13, 'height' => 3, 'color' => 'green'])
    ->connect('system', 'process', 'single', ['label' => 'dispatch', 'color' => 'gray']);

$content = implode(PHP_EOL, [
    'COORDINATED REALISM // LOCAL CONSOLE',
    'SIGNAL FIELD',
    $plot->render(),
    '',
    'PROCESS RELATIONSHIP',
    $graph->render(),
]);

$viewer = new Viewer(
    1,
    1,
    max(40, min(76, Draw::$screenWidth - 2)),
    max(12, min(20, Draw::$screenHeight - 2))
);
$viewer->setContent($content);
$screen->addChild($viewer);
// $screen->setContent($controlPanel);

$stage->addComponent($screen);
$stage->update()->render()->draw();
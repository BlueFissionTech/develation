<?php

declare(strict_types=1);

/**
 * Block text family specimen.
 *
 * Run from the repository root:
 *   php examples/cli/block-text.php
 *   php examples/cli/block-text.php --font=compact --charset=unicode --shadow
 *   php examples/cli/block-text.php --font=heavy --charset=unicode
 *   php examples/cli/block-text.php --font=wire --charset=ascii
 */

require __DIR__ . '/../support.php';

use BlueFission\\Cli\\Console;
use BlueFission\\Cli\\Util\\Support\\BlockAlphaNum;
use BlueFission\\Cli\\Util\\Support\\BlockText;

$font = 'all';
$charset = 'both';
$shadow = false;

foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--help' || $argument === '-h') {
        echo "Block text specimen\\n";
        echo "  --font=all|compact|heavy|wire\\n";
        echo "  --charset=both|ascii|unicode\\n";
        echo "  --shadow  Enable the Compact block shadow or Heavy border shadow\\n";
        exit(0);
    }
    if ($argument === '--shadow') {
        $shadow = true;
        continue;
    }
    if (str_starts_with($argument, '--font=')) {
        $font = substr($argument, 7);
        continue;
    }
    if (str_starts_with($argument, '--charset=')) {
        $charset = substr($argument, 10);
        continue;
    }
    fwrite(STDERR, "Unknown option: {$argument}\\n");
    exit(2);
}

$fonts = BlockAlphaNum::fonts();
if ($font !== 'all' && !isset($fonts[$font])) {
    fwrite(STDERR, "Unknown font: {$font}\\n");
    exit(2);
}
if (!in_array($charset, ['both', 'ascii', 'unicode'], true)) {
    fwrite(STDERR, "Unknown charset: {$charset}\\n");
    exit(2);
}

$console = new Console();
$selectedFonts = $font === 'all' ? array_keys($fonts) : [$font];
$charsets = $charset === 'both' ? ['unicode', 'ascii'] : [$charset];

$console->writeln($console->color('DevElation Block Text Specimen', 'green', ['bold']));
$console->writeln('Compact is fixed-width; Heavy and Wire use proportional glyph widths.');

$samples = [
    'Alphabet' => 'ABCDEFGHIJKLM NOPQRSTUVWXYZ',
    'Numbers' => '0123456789',
    'Punctuation' => ".,-:!?'\";+=/\\()[]#@&%",
    'Phrase' => 'Hello, World!',
];

foreach ($selectedFonts as $fontName) {
    $metadata = $fonts[$fontName];
    $console->writeln('');
    $console->writeln($console->color(strtoupper($fontName), 'cyan', ['bold']));
    $console->writeln($metadata['description']);

    foreach ($charsets as $selectedCharset) {
        $console->writeln('');
        $console->writeln($console->dim('Charset: ' . strtoupper($selectedCharset)));
        foreach ($samples as $label => $sample) {
            $console->writeln($label . ':');
            $console->writeln(BlockText::render($sample, $fontName, [
                'charset' => $selectedCharset,
                'shadow' => $shadow,
            ]));
        }
    }
}

$console->writeln('');
$console->writeln($console->color('Specimen complete.', 'green'));

<?php

declare(strict_types=1);

/**
 * Block text font specimen and composer demonstration.
 *
 * Run from the repository root:
 *   php examples/cli/block-text.php
 *   php examples/cli/block-text.php --font=compact --charset=ascii
 *   php examples/cli/block-text.php --font=shadow --charset=unicode
 *   php examples/cli/block-text.php --font=all --charset=both
 */

require __DIR__ . '/../support.php';

use BlueFission\Cli\Util\Console;
use BlueFission\Cli\Util\Support\BlockAlphaNum;
use BlueFission\Cli\Util\Support\BlockText;

$font = 'all';
$charset = 'both';

foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--help' || $argument === '-h') {
        echo "Block text specimen\n";
        echo "  --font=all|compact|solid|outline|shadow\n";
        echo "  --charset=both|ascii|unicode\n";
        exit(0);
    }

    if (str_starts_with($argument, '--font=')) {
        $font = substr($argument, 7);
        continue;
    }

    if (str_starts_with($argument, '--charset=')) {
        $charset = substr($argument, 10);
        continue;
    }

    fwrite(STDERR, "Unknown option: {$argument}\n");
    exit(2);
}

$fonts = BlockAlphaNum::fonts();

if ($font !== 'all' && !isset($fonts[$font])) {
    fwrite(STDERR, "Unknown font: {$font}\n");
    exit(2);
}

if (!in_array($charset, ['both', 'ascii', 'unicode'], true)) {
    fwrite(STDERR, "Unknown charset: {$charset}\n");
    exit(2);
}

$console = new Console();
$selectedFonts = $font === 'all' ? array_keys($fonts) : [$font];
$charsets = $charset === 'both' ? ['unicode', 'ascii'] : [$charset];

$console->writeln($console->color('DevElation Block Text Specimen', 'green', ['bold']));
$console->writeln('Font metrics, glyph coverage, character spacing, word spacing, and multiline composition.');
$console->writeln('Tip: use --font=compact --charset=ascii to inspect a narrow terminal-safe rendering.');

$samples = [
    'Alphabet' => 'ABCDEFGHIJKLM NOPQRSTUVWXYZ',
    'Numbers' => '0123456789',
    'Punctuation' => '.,-:!?\'";+=/\\()[]#@&%',
    'Phrase' => 'HELLO, WORLD!',
];

foreach ($selectedFonts as $fontName) {
    $metadata = $fonts[$fontName];

    $console->writeln('');
    $console->writeln($console->color(strtoupper($fontName), 'cyan', ['bold']));
    $console->writeln(sprintf(
        '%d rows x %d columns | spacing %d | %s',
        $metadata['height'],
        $metadata['cell_width'],
        $metadata['spacing'],
        $metadata['description']
    ));

    foreach ($charsets as $selectedCharset) {
        $console->writeln('');
        $console->writeln($console->dim('Charset: ' . strtoupper($selectedCharset)));

        foreach ($samples as $label => $sample) {
            $console->writeln($label . ':');
            $console->writeln(BlockText::render($sample, $fontName, [
                'charset' => $selectedCharset,
            ]));
        }

        $console->writeln('Spacing specimen:');
        $console->writeln(BlockText::render('A B C', $fontName, [
            'charset' => $selectedCharset,
            'character_spacing' => 2,
            'word_spacing' => $metadata['cell_width'] + 1,
        ]));

        $console->writeln('Multiline specimen:');
        $console->writeln(BlockText::render("LINE ONE\nLINE TWO", $fontName, [
            'charset' => $selectedCharset,
            'line_spacing' => 1,
        ]));
    }
}

$console->writeln('');
$console->writeln($console->color('Specimen complete.', 'green'));

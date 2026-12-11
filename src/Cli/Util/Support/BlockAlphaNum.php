<?php

namespace BlueFission\Cli\Util\Support;

final class BlockAlphaNum
{
    private const COMPACT_ART = <<<'ART'
███   █ ███ ███ █ █ ███ ███ ███ ███ ███
█ █   █   █   █ █ █ █   █     █ █ █ █ █
█ █   █ ███ ███ ███ ███ ███   █ ███ ███
█ █   █ █     █   █   █ █ █   █ █ █   █
███   █ ███ ███   █ ███ ███   █ ███ ███
▐█▌ ██▌ ▐██ ██  ███ ███ ▐██ █ █ ███ ███ █ █ █   █ █
█ █ █ █ █   █ █ █   █   █   █ █  █    █ █ █ █   ███
███ ███ █   █ █ ███ ███ █ █ ███  █    █ ██  █   ███
█ █ █ █ █   █ █ █   █   █ █ █ █  █  █ █ █ █ █   █ █
█ █ ██▌ ▐██ ██  ███ █   ▐██ █ █ ███ ▐█▌ █ █ ███ █ █
███ ▐█▌ ██▌ ▐█▌ ██▌ ▐██ ███ █ █ █ █ █ █ █ █ █ █ ███
█ █ █ █ █ █ █ █ █ █ █    █  █ █ █ █ █ █ █ █ █ █   █
█ █ █ █ ███ █ █ ███ ███  █  █ █ █ █ ███  █   █   █
█ █ █ █ █   ███ █ █   █  █  █ █ █ █ ███ █ █  █  █
█ █ ▐█▌ █   ▐██ █ █ ██▌  █  ▐█▌  █  █ █ █ █  █  ███
ART;

    private const HEAVY_DIGITS = <<<'ART'
 ██████╗  ██╗██████╗ ██████╗ ██╗  ██╗███████╗ ██████╗ ███████╗ █████╗  █████╗
██╔═████╗███║╚════██╗╚════██╗██║  ██║██╔════╝██╔════╝ ╚════██║██╔══██╗██╔══██╗
██║██╔██║╚██║ █████╔╝ █████╔╝███████║███████╗███████╗     ██╔╝╚█████╔╝╚██████║
████╔╝██║ ██║██╔═══╝  ╚═══██╗╚════██║╚════██║╚══════╝   ██╔╝ ██╔══██╗ ╚═══██║
╚██████╔╝ ██║███████╗██████╔╝     ██║███████║╚██████╔╝   ██║  ╚█████╔╝ █████╔╝
 ╚═════╝  ╚═╝╚══════╝╚══════╝     ╚═╝╚══════╝ ╚═════╝    ╚═╝   ╚════╝  ╚════╝
ART;

    private const HEAVY_ALPHA_1 = <<<'ART'
 █████╗ ██████╗  ██████╗██████╗ ███████╗███████╗ ██████╗ ██╗  ██╗██╗     ██╗██╗  ██╗██╗     ███╗   ███╗
██╔══██╗██╔══██╗██╔════╝██╔══██╗██╔════╝██╔════╝██╔════╝ ██║  ██║██║     ██║██║ ██╔╝██║     ████╗ ████║
███████║██████╔╝██║     ██║  ██║█████╗  █████╗  ██║  ███╗███████║██║     ██║█████╔╝ ██║     ██╔████╔██║
██╔══██║██╔══██╗██║     ██║  ██║██╔══╝  ██╔══╝  ██║   ██║██╔══██║██║██   ██║██╔═██╗ ██║     ██║╚██╔╝██║
██║  ██║██████╔╝╚██████╗██████╔╝███████╗██║     ╚██████╔╝██║  ██║██║╚█████╔╝██║  ██╗███████╗██║ ╚═╝ ██║
╚═╝  ╚═╝╚═════╝  ╚═════╝╚═════╝ ╚══════╝╚═╝      ╚═════╝ ╚═╝  ╚═╝╚═╝ ╚════╝ ╚═╝  ╚═╝╚══════╝╚═╝     ╚═╝
ART;

    private const HEAVY_ALPHA_2 = <<<'ART'
███╗   ██╗ ██████╗ ██████╗  ██████╗ ██████╗ ███████╗████████╗██╗   ██╗██╗   ██╗██╗    ██╗██╗  ██╗██╗   ██╗███████╗
████╗  ██║██╔═══██╗██╔══██╗██╔═══██╗██╔══██╗██╔════╝╚══██╔══╝██║   ██║██║   ██║██║    ██║╚██╗██╔╝╚██╗ ██╔╝╚══███╔╝
██╔██╗ ██║██║   ██║██████╔╝██║   ██║██████╔╝███████╗   ██║   ██║   ██║██║   ██║██║ █╗ ██║ ╚███╔╝  ╚████╔╝   ███╔╝
██║╚██╗██║██║   ██║██╔═══╝ ██║▄▄ ██║██╔══██╗╚════██║   ██║   ██║   ██║╚██╗ ██╔╝██║███╗██║ ██╔██╗   ╚██╔╝   ███╔╝
██║ ╚████║╚██████╔╝██║     ╚██████╔╝██║  ██║███████║   ██║   ╚██████╔╝ ╚████╔╝ ╚███╔███╔╝██╔╝ ██╗   ██║   ███████╗
╚═╝  ╚═══╝ ╚═════╝ ╚═╝      ╚══▀▀═╝ ╚═╝  ╚═╝╚══════╝   ╚═╝    ╚═════╝   ╚═══╝   ╚══╝╚══╝ ╚═╝  ╚═╝   ╚══════╝
ART;

    private const WIRE_DIGITS = <<<'ART'
   ____     ___     ___     _____    __ __    ______   _____    _____    ____     ____
  / __ \   <  /    |__ \   |__  /   / // /   / ____/  / ___/   /__  /   ( __ )   / __ \
 / / / /   / /     __/ /    /_ <   / // /_  /___ \   / __ \      / /   / __  |  / /_/ /
/ /_/ /   / /     / __/   ___/ /  /__  __/ ____/ /  / /_/ /     / /   / /_/ /   \__, /
\____/   /_/     /____/  /____/     /_/   /_____/   \____/     /_/    \____/   /____/
ART;

    private const WIRE_ALPHA_1 = <<<'ART'
              __                 __               ____                __
  ____ _     / /_     _____ ____/ /     ___      / __/    ____ _     / /_      (_)
 / __ \`/    / __ \   / ___// __  /     / _ \    / /_     / __ \`/    / __ \    / /
/ /_/ /    / /_/ /  / /__ / /_/ /     /  __/   / __/    / /_/ /    / / / /   / /
\__,_/    /_.___/   \___/ \__,_/      \___/   /_/       \__, /    /_/ /_/   /_/
                                                       /____/
ART;

    private const WIRE_ALPHA_2 = <<<'ART'
       __    __        __
      (_)   / /__     / /     ____ ___      ____     ____       ____      ____ _    _____
     / /   / //_/    / /     / __ \`__ \    / __ \   / __ \     / __ \    / __ \`/   / ___/
    / /   / ,<      / /     / / / / / /   / / / /  / /_/ /    / /_/ /   / /_/ /   / /
 __/ /   /_/|_|    /_/     /_/ /_/ /_/   /_/ /_/   \____/    / .___/    \__, /   /_/
/___/                                                       /_/           /_/
ART;

    private const WIRE_ALPHA_3 = <<<'ART'
            __
   _____   / /_    __  __   _   __   _      __   _  __   __  __   ____
  / ___/  / __/   / / / /  | | / /  | | /| / /  | |/_/  / / / /  /_  /
 (__  )  / /_    / /_/ /   | |/ /   | |/ |/ /   _>  <  / /_/ /    / /_
/____/   \__/    \__,_/    |___/    |__/|__/   /_/|_|  \__, /    /___/
                                                      /____/
ART;

    private const PUNCTUATION = [' ' => ['     ', '     ', '     ', '     ', '     ']];

    private static ?array $glyphs = null;

    public static function fonts(): array
    {
        return [
            'compact' => ['height' => 5, 'spacing' => 1, 'cell_width' => 3, 'description' => 'Fixed-width 3x5 block lettering with optional block shadow.'],
            'heavy' => ['height' => 6, 'spacing' => 1, 'description' => 'Proportional heavy box/block lettering with optional border shadow.'],
            'wire' => ['height' => 6, 'spacing' => 1, 'description' => 'Proportional lowercase ASCII line-art lettering.'],
        ];
    }

    public static function glyph(string $character, string $font = 'compact', array $options = []): ?array
    {
        $font = strtolower($font);
        if (!isset(self::fonts()[$font])) {
            throw new \InvalidArgumentException("Unknown block font: {$font}");
        }

        $map = self::glyphMap();
        $lookup = $font === 'wire' ? strtolower($character) : strtoupper($character);
        if (!isset($map[$font][$lookup])) {
            return null;
        }

        $rows = $map[$font][$lookup];
        if (!empty($options['shadow'])) {
            if ($font === 'compact') {
                $rows = self::blockShadow($rows);
            } elseif ($font === 'heavy') {
                $rows = self::borderShadow($rows);
            }
        }

        $unicode = $rows;
        $ascii = $font === 'compact'
            ? array_map(static fn ($row) => str_replace(['█', '▐', '▌'], '#', $row), $rows)
            : $rows;

        return ['unicode' => $unicode, 'ascii' => $ascii];
    }

    public static function characters(string $font = 'compact'): array
    {
        $font = strtolower($font);
        if (!isset(self::fonts()[$font])) {
            throw new \InvalidArgumentException("Unknown block font: {$font}");
        }
        $characters = [];
        foreach (array_keys(self::glyphMap()[$font]) as $character) {
            $characters[$character] = self::glyph($character, $font);
        }
        return $characters;
    }

    public static function supports(string $character, string $font = 'compact'): bool
    {
        return self::glyph($character, $font) !== null;
    }

    private static function glyphMap(): array
    {
        if (self::$glyphs !== null) {
            return self::$glyphs;
        }

        $compactLines = explode("\n", self::COMPACT_ART);
        $compact = self::splitBanner(implode("\n", array_slice($compactLines, 0, 5)), '0123456789');
        $compact += self::splitBanner(implode("\n", array_slice($compactLines, 5, 5)), 'ABCDEFGHIJKLM');
        $compact += self::splitBanner(implode("\n", array_slice($compactLines, 10, 5)), 'NOPQRSTUVWXYZ');
        $heavy = [];
        $heavy += self::splitBanner(self::HEAVY_DIGITS, '0123456789');
        $heavy += self::splitBanner(self::HEAVY_ALPHA_1, 'ABCDEFGHIJKLM');
        $heavy += self::splitBanner(self::HEAVY_ALPHA_2, 'NOPQRSTUVWXYZ');

        $wire = [];
        $wire += self::splitBanner(self::WIRE_DIGITS, '0123456789');
        $wire += self::splitBanner(self::WIRE_ALPHA_1, 'abcdefghi');
        $wire += self::splitBanner(self::WIRE_ALPHA_2, 'jklmnopqr');
        $wire += self::splitBanner(self::WIRE_ALPHA_3, 'stuvwxyz');

        // Keep the established Compact punctuation glyphs unchanged.
        $compact += [
            '.' => ['   ', '   ', '   ', '   ', ' █ '],
            ',' => ['   ', '   ', '   ', ' █ ', '█  '],
            '-' => ['   ', '   ', '███', '   ', '   '],
            ':' => ['   ', ' █ ', '   ', ' █ ', '   '],
            '!' => [' █ ', ' █ ', ' █ ', '   ', ' █ '],
            '?' => ['██ ', '  █', ' █ ', '   ', ' █ '],
            "'" => [' █ ', ' █ ', '   ', '   ', '   '],
            '"' => ['█ █', '█ █', '   ', '   ', '   '],
            ';' => ['   ', ' █ ', '   ', ' █ ', '█  '],
            '+' => ['   ', ' █ ', '███', ' █ ', '   '],
            '=' => ['   ', '███', '   ', '███', '   '],
            '/' => ['  █', '  █', ' █ ', '█  ', '█  '],
            '\\' => ['█  ', '█  ', ' █ ', '  █', '  █'],
            '(' => ['  █', ' █ ', ' █ ', ' █ ', '  █'],
            ')' => ['█  ', ' █ ', ' █ ', ' █ ', '█  '],
            '[' => ['██ ', '█  ', '█  ', '█  ', '██ '],
            ']' => [' ██', '  █', '  █', '  █', ' ██'],
            '#' => ['█ █', '███', '█ █', '███', '█ █'],
            '@' => [' █ ', '█ █', '███', '█  ', ' ██'],
            '&' => [' █ ', '█ █', ' █ ', '█ █', ' ██'],
            '%' => ['█ █', '  █', ' █ ', '█  ', '█ █'],
            ' ' => ['   ', '   ', '   ', '   ', '   '],
        ];

        // Wire punctuation is kept as authored ASCII line-art.
        $wire += [
            '.' => ['   ', '   ', '   ', '   ', '   ', ' _ '],
            ':' => ['   ', '   ', ' _ ', '   ', ' (_) ', '   '],
            ';' => ['   ', '   ', ' _ ', '   ', ' (_) ', '   '],
            '!' => ['   ', '   ', ' / ', ' / ', ' _ ', '   '],
            '?' => ['   ', '   ', '___', '   ', ' _ ', '   '],
            '-' => ['   ', '   ', '___', '   ', '   ', '   '],
            '"' => ['   ', '   ', ' / /', '   ', '   ', '   '],
            ' ' => ['     ', '     ', '     ', '     ', '     ', '     '],
        ];

        // Heavy punctuation is intentionally independent from the Compact set.
        foreach (['.' => [' ', ' ', ' ', ' ', '██', '██'], ':' => [' ', '██', ' ', '██', ' ', ' '], ';' => [' ', '██', ' ', '██', '██', ' '], '!' => ['██', '██', '██', ' ', '██', ' '], '?' => ['████', '   ██', '  ██', ' ', '  ██', ' '], '-' => ['     ', '     ', '█████', '     ', '     ', '     '], "'" => ['██', '██', ' ', ' ', ' ', ' '], '"' => ['██ ██', '██ ██', '     ', '     ', '     ', '     ']] as $char => $rows) {
            $heavy[$char] = $rows;
        }

        self::$glyphs = ['compact' => $compact, 'heavy' => $heavy, 'wire' => $wire];
        return self::$glyphs;
    }

    private static function splitBanner(string $art, string $characters): array
    {
        $lines = explode("\n", trim($art, "\n"));
        $width = max(array_map('strlen', $lines));
        $lines = array_map(static fn ($line) => str_pad($line, $width), $lines);
        $occupied = [];
        for ($column = 0; $column < $width; $column++) {
            $occupied[$column] = false;
            foreach ($lines as $line) {
                if (($line[$column] ?? ' ') !== ' ') {
                    $occupied[$column] = true;
                    break;
                }
            }
        }

        $segments = [];
        $start = null;
        for ($column = 0; $column <= $width; $column++) {
            $active = $column < $width && $occupied[$column];
            if ($active && $start === null) {
                $start = $column;
            } elseif (!$active && $start !== null) {
                $segment = [];
                foreach ($lines as $line) {
                    $segment[] = rtrim(substr($line, $start, $column - $start));
                }
                $segments[] = $segment;
                $start = null;
            }
        }

        $chars = preg_split('//u', $characters, -1, PREG_SPLIT_NO_EMPTY);
        $result = [];
        foreach ($chars as $index => $character) {
            if (!isset($segments[$index])) {
                continue;
            }
            $glyph = $segments[$index];
            $right = max(array_map('strlen', $glyph));
            $result[$character] = array_map(static fn ($row) => str_pad($row, $right), $glyph);
        }
        return $result;
    }

    private static function blockShadow(array $rows): array
    {
        $width = max(array_map('strlen', $rows));
        $grid = array_fill(0, count($rows) + 1, array_fill(0, $width + 1, ' '));
        foreach ($rows as $y => $row) {
            for ($x = 0; $x < strlen($row); $x++) {
                if ($row[$x] !== ' ') {
                    $grid[$y + 1][$x + 1] = '░';
                    $grid[$y][$x] = $row[$x];
                }
            }
        }
        return array_map(static fn ($row) => rtrim(implode('', $row)), $grid);
    }

    private static function borderShadow(array $rows): array
    {
        $width = max(array_map('strlen', $rows));
        $height = count($rows);
        $grid = array_fill(0, $height + 2, array_fill(0, $width + 2, ' '));
        foreach ($rows as $y => $row) {
            for ($x = 0; $x < strlen($row); $x++) {
                if ($row[$x] !== ' ') {
                    $grid[$y + 1][$x + 1] = $row[$x];
                    foreach ([[-1, 0], [1, 0], [0, -1], [0, 1]] as [$dy, $dx]) {
                        $sy = $y + 1 + $dy + 1;
                        $sx = $x + 1 + $dx + 1;
                        if ($sy >= 0 && $sy < $height + 2 && $sx >= 0 && $sx < $width + 2 && $grid[$sy][$sx] === ' ') {
                            $grid[$sy][$sx] = '┄';
                        }
                    }
                }
            }
        }
        return array_map(static fn ($row) => rtrim(implode('', $row)), $grid);
    }
}

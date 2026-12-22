<?php

namespace BlueFission\Cli\Output\Support;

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
████╔╝██║ ██║██╔═══╝  ╚═══██╗╚════██║╚════██║██╔═══██╗   ██╔╝ ██╔══██╗ ╚═══██║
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
╚═╝  ╚═══╝ ╚═════╝ ╚═╝      ╚══▀▀═╝ ╚═╝  ╚═╝╚══════╝   ╚═╝    ╚═════╝   ╚═══╝   ╚══╝╚══╝ ╚═╝  ╚═╝   ╚═╝   ╚══════╝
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
 / __ `/    / __ \   / ___// __  /     / _ \    / /_     / __ `/    / __ \    / /
/ /_/ /    / /_/ /  / /__ / /_/ /     /  __/   / __/    / /_/ /    / / / /   / /
\__,_/    /_.___/   \___/ \__,_/      \___/   /_/       \__, /    /_/ /_/   /_/
                                                       /____/
ART;

    private const WIRE_ALPHA_2 = <<<'ART'
       __    __        __
      (_)   / /__     / /     ____ ___      ____     ____       ____      ____ _    _____
     / /   / //_/    / /     / __ `__ \    / __ \   / __ \     / __ \    / __ `/   / ___/
    / /   / ,<      / /     / / / / / /   / / / /  / /_/ /    / /_/ /   / /_/ /   / /
 __/ /   /_/|_|    /_/     /_/ /_/ /_/   /_/ /_/   \____/    / .___/    \__, /   /_/
/___/                                                       /_/           /_/
ART;

    private const HEAVY_PUNCTUATION = <<<'ART'
         ██╗    ██╗    ██╗██████╗           ██╗   ██╗██╗
         ╚═╝    ╚═╝    ██║╚════██╗          ██║   ██║██║
                       ██║   ███╔╝███████╗  ╚═╝   ╚═╝╚═╝
   ██╗   ██╗    ██╗    ╚═╝   ╚═██╗╚══════╝
   ╚═╝   ██║    ╚═╝    ██╗    ███╔╝
        ██╔╝          ██╔╝    ╚══╝
ART;

    private const WIRE_PUNCTUATION = <<<'ART'
                        __     _____              __   __
                       / /    /__  /             / /  / /
         _      _     / /      / _/    ______   /_/  /_/ 
   _    (_)    (_)   /_/      /_/     /_____/            
  (_)    _     _     _        _                          
        (_)   /_/   (_)      (_)                         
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
    private static ?array $heavyShadowGlyphs = null;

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
                // Preserve the source artwork's border-character shadow only in
                // the opt-in variant, then add a second border around that art.
                $rows = self::borderShadow(self::$heavyShadowGlyphs[$lookup] ?? $rows);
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
        // Heavy's displaced shadow uses Unicode box-drawing characters;
        // the foreground letterforms use block characters. Remove only the
        // box-drawing range to recover the foreground without damaging details.
        $heavyArt = [self::HEAVY_DIGITS, self::HEAVY_ALPHA_1, self::HEAVY_ALPHA_2];
        $heavyCharacters = ['0123456789', 'ABCDEFGHIJKLM', 'NOPQRSTUVWXYZ'];
        $heavy = [];
        self::$heavyShadowGlyphs = [];
        foreach ($heavyArt as $index => $art) {
            self::$heavyShadowGlyphs += self::splitBanner($art, $heavyCharacters[$index]);
            $foreground = preg_replace('/[\\x{2500}-\\x{257F}]/u', ' ', $art) ?? $art;
            $heavy += self::splitBanner($foreground, $heavyCharacters[$index]);
        }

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

        self::$heavyShadowGlyphs += self::splitBanner(self::HEAVY_PUNCTUATION, ".;:!?-'\"");
        $heavyPunctuation = preg_replace('/[\\x{2500}-\\x{257F}]/u', ' ', self::HEAVY_PUNCTUATION) ?? self::HEAVY_PUNCTUATION;
        $heavy += self::splitBanner($heavyPunctuation, ".;:!?-'\"");

        // Wire punctuation is a separate authored ASCII banner.
        $wire += self::splitBanner(self::WIRE_PUNCTUATION, ".:;!?-\"");

        self::$glyphs = ['compact' => $compact, 'heavy' => $heavy, 'wire' => $wire];
        return self::$glyphs;
    }

    private static function splitBanner(string $art, string $characters): array
    {
        $sourceLines = explode("\n", trim($art, "\n"));
        $lines = [];
        foreach ($sourceLines as $line) {
            $chars = preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY);
            $lines[] = $chars === false ? str_split($line) : $chars;
        }

        $width = max(array_map('count', $lines));
        foreach ($lines as &$line) {
            $line = array_pad($line, $width, ' ');
        }
        unset($line);

        $characters = preg_split('//u', $characters, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $glyphCount = count($characters);
        if ($glyphCount === 0) {
            return [];
        }

        // A banner is not reliably separable by looking for completely blank
        // columns: adjacent glyphs can touch on one or more rows. Instead,
        // partition the full banner into the known number of glyphs, choosing
        // boundaries with the least visual material crossing them.
        $columnInk = [];
        $prefixInk = [0];
        for ($x = 0; $x < $width; $x++) {
            $ink = 0;
            foreach ($lines as $line) {
                if ($line[$x] !== ' ') {
                    $ink++;
                }
            }
            $columnInk[$x] = $ink;
            $prefixInk[] = $prefixInk[$x] + ($ink > 0 ? 1 : 0);
        }

        $infinity = PHP_INT_MAX;
        $cost = array_fill(0, $glyphCount + 1, array_fill(0, $width + 1, $infinity));
        $previous = array_fill(0, $glyphCount + 1, array_fill(0, $width + 1, null));
        $cost[0][0] = 0;

        for ($glyph = 1; $glyph <= $glyphCount; $glyph++) {
            for ($finish = 1; $finish <= $width; $finish++) {
                for ($start = $glyph - 1; $start < $finish; $start++) {
                    if ($cost[$glyph - 1][$start] === $infinity) {
                        continue;
                    }
                    // Every partition must contain at least one occupied column.
                    if ($prefixInk[$finish] === $prefixInk[$start]) {
                        continue;
                    }

                    $boundaryCost = 0;
                    if ($start > 0) {
                        $leftInk = $columnInk[$start - 1];
                        $rightInk = $columnInk[$start];
                        $boundaryCost = min($leftInk, $rightInk);
                    }

                    // Balance segment widths as a secondary signal. The
                    // source is proportional, so widths need not be identical,
                    // but this prevents multiple cuts clustering in one blank gap.
                    $widthPenalty = abs(($finish - $start) * $glyphCount - $width);
                    $candidate = $cost[$glyph - 1][$start]
                        + $boundaryCost * $glyphCount * 4
                        + $widthPenalty;
                    if ($candidate < $cost[$glyph][$finish]) {
                        $cost[$glyph][$finish] = $candidate;
                        $previous[$glyph][$finish] = $start;
                    }
                }
            }
        }

        if ($cost[$glyphCount][$width] === $infinity) {
            return [];
        }

        $bounds = [];
        $finish = $width;
        for ($glyph = $glyphCount; $glyph > 0; $glyph--) {
            $start = $previous[$glyph][$finish];
            if ($start === null) {
                return [];
            }
            $bounds[] = [$start, $finish];
            $finish = $start;
        }
        $bounds = array_reverse($bounds);

        $result = [];
        foreach ($characters as $index => $character) {
            [$start, $finish] = $bounds[$index];
            $firstInk = null;
            $lastInk = null;
            for ($x = $start; $x < $finish; $x++) {
                if ($columnInk[$x] > 0) {
                    $firstInk ??= $x;
                    $lastInk = $x;
                }
            }
            if ($firstInk === null || $lastInk === null) {
                continue;
            }

            $glyph = [];
            $glyphWidth = $lastInk - $firstInk + 1;
            foreach ($lines as $line) {
                $row = implode('', array_slice($line, $firstInk, $glyphWidth));
                $rowLength = preg_match_all('/./us', $row);
                $glyph[] = $row . str_repeat(' ', max(0, $glyphWidth - $rowLength));
            }
            $result[$character] = $glyph;
        }

        return $result;
    }

    private static function blockShadow(array $rows): array
    {
        $gridRows = [];
        foreach ($rows as $row) {
            $gridRows[] = preg_split('//u', $row, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        $width = max(array_map('count', $gridRows));
        $grid = array_fill(0, count($gridRows) + 1, array_fill(0, $width + 1, ' '));
        foreach ($gridRows as $y => $row) {
            foreach ($row as $x => $character) {
                if ($character !== ' ') {
                    $grid[$y + 1][$x + 1] = '░';
                    $grid[$y][$x] = $character;
                }
            }
        }
        return array_map(static fn ($row) => rtrim(implode('', $row)), $grid);
    }

    private static function borderShadow(array $rows): array
    {
        $gridRows = [];
        foreach ($rows as $row) {
            $gridRows[] = preg_split('//u', $row, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        $width = max(array_map('count', $gridRows));
        $height = count($gridRows);
        $grid = array_fill(0, $height + 2, array_fill(0, $width + 2, ' '));
        foreach ($gridRows as $y => $row) {
            foreach ($row as $x => $character) {
                if ($character === ' ') {
                    continue;
                }
                $grid[$y + 1][$x + 1] = $character;
                foreach ([[-1, 0], [1, 0], [0, -1], [0, 1]] as [$dy, $dx]) {
                    $sy = $y + 1 + $dy + 1;
                    $sx = $x + 1 + $dx + 1;
                    if ($sy >= 0 && $sy < $height + 2 && $sx >= 0 && $sx < $width + 2 && $grid[$sy][$sx] === ' ') {
                        $grid[$sy][$sx] = '┄';
                    }
                }
            }
        }
        return array_map(static fn ($row) => rtrim(implode('', $row)), $grid);
    }
}

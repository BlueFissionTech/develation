<?php

namespace BlueFission\Cli\Util\Support;

use BlueFission\Str;

final class BlockAlphaNum
{
    use UsesCharsets;

    private const BLOCK = "\u{2588}";
    private const ASCII_BLOCK = '#';
    private const SHADOW = "\u{2591}";
    private const ASCII_SHADOW = '.';

    /**
     * Compact glyphs are authored as five rows of three binary cells.
     * Larger styles are derived from this stable source grid.
     */
    private const COMPACT = [
        ' ' => ['000', '000', '000', '000', '000'],

        'A' => ['010', '101', '111', '101', '101'],
        'B' => ['110', '101', '110', '101', '110'],
        'C' => ['011', '100', '100', '100', '011'],
        'D' => ['110', '101', '101', '101', '110'],
        'E' => ['111', '100', '110', '100', '111'],
        'F' => ['111', '100', '110', '100', '100'],
        'G' => ['011', '100', '101', '101', '011'],
        'H' => ['101', '101', '111', '101', '101'],
        'I' => ['111', '010', '010', '010', '111'],
        'J' => ['001', '001', '001', '101', '010'],
        'K' => ['101', '101', '110', '101', '101'],
        'L' => ['100', '100', '100', '100', '111'],
        'M' => ['101', '111', '111', '101', '101'],
        'N' => ['101', '111', '111', '111', '101'],
        'O' => ['010', '101', '101', '101', '010'],
        'P' => ['110', '101', '110', '100', '100'],
        'Q' => ['010', '101', '101', '111', '011'],
        'R' => ['110', '101', '110', '101', '101'],
        'S' => ['011', '100', '010', '001', '110'],
        'T' => ['111', '010', '010', '010', '010'],
        'U' => ['101', '101', '101', '101', '111'],
        'V' => ['101', '101', '101', '101', '010'],
        'W' => ['101', '101', '111', '111', '101'],
        'X' => ['101', '101', '010', '101', '101'],
        'Y' => ['101', '101', '010', '010', '010'],
        'Z' => ['111', '001', '010', '100', '111'],

        '0' => ['111', '101', '101', '101', '111'],
        '1' => ['010', '110', '010', '010', '111'],
        '2' => ['110', '001', '010', '100', '111'],
        '3' => ['110', '001', '010', '001', '110'],
        '4' => ['101', '101', '111', '001', '001'],
        '5' => ['111', '100', '110', '001', '110'],
        '6' => ['011', '100', '110', '101', '010'],
        '7' => ['111', '001', '010', '010', '010'],
        '8' => ['010', '101', '010', '101', '010'],
        '9' => ['010', '101', '011', '001', '110'],

        '.' => ['000', '000', '000', '000', '010'],
        ',' => ['000', '000', '000', '010', '100'],
        '-' => ['000', '000', '111', '000', '000'],
        ':' => ['000', '010', '000', '010', '000'],
        '!' => ['010', '010', '010', '000', '010'],
        '?' => ['110', '001', '010', '000', '010'],
        "'" => ['010', '010', '000', '000', '000'],
        '"' => ['101', '101', '000', '000', '000'],
        ';' => ['000', '010', '000', '010', '100'],
        '+' => ['000', '010', '111', '010', '000'],
        '=' => ['000', '111', '000', '111', '000'],
        '/' => ['001', '001', '010', '100', '100'],
        '\\' => ['100', '100', '010', '001', '001'],
        '(' => ['001', '010', '010', '010', '001'],
        ')' => ['100', '010', '010', '010', '100'],
        '[' => ['110', '100', '100', '100', '110'],
        ']' => ['011', '001', '001', '001', '011'],
        '#' => ['101', '111', '101', '111', '101'],
        '@' => ['010', '101', '111', '100', '011'],
        '&' => ['010', '101', '010', '101', '011'],
        '%' => ['101', '001', '010', '100', '101'],
    ];

    private const FONTS = [
        'compact' => [
            'height' => 5,
            'cell_width' => 3,
            'spacing' => 1,
            'description' => 'Compact geometric lettering; the original 3-by-5 grid.',
        ],
        'solid' => [
            'height' => 7,
            'cell_width' => 5,
            'spacing' => 1,
            'description' => 'Larger filled lettering derived from the compact glyph grid.',
        ],
        'outline' => [
            'height' => 7,
            'cell_width' => 5,
            'spacing' => 1,
            'description' => 'Hollow, architectural lettering derived from the compact glyph grid.',
        ],
        'shadow' => [
            'height' => 8,
            'cell_width' => 6,
            'spacing' => 1,
            'description' => 'Filled lettering with a lower-right dimensional shadow.',
        ],
    ];

    public static function fonts(): array
    {
        return self::FONTS;
    }

    /**
     * Return Unicode and ASCII rows for one character.
     */
    public static function glyph(string $character, string $font = 'compact'): ?array
    {
        $font = Str::lower($font);

        if (!isset(self::FONTS[$font])) {
            throw new \InvalidArgumentException("Unknown block font: {$font}");
        }

        $character = Str::upper($character);

        if (strlen($character) !== 1 || !isset(self::COMPACT[$character])) {
            return null;
        }

        $pattern = self::COMPACT[$character];

        if ($font !== 'compact') {
            $pattern = self::expandPattern($pattern);
        }

        if ($font === 'outline') {
            $pattern = self::outlinePattern($pattern);
        }

        if ($font === 'shadow') {
            return [
                'unicode' => self::renderShadow($pattern, self::BLOCK, self::SHADOW),
                'ascii' => self::renderShadow($pattern, self::ASCII_BLOCK, self::ASCII_SHADOW),
            ];
        }

        return [
            'unicode' => self::renderPattern($pattern, self::BLOCK),
            'ascii' => self::renderPattern($pattern, self::ASCII_BLOCK),
        ];
    }

    public static function characters(string $font = 'compact'): array
    {
        $font = Str::lower($font);

        if (!isset(self::FONTS[$font])) {
            throw new \InvalidArgumentException("Unknown block font: {$font}");
        }

        $characters = [];

        foreach (array_keys(self::COMPACT) as $character) {
            $characters[$character] = self::glyph($character, $font);
        }

        return $characters;
    }

    public static function supports(string $character, string $font = 'compact'): bool
    {
        return self::glyph($character, $font) !== null;
    }

    /**
     * Expand a 3-by-5 source glyph to a 5-by-7 display grid.
     * Nearest-neighbor expansion preserves the original glyph vocabulary.
     */
    private static function expandPattern(array $pattern): array
    {
        $rowMap = [0, 0, 1, 2, 2, 3, 4];
        $columnMap = [0, 0, 1, 2, 2];
        $expanded = [];

        foreach ($rowMap as $sourceRow) {
            $row = '';

            foreach ($columnMap as $sourceColumn) {
                $row .= $pattern[$sourceRow][$sourceColumn];
            }

            $expanded[] = $row;
        }

        return $expanded;
    }

    /**
     * Keep only the perimeter of each expanded filled shape.
     */
    private static function outlinePattern(array $pattern): array
    {
        $height = count($pattern);
        $width = strlen($pattern[0]);
        $outlined = [];

        foreach ($pattern as $rowIndex => $row) {
            $result = '';

            for ($column = 0; $column < $width; $column++) {
                if ($row[$column] !== '1') {
                    $result .= '0';
                    continue;
                }

                $hasEmptyNeighbor = false;

                foreach ([[0, -1], [0, 1], [-1, 0], [1, 0]] as [$rowOffset, $columnOffset]) {
                    $neighborRow = $rowIndex + $rowOffset;
                    $neighborColumn = $column + $columnOffset;

                    if (
                        $neighborRow < 0
                        || $neighborRow >= $height
                        || $neighborColumn < 0
                        || $neighborColumn >= $width
                        || $pattern[$neighborRow][$neighborColumn] === '0'
                    ) {
                        $hasEmptyNeighbor = true;
                        break;
                    }
                }

                $result .= $hasEmptyNeighbor ? '1' : '0';
            }

            $outlined[] = $result;
        }

        return $outlined;
    }

    private static function renderPattern(array $pattern, string $block): array
    {
        return array_map(
            static fn (string $row): string => strtr($row, ['1' => $block, '0' => ' ']),
            $pattern
        );
    }

    /**
     * Render the foreground at the origin and its shadow one cell down/right.
     */
    private static function renderShadow(array $pattern, string $block, string $shadow): array
    {
        $height = count($pattern) + 1;
        $width = strlen($pattern[0]) + 1;
        $grid = array_fill(0, $height, array_fill(0, $width, ' '));

        foreach ($pattern as $rowIndex => $row) {
            for ($column = 0; $column < strlen($row); $column++) {
                if ($row[$column] === '1') {
                    $grid[$rowIndex + 1][$column + 1] = $shadow;
                }
            }
        }

        foreach ($pattern as $rowIndex => $row) {
            for ($column = 0; $column < strlen($row); $column++) {
                if ($row[$column] === '1') {
                    $grid[$rowIndex][$column] = $block;
                }
            }
        }

        return array_map(static fn (array $row): string => implode('', $row), $grid);
    }
}

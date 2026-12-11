<?php

namespace BlueFission\\Cli\\Util\\Support;

use BlueFission\\Str;

final class BlockAlphaNum
{
    use UsesCharsets;

    private const BLOCK = "\u{2588}";
    private const ASCII_BLOCK = '#';

    /**
     * Compact glyphs are authored as five rows of three binary cells.
     *
     * A "1" is a filled cell and a "0" is an empty cell. Keeping the
     * source representation independent of the terminal character set
     * lets us produce equivalent Unicode and ASCII glyphs.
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
        '\\\\' => ['100', '100', '010', '001', '001'],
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
            'description' => 'Compact geometric block lettering.',
        ],
    ];

    /**
     * Return metadata for the fonts currently implemented.
     */
    public static function fonts(): array
    {
        return self::FONTS;
    }

    /**
     * Return a glyph definition containing Unicode and ASCII rows.
     *
     * The character is normalized to uppercase. Unsupported characters
     * and unknown font names are deliberately treated differently:
     * unsupported characters return null; unknown fonts throw.
     */
    public static function glyph(string $character, string $font = 'compact'): ?array
    {
        $font = Str::lower($font);

        if (!isset(self::FONTS[$font])) {
            throw new \\InvalidArgumentException("Unknown block font: {$font}");
        }

        $character = Str::upper($character);

        if (strlen($character) !== 1 || !isset(self::COMPACT[$character])) {
            return null;
        }

        $pattern = self::COMPACT[$character];

        return [
            'unicode' => self::renderPattern($pattern, self::BLOCK),
            'ascii' => self::renderPattern($pattern, self::ASCII_BLOCK),
        ];
    }

    /**
     * Return all glyph definitions available in a font.
     */
    public static function characters(string $font = 'compact'): array
    {
        $font = Str::lower($font);

        if (!isset(self::FONTS[$font])) {
            throw new \\InvalidArgumentException("Unknown block font: {$font}");
        }

        $characters = [];

        foreach (array_keys(self::COMPACT) as $character) {
            $characters[$character] = self::glyph($character, $font);
        }

        return $characters;
    }

    /**
     * Determine whether a character has a glyph in the requested font.
     */
    public static function supports(string $character, string $font = 'compact'): bool
    {
        return self::glyph($character, $font) !== null;
    }

    /**
     * Convert a binary cell pattern into rows using the requested block.
     */
    private static function renderPattern(array $pattern, string $block): array
    {
        return array_map(
            static fn (string $row): string => strtr($row, ['1' => $block, '0' => ' ']),
            $pattern
        );
    }
}

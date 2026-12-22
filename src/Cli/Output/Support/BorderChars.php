<?php
namespace BlueFission\Cli\Output\Support;

use BlueFission\Str;

final class BorderChars
{
    use UsesCharsets;

    // Horizontal and vertical lines
    public const HORIZONTAL = "\u{2500}"; // ─
    public const VERTICAL   = "\u{2502}"; // │

    // Corners
    public const TOP_LEFT     = "\u{250C}"; // ┌
    public const TOP_RIGHT    = "\u{2510}"; // ┐
    public const BOTTOM_LEFT  = "\u{2514}"; // └
    public const BOTTOM_RIGHT = "\u{2518}"; // ┘

    // Top intersections
    public const TOP_T        = "\u{252C}"; // ┬

    // Middle intersections
    public const LEFT_T       = "\u{251C}"; // ├
    public const CROSS        = "\u{253C}"; // ┼
    public const RIGHT_T      = "\u{2524}"; // ┤

    // Bottom intersections
    public const BOTTOM_T     = "\u{2534}"; // ┴

    // ASCII alternatives
    public const HORIZONTAL_ASCII = '-';
    public const VERTICAL_ASCII   = '|';

    public const TOP_LEFT_ASCII     = '+';
    public const TOP_RIGHT_ASCII    = '+';
    public const BOTTOM_LEFT_ASCII  = '+';
    public const BOTTOM_RIGHT_ASCII = '+';

    public const TOP_T_ASCII    = '+';
    public const LEFT_T_ASCII   = '+';
    public const CROSS_ASCII    = '+';
    public const RIGHT_T_ASCII  = '+';
    public const BOTTOM_T_ASCII = '+';

    /**
     * Returns a border character by type.
     */
    public static function char(string $type): string
    {
        $type = Str::lower($type);

        $unicode = [
            'horizontal'  => self::HORIZONTAL,
            'vertical'    => self::VERTICAL,
            'top_left'    => self::TOP_LEFT,
            'top_right'   => self::TOP_RIGHT,
            'bottom_left' => self::BOTTOM_LEFT,
            'bottom_right'=> self::BOTTOM_RIGHT,
            'top'         => self::TOP_T,
            'top_t'       => self::TOP_T,
            'left'        => self::LEFT_T,
            'left_t'      => self::LEFT_T,
            'cross'       => self::CROSS,
            'right'       => self::RIGHT_T,
            'right_t'     => self::RIGHT_T,
            'bottom'      => self::BOTTOM_T,
            'bottom_t'    => self::BOTTOM_T,
        ];

        $ascii = [
            'horizontal'  => self::HORIZONTAL_ASCII,
            'vertical'    => self::VERTICAL_ASCII,
            'top_left'    => self::TOP_LEFT_ASCII,
            'top_right'   => self::TOP_RIGHT_ASCII,
            'bottom_left' => self::BOTTOM_LEFT_ASCII,
            'bottom_right'=> self::BOTTOM_RIGHT_ASCII,
            'top'         => self::TOP_T_ASCII,
            'top_t'       => self::TOP_T_ASCII,
            'left'        => self::LEFT_T_ASCII,
            'left_t'      => self::LEFT_T_ASCII,
            'cross'       => self::CROSS_ASCII,
            'right'       => self::RIGHT_T_ASCII,
            'right_t'     => self::RIGHT_T_ASCII,
            'bottom'      => self::BOTTOM_T_ASCII,
            'bottom_t'    => self::BOTTOM_T_ASCII,
        ];

        $characters = self::supportsUnicode() ? $unicode : $ascii;

        if (!isset($characters[$type])) {
            throw new \InvalidArgumentException(
                "Invalid border character type: {$type}"
            );
        }

        return $characters[$type];
    }

    /**
     * Resolve a character for a named border style.
     *
     * Styles apply to a complete border category (exterior or interior),
     * rather than individual edges or junctions.
     */
    public static function styled(string $type, string $style = 'light'): string
    {
        $type = Str::lower($type);
        $style = Str::lower($style);

        $types = [
            'horizontal', 'vertical', 'top_left', 'top_right',
            'bottom_left', 'bottom_right', 'top', 'left', 'cross',
            'right', 'bottom',
        ];

        if (!in_array($type, $types, true)) {
            throw new \InvalidArgumentException("Invalid border character type: {$type}");
        }

        if ($style === 'none') {
            return '';
        }

        $styles = [
            'heavy' => [
                'horizontal' => '━', 'vertical' => '┃',
                'top_left' => '┏', 'top_right' => '┓',
                'bottom_left' => '┗', 'bottom_right' => '┛',
                'top' => '┳', 'left' => '┣', 'cross' => '╋',
                'right' => '┫', 'bottom' => '┻',
            ],
            'double' => [
                'horizontal' => '═', 'vertical' => '║',
                'top_left' => '╔', 'top_right' => '╗',
                'bottom_left' => '╚', 'bottom_right' => '╝',
                'top' => '╦', 'left' => '╠', 'cross' => '╬',
                'right' => '╣', 'bottom' => '╩',
            ],
            'rounded' => [
                'horizontal' => '─', 'vertical' => '│',
                'top_left' => '╭', 'top_right' => '╮',
                'bottom_left' => '╰', 'bottom_right' => '╯',
                'top' => '┬', 'left' => '├', 'cross' => '┼',
                'right' => '┤', 'bottom' => '┴',
            ],
            'dashed' => [
                'horizontal' => '┄', 'vertical' => '┆',
                'top_left' => '┌', 'top_right' => '┐',
                'bottom_left' => '└', 'bottom_right' => '┘',
                'top' => '┬', 'left' => '├', 'cross' => '┼',
                'right' => '┤', 'bottom' => '┴',
            ],
        ];

        if (!isset($styles[$style]) && $style !== 'light') {
            throw new \InvalidArgumentException("Invalid border style: {$style}");
        }

        if ($style === 'light' || !self::supportsUnicode()) {
            return self::char($type);
        }

        return $styles[$style][$type];
    }

    /**
     * Resolve the connected double-line glyphs used by an outlined shadow.
     */
    public static function shadow(string $type): string
    {
        $types = [
            'cap' => 'top_right',
            'vertical' => 'vertical',
            'left' => 'bottom_left',
            'horizontal' => 'horizontal',
            'corner' => 'bottom_right',
        ];

        if (!isset($types[$type])) {
            throw new \InvalidArgumentException("Invalid shadow border character type: {$type}");
        }

        return self::styled($types[$type], 'double');
    }

    /**
     * Returns the complete character set.
     */
    public static function all(): array
    {
        $types = [
            'horizontal',
            'vertical',
            'top_left',
            'top_right',
            'bottom_left',
            'bottom_right',
            'top',
            'left',
            'cross',
            'right',
            'bottom',
        ];

        $characters = [];

        foreach ($types as $type) {
            $characters[$type] = self::char($type);
        }

        return $characters;
    }
}

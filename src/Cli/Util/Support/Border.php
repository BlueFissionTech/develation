<?php

namespace BlueFission\Cli\Util\Support;

use BlueFission\Arr;
use BlueFission\Str;
use BlueFission\Num;
use BlueFission\Cli\Util\Support\Ansi;
use BlueFission\Cli\Util\Support\TerminalText;

/**
 * Renders reusable terminal borders independently of content layout.
 */
final class Border
{
    protected array $colors = [];

    public function __construct(array|string $colors = [])
    {
        if (Str::is($colors)) {
            $colors = [
                'horizontal' => $colors,
                'vertical' => $colors,
                'corners' => $colors,
                'intersections' => $colors,
            ];
        }

        $this->colors = $colors;
    }

    /**
     * Render a horizontal boundary around one or more content segments.
     *
     * Segment widths exclude horizontal padding and border characters.
     * The title is placed into the top edge without changing segment widths.
     */
    public function horizontal(
        array $widths,
        int $padding = 1,
        string $position = 'middle',
        string $exteriorStyle = 'light',
        string $interiorStyle = 'light',
        string $title = '',
        mixed $titleColor = null,
        int $extraWidth = 0,
        string $titleSuffix = '',
        mixed $titleSuffixColor = null
    ): string {
        if (!$widths) {
            return '';
        }

        if (!Arr::has(['top', 'middle', 'bottom'], $position, true)) {
            throw new \InvalidArgumentException("Invalid border position: {$position}");
        }

        $padding = Num::max(0, $padding);
        $horizontalStyle = $position === 'middle' ? $interiorStyle : $exteriorStyle;

        $leftType = match ($position) {
            'top' => 'top_left',
            'bottom' => 'bottom_left',
            default => 'left',
        };
        $rightType = match ($position) {
            'top' => 'top_right',
            'bottom' => 'bottom_right',
            default => 'right',
        };

        $left = Arr::has(['top', 'bottom'], $position, true)
            ? BorderChars::styled($leftType, $exteriorStyle)
            : $this->junction('left', $interiorStyle, $exteriorStyle);
        $right = Arr::has(['top', 'bottom'], $position, true)
            ? BorderChars::styled($rightType, $exteriorStyle)
            : $this->junction('right', $interiorStyle, $exteriorStyle);

        $glyphs = [];
        $types = [];
        foreach ($widths as $index => $width) {
            $segmentWidth = Num::max(0, (int)$width) + ($padding * 2);
            for ($i = 0; $i < $segmentWidth; $i++) {
                $glyphs[] = BorderChars::styled('horizontal', $horizontalStyle);
                $types[] = 'horizontal';
            }

            if ($index < Arr::size($widths) - 1) {
                $junctionType = match ($position) {
                    'top' => 'top',
                    'bottom' => 'bottom',
                    default => 'cross',
                };
                $glyphs[] = $this->junction($junctionType, $horizontalStyle, $interiorStyle);
                $types[] = 'intersections';
            }
        }

        for ($i = 0; $i < Num::max(0, $extraWidth); $i++) {
            $glyphs[] = BorderChars::styled('horizontal', $horizontalStyle);
            $types[] = 'horizontal';
        }

        if (($title !== '' || $titleSuffix !== '')
            && Arr::has(['top', 'bottom'], $position, true)
            && $glyphs
            && $exteriorStyle !== 'none'
        ) {
            $available = Arr::size($glyphs);
            $titlePrefixWidth = $title === '' ? 1 : 5;
            $suffixCapacity = Num::max(
                0,
                $available - $titlePrefixWidth - 1
            );
            if (TerminalText::visibleWidth($titleSuffix) > $suffixCapacity) {
                if (
                    $suffixCapacity >= 3
                    && str_starts_with($titleSuffix, ' [')
                    && str_ends_with($titleSuffix, ']')
                ) {
                    $statusCapacity = $suffixCapacity - 3;
                    $statusText = substr($titleSuffix, 2, -1);
                    $titleSuffix = ' ['
                        . TerminalText::truncate($statusText, $statusCapacity, '')
                        . ']';
                } else {
                    $titleSuffix = TerminalText::truncate(
                        $titleSuffix,
                        $suffixCapacity,
                        ''
                    );
                }
            }
            $suffixWidth = TerminalText::visibleWidth($titleSuffix);

            // Keep the title at the left and reserve the suffix at the right.
            // One horizontal glyph remains between the suffix and right corner.
            $titleCapacity = Num::max(
                0,
                $available - $titlePrefixWidth - $suffixWidth - ($titleSuffix !== '' ? 1 : 0)
            );
            if (TerminalText::visibleWidth($title) > $titleCapacity) {
                $title = TerminalText::truncate($title, $titleCapacity, '');
            }

            $titleWidth = $titlePrefixWidth + TerminalText::visibleWidth($title);
            $prefix = $this->colorize($left, $this->color('corners'));
            $prefix .= $this->colorize(
                BorderChars::styled('horizontal', $horizontalStyle),
                $this->color('horizontal')
            );
            if ($title !== '') {
                $prefix .= $this->colorize('[', $this->color('corners'));
                $prefix .= $this->colorizeTitle(' ' . $title . ' ', $titleColor);
                $prefix .= $this->colorize(']', $this->color('corners'));
            }

            if ($titleSuffix === '') {
                $remainingGlyphs = Arr::slice($glyphs, $titleWidth);
                $remainingTypes = Arr::slice($types, $titleWidth);

                return $prefix
                    . $this->colorGlyphs($remainingGlyphs, $remainingTypes)
                    . $this->colorize($right, $this->color('corners'));
            }

            $suffixStart = Num::max(
                $titleWidth,
                $available - $suffixWidth - 1
            );
            $middleGlyphs = Arr::slice($glyphs, $titleWidth, $suffixStart - $titleWidth);
            $middleTypes = Arr::slice($types, $titleWidth, $suffixStart - $titleWidth);
            $trailingGlyphs = Arr::slice($glyphs, $suffixStart + $suffixWidth);
            $trailingTypes = Arr::slice($types, $suffixStart + $suffixWidth);

            if (
                $titleSuffixColor !== null
                && str_starts_with($titleSuffix, ' [')
                && str_ends_with($titleSuffix, ']')
            ) {
                // The leading space is already included in titleSuffixWidth;
                // color it here rather than adding an extra unreserved space.
                $suffix = $this->colorize(' ', $this->color('corners'))
                    . $this->colorize('[', $this->color('corners'))
                    . $this->colorizeTitle(
                        substr($titleSuffix, 2, -1),
                        $titleSuffixColor
                    )
                    . $this->colorize(']', $this->color('corners'));
            } else {
                $suffix = $titleSuffixColor === null
                    ? $this->colorize($titleSuffix, $this->color('corners'))
                    : $this->colorizeTitle($titleSuffix, $titleSuffixColor);
            }

            return $prefix
                . $this->colorGlyphs($middleGlyphs, $middleTypes)
                . $suffix
                . $this->colorGlyphs($trailingGlyphs, $trailingTypes)
                . $this->colorize($right, $this->color('corners'));
        }

        return $this->colorize($left, $this->color('corners'))
            . $this->colorGlyphs($glyphs, $types)
            . $this->colorize($right, $this->color('corners'));
    }

    /**
     * Return a vertical edge character, with the configured vertical color.
     */
    public function vertical(string $style = 'light'): string
    {
        return $this->colorize(
            BorderChars::styled('vertical', $style),
            $this->color('vertical')
        );
    }

    protected function junction(
        string $type,
        string $horizontalStyle,
        string $verticalStyle
    ): string {
        if ($horizontalStyle === $verticalStyle) {
            return BorderChars::styled($type, $horizontalStyle);
        }

        if ($horizontalStyle === 'none' || $verticalStyle === 'none') {
            return '';
        }

        // Unicode mixed-weight junctions for the common light/double pairing.
        $mixed = [
            'double:light' => [
                'top' => '╤', 'bottom' => '╧', 'left' => '╞',
                'right' => '╡', 'cross' => '╪',
            ],
            'light:double' => [
                'top' => '╥', 'bottom' => '╨', 'left' => '╟',
                'right' => '╢', 'cross' => '╫',
            ],
            'heavy:light' => [
                'top' => '┯', 'bottom' => '┷', 'left' => '┝',
                'right' => '┥', 'cross' => '┿',
            ],
            'light:heavy' => [
                'top' => '┰', 'bottom' => '┸', 'left' => '┠',
                'right' => '┨', 'cross' => '╂',
            ],
        ];

        $key = $horizontalStyle . ':' . $verticalStyle;
        if (BorderChars::supportsUnicode() && isset($mixed[$key][$type])) {
            return $mixed[$key][$type];
        }

        // For uncommon mixed styles, prefer a valid horizontal-style junction.
        return BorderChars::styled($type, $horizontalStyle);
    }

    protected function colorGlyphs(array $glyphs, array $types): string
    {
        $output = '';
        $run = '';
        $activeComponent = null;

        foreach ($glyphs as $index => $glyph) {
            $component = $types[$index] ?? 'horizontal';

            if ($activeComponent !== null && $component !== $activeComponent) {
                $output .= $this->colorize($run, $this->color($activeComponent));
                $run = '';
            }

            $activeComponent = $component;
            $run .= $glyph;
        }

        if ($activeComponent !== null) {
            $output .= $this->colorize($run, $this->color($activeComponent));
        }

        return $output;
    }

    protected function color(string $component): mixed
    {
        return $this->colors[$component] ?? null;
    }

    protected function colorize(string $text, mixed $setting): string
    {
        if ($text === '' || $setting === null) {
            return $text;
        }

        if (Arr::is($setting)) {
            $color = $setting['color'] ?? null;
            $styles = $setting['styles'] ?? [];

            return Ansi::colorize(
                $text,
                Str::is($color) ? $color : null,
                Arr::is($styles) ? $styles : []
            );
        }

        return Ansi::colorize($text, Str::is($setting) ? $setting : null);
    }

    /**
     * Apply the configured title color only to unformatted text runs.
     * Embedded CSI/OSC controls remain in place and take precedence.
     */
    protected function colorizeTitle(string $title, mixed $setting): string
    {
        if ($setting === null || $title === '') {
            return $title;
        }

        preg_match_all(
            '#\e\[[0-?]*[ -/]*[@-~]|\e\].*?(?:\a|\e\\\\)|[^\e]+#s',
            $title,
            $matches
        );

        $output = '';
        foreach ($matches[0] ?? [] as $token) {
            if (Str::startsWith($token, "\033")) {
                $output .= $token;
            } else {
                $output .= $this->colorize($token, $setting);
            }
        }

        return $output;
    }
}
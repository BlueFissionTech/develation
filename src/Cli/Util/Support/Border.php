<?php

namespace BlueFission\Cli\Util\Support;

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
        if (is_string($colors)) {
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
        int $extraWidth = 0
    ): string {
        if (!$widths) {
            return '';
        }

        if (!in_array($position, ['top', 'middle', 'bottom'], true)) {
            throw new \InvalidArgumentException("Invalid border position: {$position}");
        }

        $padding = max(0, $padding);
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

        $left = in_array($position, ['top', 'bottom'], true)
            ? BorderChars::styled($leftType, $exteriorStyle)
            : $this->junction('left', $interiorStyle, $exteriorStyle);
        $right = in_array($position, ['top', 'bottom'], true)
            ? BorderChars::styled($rightType, $exteriorStyle)
            : $this->junction('right', $interiorStyle, $exteriorStyle);

        $glyphs = [];
        $types = [];
        foreach ($widths as $index => $width) {
            $segmentWidth = max(0, (int)$width) + ($padding * 2);
            for ($i = 0; $i < $segmentWidth; $i++) {
                $glyphs[] = BorderChars::styled('horizontal', $horizontalStyle);
                $types[] = 'horizontal';
            }

            if ($index < count($widths) - 1) {
                $junctionType = match ($position) {
                    'top' => 'top',
                    'bottom' => 'bottom',
                    default => 'cross',
                };
                $glyphs[] = $this->junction($junctionType, $horizontalStyle, $interiorStyle);
                $types[] = 'intersections';
            }
        }

        for ($i = 0; $i < max(0, $extraWidth); $i++) {
            $glyphs[] = BorderChars::styled('horizontal', $horizontalStyle);
            $types[] = 'horizontal';
        }

        if ($title !== '' && $position === 'top' && $glyphs && $exteriorStyle !== 'none') {
            $available = count($glyphs);
            $titleCapacity = max(0, $available - 5);
            if (TerminalText::visibleWidth($title) > $titleCapacity) {
                $title = TerminalText::truncate($title, $titleCapacity, '');
            }
            $titleWidth = 5 + TerminalText::visibleWidth($title);

            // The title overlays the top rule; its label remains inside the border.
            for ($i = 0; $i < $titleWidth && $i < $available; $i++) {
                $glyphs[$i] = ' ';
                $types[$i] = 'horizontal';
            }

            $prefix = $this->colorize($left, $this->color('corners'));
            $prefix .= $this->colorize(BorderChars::styled('horizontal', $horizontalStyle), $this->color('horizontal'));
            $prefix .= $this->colorize('[', $this->color('corners'));
            $prefix .= $this->colorizeTitle(' ' . $title . ' ', $titleColor);
            $prefix .= $this->colorize(']', $this->color('corners'));
            $remainingGlyphs = array_slice($glyphs, $titleWidth);
            $remainingTypes = array_slice($types, $titleWidth);

            return $prefix
                . $this->colorGlyphs($remainingGlyphs, $remainingTypes)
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

        if (is_array($setting)) {
            $color = $setting['color'] ?? null;
            $styles = $setting['styles'] ?? [];

            return Ansi::colorize(
                $text,
                is_string($color) ? $color : null,
                is_array($styles) ? $styles : []
            );
        }

        return Ansi::colorize($text, is_string($setting) ? $setting : null);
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
            if (str_starts_with($token, "\033")) {
                $output .= $token;
            } else {
                $output .= $this->colorize($token, $setting);
            }
        }

        return $output;
    }
}

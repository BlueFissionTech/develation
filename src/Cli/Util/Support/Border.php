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

    public function __construct(array $colors = [])
    {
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
        mixed $titleColor = null
    ): string {
        if (!$widths) {
            return '';
        }

        if (!in_array($position, ['top', 'middle', 'bottom'], true)) {
            throw new \InvalidArgumentException("Invalid border position: {$position}");
        }

        $padding = max(0, $padding);
        $horizontalStyle = $position === 'middle' ? $interiorStyle : $exteriorStyle;
        $verticalStyle = $position === 'middle' ? $exteriorStyle : $interiorStyle;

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

        $left = BorderChars::styled($leftType, $exteriorStyle);
        $right = BorderChars::styled($rightType, $exteriorStyle);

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

        if ($title !== '' && $position === 'top' && $glyphs) {
            $titleText = '[' . ' ' . $title . ' ' . ']';
            $titleWidth = TerminalText::visibleWidth($titleText);
            $available = count($glyphs);

            if ($titleWidth > $available) {
                $titleText = TerminalText::truncate($titleText, $available, '');
                $titleWidth = TerminalText::visibleWidth($titleText);
            }

            // The title overlays the top rule; it never changes content widths.
            for ($i = 0; $i < $titleWidth && $i < $available; $i++) {
                $glyphs[$i] = ' ';
                $types[$i] = 'horizontal';
            }

            $prefix = $this->colorize($left, $this->color('corners'));
            $prefix .= $this->colorizeTitle('[ ' . $title . ' ]', $titleColor);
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
    public function vertical(bool $exterior = true, string $style = 'light'): string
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
        foreach ($glyphs as $index => $glyph) {
            $component = $types[$index] ?? 'horizontal';
            $setting = $this->color($component);
            $output .= $this->colorize($glyph, $setting);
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
            return Ansi::colorize(
                $text,
                $setting['color'] ?? null,
                $setting['styles'] ?? []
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
            '~\e\[[0-?]*[ -/]*[@-~]|\e\].*?(?:\a|\e\\\\)|[^\e]+~s',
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

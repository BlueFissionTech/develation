<?php

namespace BlueFission\Cli\Output\Support;

use BlueFission\Str;
use BlueFission\Arr;

final class BlockChars
{
    use UsesCharsets;

    // Progress bar default characters
    public const FULL         = "\u{2588}"; // █
    public const DARK_SHADE   = "\u{2593}"; // ▓
    public const MEDIUM_SHADE = "\u{2592}"; // ▒
    public const LIGHT_SHADE  = "\u{2591}"; // ░
    public const UPPER_HALF   = "\u{2580}"; // ▀
    public const LOWER_HALF   = "\u{2584}"; // ▄

    // Battery meter bar default characters
    public const FILLED       = "\u{25B0}"; // ▰
    public const REMAINING    = "\u{25B1}"; // ▱
    public const BOUNDARY     = "\u{2571}"; // ╱

    public const COLLAPSED    = "\u{25BC}"; // ▼
    public const EXPANDED     = "\u{25B2}"; // ▲
    public const MENU_INDICATOR = "\u{25B8}"; // ▸

    // Selection controls
    public const CHECKBOX_CHECKED   = "\u{25FC}"; // ◼
    public const CHECKBOX_UNCHECKED = "\u{25FB}"; // ◻
    public const RADIO_SELECTED     = "\u{25C9}"; // ◉
    public const RADIO_UNSELECTED   = "\u{25EF}"; // ◯

    public const CHECKBOX_CHECKED_ASCII   = '[x]';
    public const CHECKBOX_UNCHECKED_ASCII = '[ ]';
    public const RADIO_SELECTED_ASCII     = '(x)';
    public const RADIO_UNSELECTED_ASCII   = '( )';

    // Quadrant blocks for spinners
    public const SPINNER = [
        "\u{2598}", // ▘
        "\u{259D}", // ▝
        "\u{2597}", // ▗
        "\u{2596}", // ▖
    ];

    // Alternative characters for environments that do not support unicode
    public const FULL_ASCII         = '#';
    public const DARK_SHADE_ASCII   = '>';
    public const MEDIUM_SHADE_ASCII = '=';
    public const LIGHT_SHADE_ASCII  = '-';
    public const UPPER_HALF_ASCII   = '^';
    public const LOWER_HALF_ASCII   = '_';

    // ASCII battery meter characters
    public const FILLED_ASCII       = '|';
    public const REMAINING_ASCII    = ' ';
    public const BOUNDARY_ASCII     = '/';

    public const COLLAPSED_ASCII    = 'v';
    public const EXPANDED_ASCII     = '^';
    public const MENU_INDICATOR_ASCII = '>';

    public const SPINNER_ASCII = ['|', '/', '-', '\\'];

    public static function char(string $type): string
    {
        if (!self::supportsUnicode()) {
            return match (Str::lower($type)) {
                'full' => self::FULL_ASCII,
                'dark', 'dark_shade' => self::DARK_SHADE_ASCII,
                'medium', 'medium_shade' => self::MEDIUM_SHADE_ASCII,
                'light', 'light_shade' => self::LIGHT_SHADE_ASCII,
                'upper', 'upper_half' => self::UPPER_HALF_ASCII,
                'lower', 'lower_half' => self::LOWER_HALF_ASCII,
                'filled', 'battery_filled' => self::FILLED_ASCII,
                'remaining', 'battery_remaining' => self::REMAINING_ASCII,
                'boundary', 'battery_boundary' => self::BOUNDARY_ASCII,
                'collapsed' => self::COLLAPSED_ASCII,
                'expanded' => self::EXPANDED_ASCII,
                default => throw new \InvalidArgumentException("Invalid block character type: $type"),
            };
        }

        return match (Str::lower($type)) {
            'full' => self::FULL,
            'dark', 'dark_shade' => self::DARK_SHADE,
            'medium', 'medium_shade' => self::MEDIUM_SHADE,
            'light', 'light_shade' => self::LIGHT_SHADE,
            'upper', 'upper_half' => self::UPPER_HALF,
            'lower', 'lower_half' => self::LOWER_HALF,
            'filled', 'battery_filled' => self::FILLED,
            'remaining', 'battery_remaining' => self::REMAINING,
            'boundary', 'battery_boundary' => self::BOUNDARY,
            'collapsed' => self::COLLAPSED,
            'expanded' => self::EXPANDED,
            default => throw new \InvalidArgumentException("Invalid block character type: $type"),
        };
    }

    public static function selection(string $type, bool $selected, ?bool $unicode = null): string
    {
        $unicode ??= self::supportsUnicode();
        $type = Str::lower($type);

        return match ($type) {
            'checkbox' => $unicode
                ? ($selected ? self::CHECKBOX_CHECKED : self::CHECKBOX_UNCHECKED)
                : ($selected ? self::CHECKBOX_CHECKED_ASCII : self::CHECKBOX_UNCHECKED_ASCII),
            'radio' => $unicode
                ? ($selected ? self::RADIO_SELECTED : self::RADIO_UNSELECTED)
                : ($selected ? self::RADIO_SELECTED_ASCII : self::RADIO_UNSELECTED_ASCII),
            default => throw new \InvalidArgumentException("Invalid selection character type: $type"),
        };
    }

    /**
     * Resolve a shadow texture glyph for the active terminal character set.
     *
     * Custom texture characters pass through unchanged. Known block shades
     * are translated to practical ASCII equivalents when Unicode is absent.
     */
    public static function shadowGlyph(string $glyph, ?bool $unicode = null): string
    {
        $unicode ??= self::supportsUnicode();

        if ($unicode) {
            return $glyph;
        }

        return match ($glyph) {
            self::FULL => self::FULL_ASCII,
            self::DARK_SHADE => self::DARK_SHADE_ASCII,
            self::MEDIUM_SHADE => self::MEDIUM_SHADE_ASCII,
            self::LIGHT_SHADE => self::LIGHT_SHADE_ASCII,
            default => $glyph,
        };
    }

    public static function menuIndicator(bool $selected = false, ?bool $unicode = null): string
    {
        if (!$selected) {
            return '';
        }

        $unicode ??= self::supportsUnicode();

        return ($unicode ? self::MENU_INDICATOR : self::MENU_INDICATOR_ASCII) . ' ';
    }

    public static function frames(): array
    {
        return self::supportsUnicode() ? self::SPINNER : self::SPINNER_ASCII;
    }

    public static function spinner(int $index): string
    {
        $frames = self::frames();
        return $frames[$index % Arr::size($frames)];
    }

    public static function battery(): array
    {
        return [
            'filled' => self::char('filled'),
            'remaining' => self::char('remaining'),
            'boundary' => self::char('boundary'),
        ];
    }
}

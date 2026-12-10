<?php

namespace BlueFission\Cli\Util\Support;

use BlueFission\Str;
use BlueFission\Arr;

final class BlockChars
{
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

    // Quadrant blocks for spinners
    public const SPINNER = [
        "\u{2598}", // ▘
        "\u{259D}", // ▝
        "\u{2596}", // ▖
        "\u{2597}", // ▗
    ];

    // Alternative characters for environments that do not support unicode
    public const FULL_ASCII         = "#";
    public const DARK_SHADE_ASCII   = ">";
    public const MEDIUM_SHADE_ASCII = "=";
    public const LIGHT_SHADE_ASCII  = "-";
    public const UPPER_HALF_ASCII   = "^";
    public const LOWER_HALF_ASCII   = "_";

    // Altenrative characters for ascii battery
    public const FILLED_ASCII       = "|";
    public const REMAINING_ASCII    = " ";
    public const BOUNDARY_ASCII     = "/";

    // Spinner characters for environments that do not support unicode
    public const SPINNER_ASCII = ['|', '/', '-', '\\'];

    /**
     * Makes sure the terminal supports unicode and if it doesnt, or is outputting to a log or ascii env
     * returns false. Nix and Windows support
     * 
     * @return bool if this terminal supports unicode characters or not
     */
    public static function supportsUnicode() :bool
    {
        // Check if the output is a terminal
        if (!function_exists('posix_isatty') || !posix_isatty(STDOUT)) {
            return false;
        }

        // Check if the terminal supports unicode
        $encoding = mb_internal_encoding();
        if ($encoding !== 'UTF-8') {
            return false;
        }

        return true;
    }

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

                default => throw new \InvalidArgumentException(
                    "Invalid block character type: $type"
                ),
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

            default => throw new \InvalidArgumentException(
                "Invalid block character type: $type"
            ),
        };
    }

    public static function frames(): array
    {
        if (!self::supportsUnicode()) {
            return self::SPINNER_ASCII;
        }

        return self::SPINNER;
    }

    public static function spinner(int $index): string
    {
        if (!self::supportsUnicode()) {
            return self::SPINNER_ASCII[$index % Arr::size(self::SPINNER_ASCII)];
        }

        return self::SPINNER[$index % Arr::size(self::SPINNER)];
    }

    /**
     * Returns the battery meter character set.
     */
    public static function battery(): array
    {
        return [
            'filled' => self::char('filled'),
            'remaining' => self::char('remaining'),
            'boundary' => self::char('boundary'),
        ];
    }
}
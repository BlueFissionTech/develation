<?php

final class BlockChars
{
    public const FULL         = "\u{2588}"; // █
    public const DARK_SHADE   = "\u{2593}"; // ▓
    public const MEDIUM_SHADE = "\u{2592}"; // ▒
    public const LIGHT_SHADE  = "\u{2591}"; // ░
    public const UPPER_HALF   = "\u{2580}"; // ▀
    public const LOWER_HALF   = "\u{2584}"; // ▄

    // Quadrant blocks for spinners
    public const SPINNER = [
        "\u{2598}", // ▘
        "\u{259D}", // ▝
        "\u{2596}", // ▖
        "\u{2597}", // ▗
    ];

    // Alternative characters for environments that do not support unicode
    public const FULL_ASCII         = "#";
    public const DARK_SHADE_ASCII   = "=";
    public const MEDIUM_SHADE_ASCII = "-";
    public const LIGHT_SHADE_ASCII  = " ";
    public const UPPER_HALF_ASCII   = "^";
    public const LOWER_HALF_ASCII   = "_";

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
            match ($type) {
                'full' => return self::FULL_ASCII,
                'dark', 'dark_shade' => return self::DARK_SHADE_ASCII,
                'medium', 'medium_shade' => return self::MEDIUM_SHADE_ASCII,
                'light', 'light_shade' => return self::LIGHT_SHADE_ASCII,
                'upper', 'upper_half' => return self::UPPER_HALF_ASCII,
                'lower,' 'lower_half' => return self::LOWER_HALF_ASCII,
                default => throw new InvalidArgumentException("Invalid block character type: $type"),
            };
        }

        match ($type) {
            'full' => return self::FULL,
            'dark', 'dark_shade' => return self::DARK_SHADE,
            'medium', 'medium_shade' => return self::MEDIUM_SHADE,
            'light', 'light_shade' => return self::LIGHT_SHADE,
            'upper', 'upper_half' => return self::UPPER_HALF,
            'lower,' 'lower_half' => return self::LOWER_HALF,
            default => throw new InvalidArgumentException("Invalid block character type: $type"),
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
            return self::SPINNER_ASCII[$index % count(self::SPINNER_ASCII)];
        }

        return self::SPINNER[$index % count(self::SPINNER)];
    }
}
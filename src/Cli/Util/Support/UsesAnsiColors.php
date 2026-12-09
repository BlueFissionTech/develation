<?php
namespace BlueFission\\Cli\\Util\\Support;

use BlueFission\\Cli\\Util\\Ansi;

/**
 * Applies semantic ANSI color settings shared by CLI utilities.
 */
trait UsesAnsiColors
{
    protected function colorizeComponent(
        string $text,
        mixed $setting = null,
        ?string $defaultColor = null,
        array $defaultStyles = []
    ): string {
        if ($setting === null) {
            $setting = $defaultColor;
        }

        if (is_array($setting)) {
            $color = $setting['color'] ?? null;
            $styles = $setting['styles'] ?? [];
        } else {
            $color = is_string($setting) ? $setting : null;
            $styles = [];
        }

        $styles = array_values(array_filter((array)$styles, 'is_string'));

        if ($color === null && !$styles) {
            $styles = $defaultStyles;
        }

        if ($color === null && !$styles) {
            return $text;
        }

        return Ansi::colorize($text, $color, $styles);
    }

    protected function colorSetting(string $component, ?string $default = null): mixed
    {
        $colors = $this->config('colors');
        return is_array($colors) && array_key_exists($component, $colors)
            ? $colors[$component]
            : $default;
    }
}

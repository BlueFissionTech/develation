<?php
namespace BlueFission\Cli\Util\Support;

use BlueFission\Cli\Util\Ansi;
use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\Str;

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

        if (Arr::is($setting)) {
            $color = $setting['color'] ?? null;
            $styles = $setting['styles'] ?? [];
        } else {
            $color = Str::is($setting) ? $setting : null;
            $styles = [];
        }

        $styles = Arr::make($styles)->filter('is_string')->values()->val();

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
            
        return Arr::make($colors)->get($component) ?? $default;   
    }
}

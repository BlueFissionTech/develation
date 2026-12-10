<?php
namespace BlueFission\Cli\Util\Support;

use BlueFission\Cli\Util\Support\Ansi;
use BlueFission\Arr;
use BlueFission\Str;

/**
 * Applies semantic ANSI color settings shared by CLI utilities.
 */
trait UsesAnsiColors
{
    /**
     * Snapshot the class defaults before user configuration is applied.
     */
    protected array $_defaultColors = [];

    protected function initializeAnsiColors(): void
    {
        $this->_defaultColors = Arr::is($this->_config['colors'] ?? null)
            ? $this->_config['colors']
            : [];
    }

    /**
     * Resolve active color settings over the class defaults.
     *
     * Nested arrays are merged so partial user overrides retain all
     * unspecified defaults, including per-section settings.
     */
    protected function colorConfiguration(): array
    {
        $configured = $this->_config['colors'] ?? [];

        return $this->mergeColorSettings(
            $this->_defaultColors,
            Arr::is($configured) ? $configured : []
        );
    }

    protected function mergeColorSettings(array $defaults, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            if (
                Arr::is($value)
                && $value !== []
                && Arr::is($defaults[$key] ?? null)
            ) {
                $defaults[$key] = $this->mergeColorSettings($defaults[$key], $value);
                continue;
            }

            $defaults[$key] = $value;
        }

        return $defaults;
    }

    protected function colorizeComponent(string $text, mixed $setting = null): string
    {
        if (Arr::is($setting)) {
            $color = $setting['color'] ?? null;
            $styles = $setting['styles'] ?? [];
        } else {
            $color = Str::is($setting) ? $setting : null;
            $styles = [];
        }

        if (!Arr::is($styles)) {
            $styles = [];
        }

        $styles = Arr::make($styles)->filter('is_string')->values()->val();

        if ($color === null && !$styles) {
            return $text;
        }

        return Ansi::colorize($text, $color, $styles);
    }

    protected function colorSetting(string $component): mixed
    {
        $colors = $this->colorConfiguration();

        return $colors[$component] ?? null;
    }
}

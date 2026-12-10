<?php
namespace BlueFission\\Cli\\Util\\Support;

use BlueFission\\Cli\\Util\\Ansi;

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
        $this->_defaultColors = is_array($this->_config['colors'] ?? null)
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
        $configured = $this->config('colors');

        return array_replace_recursive(
            $this->_defaultColors,
            is_array($configured) ? $configured : []
        );
    }

    protected function colorizeComponent(string $text, mixed $setting = null): string
    {
        if (is_array($setting)) {
            $color = $setting['color'] ?? null;
            $styles = $setting['styles'] ?? [];
        } else {
            $color = is_string($setting) ? $setting : null;
            $styles = [];
        }

        if (!is_array($styles)) {
            $styles = [];
        }

        $styles = array_values(array_filter($styles, 'is_string'));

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

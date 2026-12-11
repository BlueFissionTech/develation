<?php

namespace BlueFission\Cli\Util;

use BlueFission\Num;
use BlueFission\Obj;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Util\Support\Ansi;
use BlueFission\Cli\Util\Support\Border;
use BlueFission\Cli\Util\Support\TerminalText;
use BlueFission\Cli\Util\Support\UsesAnsiColors;

/**
 * Renders arbitrary multiline content inside a terminal border.
 *
 * Panel owns content layout; border geometry is delegated to Border.
 */
class Panel extends Obj implements IConfigurable
{
    use UsesAnsiColors, Configurable;

    use Configurable {
        Configurable::__construct as private __configConstruct;
    }

    protected $_config = [
        'title' => '',
        'width' => 0,
        'height' => 0,
        'padding' => 1,
        'align' => 'left',
        'status' => null,
        'footer' => null,
        'footerAlign' => 'left',
        'footerBorder' => null,
        'border' => ['exterior' => 'light', 'interior' => 'light'],
        'colors' => [
            'title' => 'white',
            'status' => ['styles' => ['dim']],
            'footer' => null,
            'border' => [
                'horizontal' => 'gray',
                'vertical' => 'gray',
                'corners' => 'gray',
                'intersections' => 'gray',
            ],
        ],
    ];

    protected $_content = [];

    public function __construct(mixed $content = null, ?array $config = null)
    {
        $this->__configConstruct();
        $this->initializeAnsiColors();
        parent::__construct();

        if ($config !== null) {
            $this->config($config);
        }

        if ($content !== null) {
            $this->content($content);
        }
    }

    /**
     * Get or set panel content.
     *
     * Strings are split into lines. Arrays are treated as line collections.
     * Objects may expose render() or __toString().
     */
    public function content(mixed $content = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_content;
        }

        $this->_content = $this->normalizeContent($content);

        return $this;
    }

    /**
     * Render the panel using optional per-render configuration overrides.
     */
    public function render(array $options = []): string
    {
        $config = array_replace_recursive($this->config(), $options);
        $lines = $this->_content;
        $footer = $this->optionalLines($config['footer'] ?? null);
        $status = $this->optionalText($config['status'] ?? null);
        $padding = (int)Num::max(0, (int)($config['padding'] ?? 1));
        $configuredWidth = (int)Num::max(0, (int)($config['width'] ?? 0));
        $configuredHeight = (int)Num::max(0, (int)($config['height'] ?? 0));

        $contentWidth = 0;
        foreach (array_merge($lines, $footer) as $line) {
            $contentWidth = (int)Num::max(
                $contentWidth,
                TerminalText::visibleWidth($line)
            );
        }

        if ($status !== null) {
            $contentWidth = (int)Num::max(
                $contentWidth,
                TerminalText::visibleWidth('[' . $status . ']')
            );
        }

        if ($configuredWidth > 0) {
            $contentWidth = max(0, $configuredWidth - 2 - ($padding * 2));
        }

        $contentWidth = (int)Num::max(0, $contentWidth);
        if ($configuredHeight > 0) {
            $lines = array_slice($lines, 0, $configuredHeight);
            while (count($lines) < $configuredHeight) {
                $lines[] = '';
            }
        }

        $alignment = (string)($config['align'] ?? 'left');
        $output = [];
        $dividerIndexes = [];
        $this->appendContentLines(
            $output,
            $lines,
            $contentWidth,
            $padding,
            $alignment
        );

        if ($footer) {
            $borderStyles = is_array($config['border'] ?? null)
                ? $config['border']
                : [];
            $exteriorStyle = (string)($borderStyles['exterior'] ?? 'light');
            $interiorStyle = (string)($borderStyles['interior'] ?? 'light');
            $footerBorderStyle = (string)(
                $config['footerBorder'] ?? $interiorStyle
            );

            $colors = is_array($config['colors']['border'] ?? null)
                ? $config['colors']['border']
                : [];
            $border = new Border($colors);
            $dividerIndexes[] = count($output);
            $output[] = $border->horizontal(
                [$contentWidth + ($padding * 2)],
                0,
                'middle',
                $exteriorStyle,
                $footerBorderStyle
            );

            $this->appendContentLines(
                $output,
                $footer,
                $contentWidth,
                $padding,
                (string)($config['footerAlign'] ?? 'left'),
                $config['colors']['footer'] ?? null
            );
        }

        if ($status !== null) {
            $statusText = '[' . $status . ']';
            $statusText = $this->colorizeText(
                $statusText,
                $config['colors']['status'] ?? ['styles' => ['dim']]
            );
            $output[] = str_repeat(' ', $padding)
                . TerminalText::pad(
                    TerminalText::visibleWidth($statusText) > $contentWidth
                        ? TerminalText::fit($statusText, $contentWidth)
                        : $statusText,
                    $contentWidth,
                    'right'
                )
                . str_repeat(' ', $padding);
        }

        $borderStyles = is_array($config['border'] ?? null)
            ? $config['border']
            : [];
        $exteriorStyle = (string)($borderStyles['exterior'] ?? 'light');
        $interiorStyle = (string)($borderStyles['interior'] ?? 'light');
        $colors = is_array($config['colors']['border'] ?? null)
            ? $config['colors']['border']
            : [];
        $border = new Border($colors);

        array_unshift(
            $output,
            $border->horizontal(
                [$contentWidth + ($padding * 2)],
                0,
                'top',
                $exteriorStyle,
                $interiorStyle,
                (string)($config['title'] ?? ''),
                $config['colors']['title'] ?? null
            )
        );
        $output[] = $border->horizontal(
            [$contentWidth + ($padding * 2)],
            0,
            'bottom',
            $exteriorStyle,
            $interiorStyle
        );

        // Wrap all body rows in the same vertical edges.
        $left = $border->vertical($exteriorStyle);
        $right = $border->vertical($exteriorStyle);
        for ($index = 1; $index < count($output) - 1; $index++) {
            if (in_array($index, $dividerIndexes, true)) {
                continue;
            }

            $output[$index] = $left . $output[$index] . $right;
        }

        return implode(PHP_EOL, $output);
    }

    /**
     * Append padded content rows, optionally applying a color setting.
     */
    protected function appendContentLines(
        array &$output,
        array $lines,
        int $width,
        int $padding,
        string $alignment,
        mixed $color = null
    ): void {
        foreach ($lines as $line) {
            $line = TerminalText::visibleWidth($line) > $width
                ? TerminalText::fit($line, $width)
                : TerminalText::pad($line, $width, $alignment);

            if ($color !== null) {
                $line = $this->colorizeText($line, $color);
            }

            $output[] = str_repeat(' ', $padding)
                . $line
                . str_repeat(' ', $padding);
        }
    }

    /**
     * Normalize an optional footer into lines; null and false disable it.
     */
    protected function optionalLines(mixed $content): array
    {
        if ($content === null || $content === false || $content === '') {
            return [];
        }

        return $this->normalizeContent($content);
    }

    /**
     * Normalize an optional status value to one line of text.
     */
    protected function optionalText(mixed $content): ?string
    {
        if ($content === null || $content === false || $content === '') {
            return null;
        }

        $lines = $this->normalizeContent($content);

        return implode(' ', $lines);
    }

    /**
     * Apply a configured foreground color/style to content.
     */
    protected function colorizeText(string $text, mixed $setting): string
    {
        if ($setting === null || $text === '') {
            return $text;
        }

        if (is_array($setting)) {
            return Ansi::colorize(
                $text,
                is_string($setting['color'] ?? null)
                    ? $setting['color']
                    : null,
                is_array($setting['styles'] ?? null)
                    ? $setting['styles']
                    : []
            );
        }

        return Ansi::colorize($text, is_string($setting) ? $setting : null);
    }

    protected function normalizeContent(mixed $content): array
    {
        if (is_object($content) && !($content instanceof \Traversable)) {
            if (method_exists($content, 'render')) {
                $content = $content->render();
            } elseif (method_exists($content, '__toString')) {
                $content = (string)$content;
            } else {
                throw new \InvalidArgumentException(
                    'Panel content objects must provide render() or __toString().'
                );
            }
        }

        if (is_string($content)) {
            return preg_split('/\r\n|\r|\n/', $content) ?: [''];
        }

        if (is_array($content) || $content instanceof \Traversable) {
            $lines = [];
            foreach ($content as $line) {
                if (is_object($line) && method_exists($line, 'render')) {
                    $line = $line->render();
                } elseif (is_object($line) && method_exists($line, '__toString')) {
                    $line = (string)$line;
                }

                if (!is_scalar($line) && $line !== null) {
                    throw new \InvalidArgumentException(
                        'Panel line content must be scalar or renderable.'
                    );
                }

                $line = (string)($line ?? '');
                $parts = preg_split('/\r\n|\r|\n/', $line) ?: [''];
                foreach ($parts as $part) {
                    $lines[] = $part;
                }
            }

            return $lines;
        }

        if (is_scalar($content) || $content === null) {
            return [(string)($content ?? '')];
        }

        throw new \InvalidArgumentException(
            'Panel content must be a string, scalar, array, Traversable, or renderable object.'
        );
    }
}

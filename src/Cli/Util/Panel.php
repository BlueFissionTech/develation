<?php

namespace BlueFission\Cli\Util;

use BlueFission\Num;
use BlueFission\Str;
use BlueFission\Arr;
use BlueFission\Obj;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Util\Support\Ansi;
use BlueFission\Cli\Util\Support\BlockChars;
use BlueFission\Cli\Util\Support\BorderChars;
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
        'collapsible' => false,
        'collapsed' => false,
        'width' => 0,
        'height' => 0,
        'padding' => 1,
        'align' => 'left',
        'status' => null,
        'scroll' => false,
        'scrollOffset' => 0,
        'shadow' => false,
        'shadowDepth' => 1,
        'footer' => null,
        'footerAlign' => 'left',
        'footerBorder' => null,
        'border' => ['exterior' => 'light', 'interior' => 'light'],
        'colors' => [
            'title' => 'white',
            'status' => ['styles' => ['dim']],
            'scroll' => ['styles' => ['dim']],
            'shadow' => ['styles' => ['dim']],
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
     * Get or set whether this panel is collapsed.
     */
    public function collapsed(?bool $value = null): mixed
    {
        if (func_num_args() === 0) {
            return (bool)($this->config()['collapsed'] ?? false);
        }

        $this->config(['collapsed' => $value]);

        return $this;
    }

    /**
     * Collapse the panel while retaining its title, footer, and status.
     */
    public function collapse(): static
    {
        $this->config([
            'collapsible' => true,
            'collapsed' => true,
        ]);

        return $this;
    }

    /**
     * Expand the panel and restore its content viewport.
     */
    public function expand(): static
    {
        $this->config(['collapsed' => false]);

        return $this;
    }

    /**
     * Toggle between collapsed and expanded states.
     */
    public function toggle(): static
    {
        return $this->collapsed() ? $this->expand() : $this->collapse();
    }

    /**
     * Render the panel using optional per-render configuration overrides.
     */
    public function render(array $options = []): string
    {
        $config = array_replace_recursive($this->config(), $options);
        $allLines = $this->_content;
        $isCollapsed = (bool)($config['collapsed'] ?? false);
        $isCollapsible = (bool)($config['collapsible'] ?? false);
        $footer = $this->optionalLines($config['footer'] ?? null);
        $status = $this->optionalText($config['status'] ?? null);
        $padding = (int)Num::max(0, (int)($config['padding'] ?? 1));
        $configuredWidth = (int)Num::max(0, (int)($config['width'] ?? 0));
        $configuredHeight = (int)Num::max(0, (int)($config['height'] ?? 0));

        $scrollMode = $config['scroll'] ?? false;
        if (!Arr::has([false, true, 'auto'], $scrollMode, true)) {
            throw new \InvalidArgumentException(
                'Panel scroll must be false, true, or "auto".'
            );
        }

        $totalLines = Arr::size($allLines);
        $hasOverflow = !$isCollapsed && $configuredHeight > 0 && $totalLines > $configuredHeight;
        $showScroll = !$isCollapsed && (
            $scrollMode === true
            || ($scrollMode === 'auto' && $hasOverflow)
        );
        $scrollOffset = $configuredHeight > 0
            ? Num::max(
                0,
                Num::min(
                    Num::max(0, $totalLines - $configuredHeight),
                    (int)($config['scrollOffset'] ?? 0)
                )
            )
            : 0;

        $contentLines = $isCollapsed
            ? []
            : ($configuredHeight > 0
                ? Arr::slice($allLines, $scrollOffset, $configuredHeight)
                : $allLines);

        if (!$isCollapsed && $configuredHeight > 0) {
            while (Arr::size($contentLines) < $configuredHeight) {
                $contentLines[] = '';
            }
        }

        $contentWidth = 0;
        foreach (array_merge($allLines, $footer) as $line) {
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

        $scrollWidth = $showScroll ? 1 : 0;
        if ($configuredWidth > 0) {
            $contentWidth = Num::max(
                0,
                $configuredWidth - 2 - ($padding * 2) - $scrollWidth
            );
        }

        $contentWidth = (int)Num::max(0, $contentWidth);
        $innerWidth = $contentWidth + $scrollWidth;
        $alignment = (string)($config['align'] ?? 'left');
        $output = [];
        $dividerIndexes = [];

        $scrollGlyphs = $this->scrollGlyphs(
            Arr::size($contentLines),
            $totalLines,
            $scrollOffset,
            $hasOverflow,
            $showScroll,
            $config['colors']['scroll'] ?? null
        );

        foreach ($contentLines as $index => $line) {
            $line = TerminalText::visibleWidth($line) > $contentWidth
                ? TerminalText::fit($line, $contentWidth)
                : TerminalText::pad($line, $contentWidth, $alignment);

            $output[] = Str::repeat(' ', $padding)
                . $line
                . ($showScroll ? ($scrollGlyphs[$index] ?? ' ') : '')
                . Str::repeat(' ', $padding);
        }

        if ($footer) {
            $borderStyles = Arr::is($config['border'] ?? null)
                ? $config['border']
                : [];
            $exteriorStyle = (string)($borderStyles['exterior'] ?? 'light');
            $interiorStyle = (string)($borderStyles['interior'] ?? 'light');
            $footerBorderStyle = (string)(
                $config['footerBorder'] ?? $interiorStyle
            );

            $colors = Arr::is($config['colors']['border'] ?? null)
                ? $config['colors']['border']
                : [];
            $border = new Border($colors);
            $dividerIndexes[] = Arr::size($output);
            $output[] = $border->horizontal(
                [$innerWidth + ($padding * 2)],
                0,
                'middle',
                $exteriorStyle,
                $footerBorderStyle
            );

            $this->appendContentLines(
                $output,
                $footer,
                $innerWidth,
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
            $output[] = Str::repeat(' ', $padding)
                . TerminalText::pad(
                    TerminalText::visibleWidth($statusText) > $innerWidth
                        ? TerminalText::fit($statusText, $innerWidth)
                        : $statusText,
                    $innerWidth,
                    'right'
                )
                . Str::repeat(' ', $padding);
        }

        $borderStyles = Arr::is($config['border'] ?? null)
            ? $config['border']
            : [];
        $exteriorStyle = (string)($borderStyles['exterior'] ?? 'light');
        $interiorStyle = (string)($borderStyles['interior'] ?? 'light');
        $colors = Arr::is($config['colors']['border'] ?? null)
            ? $config['colors']['border']
            : [];
        $border = new Border($colors);

        array_unshift(
            $output,
            $border->horizontal(
                [$innerWidth + ($padding * 2)],
                0,
                'top',
                $exteriorStyle,
                $interiorStyle,
                (string)($config['title'] ?? ''),
                $config['colors']['title'] ?? null,
                0,
                $isCollapsible
                    ? (BorderChars::supportsUnicode()
                        ? ' [' . ($isCollapsed ? '▼' : '▲') . ']'
                        : ' [' . ($isCollapsed ? 'v' : '^') . ']')
                    : ''
            )
        );
        $output[] = $border->horizontal(
            [$innerWidth + ($padding * 2)],
            0,
            'bottom',
            $exteriorStyle,
            $interiorStyle
        );

        // Wrap all body rows in the same vertical edges.
        $left = $border->vertical($exteriorStyle);
        $right = $border->vertical($exteriorStyle);
        for ($index = 1; $index < Arr::size($output) - 1; $index++) {
            if (Arr::has($dividerIndexes, $index, true)) {
                continue;
            }

            $output[$index] = $left . $output[$index] . $right;
        }

        $output = $this->applyShadow(
            $output,
            $config['shadow'] ?? false,
            $config['colors']['shadow'] ?? ['styles' => ['dim']],
            (int)($config['shadowDepth'] ?? 1)
        );

        return Arr::join($output, PHP_EOL);
    }

    /**
     * Render a textured drop shadow behind the panel.
     *
     * Texture whitespace is transparent. Occupied cells are converted to
     * block-shade glyphs, preserving the source texture's density while
     * avoiding the accidental display of fragments of its original lettering.
     * The texture repeats as necessary to cover the shadow footprint.
     */
    protected function applyShadow(
        array $lines,
        mixed $style,
        mixed $color = null,
        int $depth = 1
    ): array {
        if ($style === false || $style === null || $style === '' || $style === 'none') {
            return $lines;
        }

        $textures = [
            'active' => [
                ' ██████╗  ██╗██████╗ ██████╗ ██╗  ██╗███████╗ ██████╗ ███████╗ █████╗  █████╗ ',
                '██╔═████╗███║╚════██╗╚════██╗██║  ██║██╔════╝██╔════╝     ██╔╝██╔══██╗██╔══██╗',
                '██║██╔██║╚██║ █████╔╝ █████╔╝███████║███████╗███████╗     ██╔╝╚█████╔╝╚██████║',
                '████╔╝██║ ██║██╔═══╝  ═══██╗╚════██║╚════██║╚═══════╝   ██╔╝ ██╔══██╗   ═══╝',
                '╚██████╔╝ ██║███████╗██████╔╝     ██║███████║╚██████╔╝   ██║  ╚█████╔╝ █████╔╝',
                ' ╚═════╝  ╚═╝╚══════╝╚══════╝     ╚═╝╚══════╝ ╚═════╝    ╚═╝   ╚════╝  ╚════╝',
            ],
            'blocking' => [
                '██ ██  █████  ██     ██       █                ██ ██    █    ███    ██     ███      █',
                '██░██░ █████░ ██░    ██░      █░               ██░██░   █░   ███░   ██░    ███░     █░',
                '██░██░ ██░░░░ ██░    ██░    ██ ██              ██░██░ ██ ██  ██░██  ██░    ██░██    █░',
                '█████░ ███    ██░    ██░    ██░██░             █████░ ██░██░ ███ ░░ ██░    ██░██░   █░',
                '█████░ ███░   ██░    ██░    ██░██░             █████░ ██░██░ ███░   ██░    ██░██░   █░',
                '██░██░ ██░░   ██░    ██░    ██░██░   █         █████░ ██░██░ ██░██  ██░    ██░██░    ░',
                '██░██░ █████  █████  █████   ░█ ░░ ██ ░        ██░██░  ░█ ░░ ██░██░ █████  ███ ░░   █',
                ' ░░ ░░  ░░░░░  ░░░░░  ░░░░░    ░    ░░          ░░ ░░    ░    ░░ ░░  ░░░░░  ░░░      ░',
            ],
        ];

        if ($style === true) {
            $style = 'active';
        }

        if (is_string($style)) {
            if (!isset($textures[$style])) {
                throw new \\InvalidArgumentException(
                    'Panel shadow must be false, "active", "blocking", or a custom array of texture rows.'
                );
            }
            $texture = $textures[$style];
        } elseif (Arr::is($style)) {
            $texture = $style;
        } else {
            throw new \\InvalidArgumentException(
                'Panel shadow must be false, "active", "blocking", or a custom array of texture rows.'
            );
        }

        $texture = array_values(array_filter(
            $texture,
            static fn ($row) => is_string($row)
        ));
        if (!$texture) {
            throw new \\InvalidArgumentException('Panel shadow texture must contain at least one string row.');
        }

        $textureChars = [];
        foreach ($texture as $row) {
            $chars = preg_split('//u', $row, -1, PREG_SPLIT_NO_EMPTY);
            if ($chars === false) {
                throw new \\InvalidArgumentException('Panel shadow texture must be valid UTF-8.');
            }
            $textureChars[] = $chars;
        }

        $textureHeight = count($textureChars);
        $textureWidth = max(array_map('count', $textureChars));
        if ($textureWidth === 0) {
            throw new \\InvalidArgumentException('Panel shadow texture rows cannot all be empty.');
        }

        foreach ($textureChars as $index => $row) {
            $textureChars[$index] = array_pad($row, $textureWidth, ' ');
        }

        $depth = max(1, min(8, $depth));
        $panelWidth = max(array_map(
            static fn (string $line) => TerminalText::visibleWidth($line),
            $lines
        ));
        $panelHeight = count($lines);

        $sample = static function (int $x, int $y) use (
            $textureChars,
            $textureHeight,
            $textureWidth
        ): string {
            $source = $textureChars[$y % $textureHeight][$x % $textureWidth] ?? ' ';

            if ($source === ' ' || $source === "\\t") {
                return ' ';
            }

            if (!BlockChars::supportsUnicode()) {
                return match ($source) {
                    '░' => '-',
                    '▒' => '=',
                    '▓' => '>',
                    '█' => '#',
                    default => '#',
                };
            }

            return match ($source) {
                '░' => BlockChars::char('light'),
                '▒' => BlockChars::char('medium'),
                '▓' => BlockChars::char('dark'),
                '█' => BlockChars::char('full'),
                default => BlockChars::char('dark'),
            };
        };

        // The shadow is offset down and right. The original panel remains
        // untouched; only the uncovered right and bottom portions are drawn.
        foreach ($lines as $index => $line) {
            $shadow = '';
            for ($offsetX = 0; $offsetX < $depth; $offsetX++) {
                $sourceX = $panelWidth - $depth + $offsetX;
                $sourceY = $index - $depth;
                $glyph = ($sourceX >= 0 && $sourceY >= 0)
                    ? $sample($sourceX, $sourceY)
                    : ' ';
                $shadow .= $glyph !== ' ' && $color !== null
                    ? $this->colorizeText($glyph, $color)
                    : $glyph;
            }

            $lines[$index] = $line . $shadow;
        }

        for ($offsetY = 0; $offsetY < $depth; $offsetY++) {
            $shadow = Str::repeat(' ', $depth);
            $sourceY = $panelHeight - $depth + $offsetY;

            for ($x = 0; $x < $panelWidth; $x++) {
                $glyph = $sample($x, $sourceY);
                $shadow .= $glyph !== ' ' && $color !== null
                    ? $this->colorizeText($glyph, $color)
                    : $glyph;
            }

            for ($offsetX = 0; $offsetX < $depth; $offsetX++) {
                $glyph = $sample($panelWidth - $depth + $offsetX, $sourceY);
                $shadow .= $glyph !== ' ' && $color !== null
                    ? $this->colorizeText($glyph, $color)
                    : $glyph;
            }

            $lines[] = $shadow;
        }

        return $lines;
    }

    /**
     * Build a one-column scrollbar for the content viewport.
     *
     * With overflow, a dark thumb moves over a light track. Without
     * overflow, explicit scroll mode displays a single light block.
     */
    protected function scrollGlyphs(
        int $viewportHeight,
        int $totalLines,
        int $offset,
        bool $hasOverflow,
        bool $visible,
        mixed $color = null
    ): array {
        if (!$visible || $viewportHeight === 0) {
            return [];
        }

        $track = BlockChars::char('light');
        $thumb = BlockChars::char('dark');
        $glyphs = array_fill(0, $viewportHeight, ' ');

        if (!$hasOverflow) {
            $glyphs[intdiv($viewportHeight, 2)] = $track;
        } else {
            $thumbHeight = Num::max(
                1,
                (int)ceil(($viewportHeight * $viewportHeight) / $totalLines)
            );
            $thumbHeight = Num::min($viewportHeight, $thumbHeight);
            $maxOffset = Num::max(1, $totalLines - $viewportHeight);
            $maxThumbStart = $viewportHeight - $thumbHeight;
            $thumbStart = (int)Num::round(
                ($offset / $maxOffset) * $maxThumbStart
            );

            for ($index = 0; $index < $viewportHeight; $index++) {
                $glyphs[$index] = (
                    $index >= $thumbStart
                    && $index < $thumbStart + $thumbHeight
                ) ? $thumb : $track;
            }
        }

        if ($color !== null) {
            foreach ($glyphs as $index => $glyph) {
                if ($glyph !== ' ') {
                    $glyphs[$index] = $this->colorizeText($glyph, $color);
                }
            }
        }

        return $glyphs;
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

            $output[] = Str::repeat(' ', $padding)
                . $line
                . Str::repeat(' ', $padding);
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

        return Arr::join($lines, ' ');
    }

    /**
     * Apply a configured foreground color/style to content.
     */
    protected function colorizeText(string $text, mixed $setting): string
    {
        if ($setting === null || $text === '') {
            return $text;
        }

        if (Arr::is($setting)) {
            return Ansi::colorize(
                $text,
                is_string($setting['color'] ?? null)
                    ? $setting['color']
                    : null,
                Arr::is($setting['styles'] ?? null)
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

        if (Arr::is($content) || $content instanceof \Traversable) {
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

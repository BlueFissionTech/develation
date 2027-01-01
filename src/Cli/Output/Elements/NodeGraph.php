<?php

namespace BlueFission\Cli\Output\Elements;

use BlueFission\Cli\Output\IRenderable;
use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Cli\Output\Support\BorderChars;

/**
 * Deterministic orthogonal node/connection display for terminal panels.
 *
 * Coordinates are 1-based character cells. Connections are routed behind
 * nodes; node content may include labels, meters, progress bars, or any other
 * terminal-safe text supplied by the caller.
 */
class NodeGraph implements IRenderable
{
    private array $nodes = [];
    private array $edges = [];
    public function __construct(array $nodes = [], array $edges = [], array $options = [])
    {
        foreach ($nodes as $id => $node) {
            if (is_array($node)) {
                $this->addNode(
                    (string)($node['id'] ?? $id),
                    (string)($node['label'] ?? $id),
                    (int)($node['x'] ?? 1),
                    (int)($node['y'] ?? 1),
                    $node
                );
            }
        }
        foreach ($edges as $edge) {
            if (is_array($edge)) {
                $this->connect(
                    (string)($edge['from'] ?? ''),
                    (string)($edge['to'] ?? ''),
                    (string)($edge['style'] ?? 'single'),
                    $edge
                );
            }
        }
    }

    public function addNode(
        string $id,
        string $label,
        int $x,
        int $y,
        array $options = []
    ): self {
        if (trim($id) === '') {
            throw new \InvalidArgumentException('A graph node requires a non-empty id.');
        }
        if ($x < 1 || $y < 1) {
            throw new \InvalidArgumentException('Graph node coordinates are 1-based and must be positive.');
        }

        $content = $options['content'] ?? [$label];
        if (is_string($content)) {
            $content = preg_split('/\r\n|\r|\n/', $content) ?: [''];
        } elseif (!is_array($content)) {
            $content = [$content];
        }

        $normalizedContent = [];
        foreach ($content as $line) {
            if (is_object($line) && method_exists($line, 'render')) {
                $line = $line->render();
            } elseif ($line instanceof \Stringable) {
                $line = (string)$line;
            } elseif (!is_scalar($line) && $line !== null) {
                throw new \InvalidArgumentException('Graph node content must be scalar or renderable.');
            }
            $normalizedContent[] = (string)($line ?? '');
        }
        $content = array_values($normalizedContent);
        $contentWidth = 0;
        foreach ($content as $line) {
            $contentWidth = max($contentWidth, self::visibleWidth($line));
        }

        $width = max(4, (int)($options['width'] ?? ($contentWidth + 4)));
        $height = max(3, (int)($options['height'] ?? (count($content) + 2)));
        $this->nodes[$id] = [
            'id' => $id,
            'label' => $label,
            'x' => $x,
            'y' => $y,
            'width' => $width,
            'height' => $height,
            'content' => $content,
            'border' => (string)($options['border'] ?? 'single'),
            'color' => $options['color'] ?? null,
            'dim' => (bool)($options['dim'] ?? false),
            'z' => (int)($options['z'] ?? 0),
        ];
        return $this;
    }

    public function connect(
        string $from,
        string $to,
        string $style = 'single',
        array $options = []
    ): self {
        if (!in_array($style, ['single', 'double', 'dashed', 'icon'], true)) {
            throw new \InvalidArgumentException("Unsupported graph connection style '{$style}'.");
        }
        $this->edges[] = [
            'from' => $from,
            'to' => $to,
            'style' => $style,
            'icon' => (string)($options['icon'] ?? '◆'),
            'label' => isset($options['label']) ? (string)$options['label'] : null,
            'color' => $options['color'] ?? null,
            'dim' => (bool)($options['dim'] ?? false),
            'layer' => (int)($options['layer'] ?? 0),
        ];
        return $this;
    }

    public function nodes(): array { return $this->nodes; }
    public function edges(): array { return $this->edges; }

    public function render(): string
    {
        $width = 1;
        $height = 1;
        foreach ($this->nodes as $node) {
            $width = max($width, $node['x'] + $node['width'] + 1);
            $height = max($height, $node['y'] + $node['height'] + 1);
        }

        $cells = [];
        $routes = [];
        $edges = $this->edges;
        usort($edges, static fn (array $a, array $b): int => $a['layer'] <=> $b['layer']);

        foreach ($edges as $edge) {
            if (!isset($this->nodes[$edge['from']], $this->nodes[$edge['to']])) {
                continue;
            }

            $from = $this->nodes[$edge['from']];
            $to = $this->nodes[$edge['to']];
            $fromCenterX = $from['x'] + intdiv($from['width'], 2);
            $toCenterX = $to['x'] + intdiv($to['width'], 2);
            $fromCenterY = $from['y'] + intdiv($from['height'], 2);
            $toCenterY = $to['y'] + intdiv($to['height'], 2);

            $path = [];
            $verticalRoute = abs($toCenterY - $fromCenterY) > abs($toCenterX - $fromCenterX);
            if (!$verticalRoute) {
                $forward = $toCenterX >= $fromCenterX;
                $startX = $forward ? $from['x'] + $from['width'] : $from['x'];
                $endX = $forward ? $to['x'] : $to['x'] + $to['width'];
                $startY = $fromCenterY;
                $endY = $toCenterY;
                $middleX = (int)floor(($startX + $endX) / 2);
                $this->appendSegment($path, $startX, $startY, $middleX, $startY);
                $this->appendSegment($path, $middleX, $startY, $middleX, $endY);
                $this->appendSegment($path, $middleX, $endY, $endX, $endY);
            } else {
                $forward = $toCenterY >= $fromCenterY;
                $startY = $forward ? $from['y'] + $from['height'] : $from['y'];
                $endY = $forward ? $to['y'] : $to['y'] + $to['height'];
                $startX = $fromCenterX;
                $endX = $toCenterX;
                $middleY = (int)floor(($startY + $endY) / 2);
                $this->appendSegment($path, $startX, $startY, $startX, $middleY);
                $this->appendSegment($path, $startX, $middleY, $endX, $middleY);
                $this->appendSegment($path, $endX, $middleY, $endX, $endY);
            }

            for ($index = 0; $index < count($path) - 1; $index++) {
                [$x1, $y1] = $path[$index];
                [$x2, $y2] = $path[$index + 1];
                $key1 = $y1 . ':' . $x1;
                $key2 = $y2 . ':' . $x2;
                $direction = $x2 > $x1 ? 'R' : ($x2 < $x1 ? 'L' : ($y2 > $y1 ? 'D' : 'U'));
                $opposite = ['R' => 'L', 'L' => 'R', 'D' => 'U', 'U' => 'D'][$direction];
                $routes[$key1]['dirs'][$direction] = true;
                $routes[$key2]['dirs'][$opposite] = true;
                $routes[$key1]['style'] = $edge;
                $routes[$key2]['style'] = $edge;
            }

            if ($edge['style'] === 'icon') {
                $midpoint = $path[(int)floor(count($path) / 2)] ?? null;
                if ($midpoint !== null) {
                    [$ix, $iy] = $midpoint;
                    $cells[$iy][$ix] = [
                        'char' => $edge['icon'],
                        'color' => $edge['color'],
                        'dim' => $edge['dim'],
                        'layer' => $edge['layer'],
                        'icon' => true,
                    ];
                }
            }

            if ($edge['label'] !== null && $edge['label'] !== '') {
                if ($verticalRoute) {
                    $labelX = max(1, min($startX, $endX) + 1);
                    $labelY = (int)floor(($startY + $endY) / 2);
                } else {
                    $labelX = max(1, (int)floor(($startX + $endX) / 2) - intdiv(self::visibleWidth($edge['label']), 2));
                    $labelY = max(1, min($startY, $endY) - 1);
                }
                foreach (self::characters($edge['label']) as $offset => $char) {
                    $cells[$labelY][$labelX + $offset] = [
                        'char' => $char,
                        'color' => $edge['color'],
                        'dim' => $edge['dim'],
                        'layer' => $edge['layer'],
                    ];
                }
            }
        }

        foreach ($routes as $key => $route) {
            [$y, $x] = array_map('intval', explode(':', $key));
            if (!empty($cells[$y][$x]['icon'])) {
                continue;
            }
            if (isset($cells[$y][$x]) && ($cells[$y][$x]['layer'] ?? -1) > ($route['style']['layer'] ?? 0)) {
                continue;
            }
            $directions = array_keys($route['dirs']);
            sort($directions);
            $glyph = $this->junctionGlyph($directions, $route['style']['style']);
            $edge = $route['style'];
            $cells[$y][$x] = [
                'char' => $glyph,
                'color' => $edge['color'],
                'dim' => $edge['dim'],
                'layer' => $edge['layer'],
            ];
        }

        // Nodes are the foreground layer and therefore cover routed links.
        $nodes = array_values($this->nodes);
        usort($nodes, static fn (array $a, array $b): int => $a['z'] <=> $b['z']);
        foreach ($nodes as $node) {
            $this->drawNode($cells, $node);
        }

        $lines = [];
        for ($y = 1; $y <= $height; $y++) {
            $line = '';
            for ($x = 1; $x <= $width; $x++) {
                $cell = $cells[$y][$x] ?? ['char' => ' ', 'color' => null, 'dim' => false];
                $glyph = $cell['char'];
                if ($cell['color'] !== null) {
                    $glyph = Ansi::colorize($glyph, (string)$cell['color'], $cell['dim'] ? ['dim'] : []);
                } elseif ($cell['dim']) {
                    $glyph = Ansi::dim($glyph);
                }
                $line .= $glyph;
            }
            $lines[] = rtrim($line);
        }

        return implode(PHP_EOL, $lines);
    }

    private function drawNode(array &$cells, array $node): void
    {
        $x = $node['x'];
        $y = $node['y'];
        $right = $x + $node['width'] - 1;
        $bottom = $y + $node['height'] - 1;
        $borderStyle = $node['border'] === 'single' ? 'light' : $node['border'];
        if (!BorderChars::supportsUnicode()) {
            $horizontal = $borderStyle === 'double' ? '=' : ($borderStyle === 'dashed' ? '.' : '-');
            $vertical = $borderStyle === 'double' ? '#' : ($borderStyle === 'dashed' ? ':' : '|');
            $tl = $tr = $bl = $br = '+';
        } else {
            $horizontal = BorderChars::styled('horizontal', $borderStyle);
            $vertical = BorderChars::styled('vertical', $borderStyle);
            $tl = BorderChars::styled('top_left', $borderStyle);
            $tr = BorderChars::styled('top_right', $borderStyle);
            $bl = BorderChars::styled('bottom_left', $borderStyle);
            $br = BorderChars::styled('bottom_right', $borderStyle);
        }

        for ($column = $x + 1; $column < $right; $column++) {
            $this->putNodeCell($cells, $column, $y, $horizontal, $node);
            $this->putNodeCell($cells, $column, $bottom, $horizontal, $node);
        }
        for ($row = $y + 1; $row < $bottom; $row++) {
            $this->putNodeCell($cells, $x, $row, $vertical, $node);
            $this->putNodeCell($cells, $right, $row, $vertical, $node);
        }
        $this->putNodeCell($cells, $x, $y, $tl, $node);
        $this->putNodeCell($cells, $right, $y, $tr, $node);
        $this->putNodeCell($cells, $x, $bottom, $bl, $node);
        $this->putNodeCell($cells, $right, $bottom, $br, $node);

        $content = $node['content'];
        $innerWidth = $node['width'] - 2;
        $innerHeight = $node['height'] - 2;
        foreach (array_slice($content, 0, $innerHeight) as $offset => $line) {
            $line = self::fit($line, $innerWidth);
            foreach (self::characters($line) as $column => $char) {
                $this->putNodeCell($cells, $x + 1 + $column, $y + 1 + $offset, $char, $node);
            }
        }
    }

    private function putNodeCell(array &$cells, int $x, int $y, string $char, array $node): void
    {
        $cells[$y][$x] = [
            'char' => $char,
            'color' => $node['color'],
            'dim' => $node['dim'],
            'layer' => PHP_INT_MAX,
        ];
    }

    private function appendSegment(array &$path, int $x1, int $y1, int $x2, int $y2): void
    {
        $dx = $x2 <=> $x1;
        $dy = $y2 <=> $y1;
        $x = $x1;
        $y = $y1;
        if ($path === [] || $path[count($path) - 1] !== [$x, $y]) $path[] = [$x, $y];
        while ($x !== $x2 || $y !== $y2) {
            $x += $dx;
            $y += $dy;
            if ($path[count($path) - 1] !== [$x, $y]) $path[] = [$x, $y];
        }
    }

    private function junctionGlyph(array $directions, string $style): string
    {
        $key = implode('', $directions);
        $types = [
            'LR' => 'horizontal',
            'DU' => 'vertical',
            'DR' => 'top_left',
            'DL' => 'top_right',
            'RU' => 'bottom_left',
            'LU' => 'bottom_right',
            'DLR' => 'top',
            'LRU' => 'bottom',
            'DRU' => 'left',
            'DLU' => 'right',
            'DLRU' => 'cross',
        ];

        if (!BorderChars::supportsUnicode()) {
            if ($style === 'double') {
                return $key === 'LR' ? '=' : ($key === 'DU' ? '#' : '+');
            }
            if ($style === 'dashed') {
                return $key === 'LR' ? '.' : ($key === 'DU' ? ':' : '+');
            }
            return $key === 'LR' ? '-' : ($key === 'DU' ? '|' : '+');
        }

        $borderStyle = match ($style) {
            'double' => 'double',
            'dashed' => 'dashed',
            default => 'light',
        };
        return BorderChars::styled($types[$key] ?? 'cross', $borderStyle);
    }

    private static function characters(string $text): array
    {
        preg_match_all('/\\X/u', $text, $matches);
        return $matches[0] ?? [];
    }

    private static function visibleWidth(string $text): int
    {
        return \BlueFission\Cli\Output\Support\TerminalText::visibleWidth($text);
    }

    private static function fit(string $text, int $width): string
    {
        return \BlueFission\Cli\Output\Support\TerminalText::fit($text, $width);
    }
}

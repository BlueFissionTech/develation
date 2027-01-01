<?php

namespace BlueFission\Cli\Output\Elements;

use BlueFission\Cli\Output\IRenderable;

/**
 * Braille-cell raster display.
 *
 * Each terminal cell represents a 2x4 phosphor pixel matrix. Pixel layers are
 * alpha-composited before their dots are packed into a Unicode Braille glyph.
 * One foreground color is emitted per cell, averaged from its lit dot colors.
 */
class RasterCanvas implements IRenderable
{
    private int $width;
    private int $height;
    private ?bool $color;
    private array $layers = [];
    private array $text = [];
    private int $nextLayerOrder = 0;

    private const DOT_BITS = [
        [0, 3],
        [1, 4],
        [2, 5],
        [6, 7],
    ];

    private const NAMED_COLORS = [
        'black' => [0, 0, 0],
        'red' => [255, 0, 0],
        'green' => [0, 190, 80],
        'blue' => [0, 0, 255],
        'cyan' => [0, 210, 220],
        'magenta' => [220, 60, 220],
        'yellow' => [240, 210, 40],
        'white' => [240, 240, 240],
        'gray' => [130, 140, 155],
        'orange' => [255, 145, 35],
    ];

    public function __construct(int $width, int $height, ?bool $color = null)
    {
        if ($width < 0 || $height < 0) {
            throw new \InvalidArgumentException('Braille canvas dimensions cannot be negative.');
        }

        $this->width = $width;
        $this->height = $height;
        $this->color = $color;
        $this->addLayer('default');
    }

    public function width(): int { return $this->width; }
    public function height(): int { return $this->height; }
    public function pixelWidth(): int { return $this->width * 2; }
    public function pixelHeight(): int { return $this->height * 4; }

    public function addLayer(string $name, int $z = 0, float $opacity = 1.0): self
    {
        if (trim($name) === '') {
            throw new \InvalidArgumentException('A braille layer requires a name.');
        }
        if ($opacity < 0.0 || $opacity > 1.0) {
            throw new \InvalidArgumentException('Layer opacity must be between zero and one.');
        }

        if (!isset($this->layers[$name])) {
            $this->layers[$name] = [
                'z' => $z,
                'order' => $this->nextLayerOrder++,
                'opacity' => $opacity,
                'pixels' => [],
            ];
        } else {
            $this->layers[$name]['z'] = $z;
            $this->layers[$name]['opacity'] = $opacity;
        }

        return $this;
    }

    public function layerOpacity(string $name, float $opacity): self
    {
        if (!isset($this->layers[$name])) {
            throw new \InvalidArgumentException("Unknown braille layer '{$name}'.");
        }
        if ($opacity < 0.0 || $opacity > 1.0) {
            throw new \InvalidArgumentException('Layer opacity must be between zero and one.');
        }
        $this->layers[$name]['opacity'] = $opacity;
        return $this;
    }

    /**
     * Set one phosphor pixel using 1-based pixel coordinates.
     *
     * Color accepts #RRGGBB, a supported color name, or [red, green, blue].
     */
    public function setPixel(
        int $x,
        int $y,
        string|array $color,
        float $alpha = 1.0,
        string $layer = 'default'
    ): self {
        if ($x < 1 || $y < 1 || $x > $this->pixelWidth() || $y > $this->pixelHeight()) {
            return $this;
        }
        if ($alpha < 0.0 || $alpha > 1.0) {
            throw new \InvalidArgumentException('Pixel alpha must be between zero and one.');
        }
        if (!isset($this->layers[$layer])) {
            $this->addLayer($layer);
        }

        $this->layers[$layer]['pixels'][$y - 1][$x - 1] = [
            ...$this->normalizeColor($color),
            $alpha,
        ];
        return $this;
    }

    public function drawLine(
        int $x1,
        int $y1,
        int $x2,
        int $y2,
        string|array $color,
        string $layer = 'default',
        float $alpha = 1.0
    ): self {
        $dx = abs($x2 - $x1);
        $sx = $x1 < $x2 ? 1 : -1;
        $dy = -abs($y2 - $y1);
        $sy = $y1 < $y2 ? 1 : -1;
        $error = $dx + $dy;

        while (true) {
            $this->setPixel($x1, $y1, $color, $alpha, $layer);
            if ($x1 === $x2 && $y1 === $y2) break;
            $twice = 2 * $error;
            if ($twice >= $dy) {
                $error += $dy;
                $x1 += $sx;
            }
            if ($twice <= $dx) {
                $error += $dx;
                $y1 += $sy;
            }
        }
        return $this;
    }

    public function drawBar(
        int $x,
        int $y,
        int $width,
        int $height,
        string|array $color,
        string $layer = 'default',
        float $alpha = 1.0
    ): self {
        for ($row = 0; $row < max(0, $height); $row++) {
            for ($column = 0; $column < max(0, $width); $column++) {
                $this->setPixel($x + $column, $y + $row, $color, $alpha, $layer);
            }
        }
        return $this;
    }

    /**
     * Accept a stream of pixel records from an image/video adapter.
     * Each record contains x, y, color and optional alpha.
     */
    public function drawPixels(iterable $pixels, string $layer = 'default'): self
    {
        foreach ($pixels as $pixel) {
            if (!is_array($pixel) || !isset($pixel['x'], $pixel['y'], $pixel['color'])) {
                continue;
            }
            $this->setPixel(
                (int)$pixel['x'],
                (int)$pixel['y'],
                $pixel['color'],
                (float)($pixel['alpha'] ?? 1.0),
                $layer
            );
        }
        return $this;
    }

    /** Return a simple callback suitable for downstream frame/pixel adapters. */
    public function pixelSink(string $layer = 'default'): callable
    {
        return fn (int $x, int $y, string|array $color, float $alpha = 1.0) =>
            $this->setPixel($x, $y, $color, $alpha, $layer);
    }

    /**
     * Fade retained phosphor pixels by multiplying their alpha.
     * Call once per frame/tick to produce slow persistence transitions.
     */
    public function fade(float $factor = 0.82): self
    {
        if ($factor < 0.0 || $factor > 1.0) {
            throw new \InvalidArgumentException('Fade factor must be between zero and one.');
        }

        foreach ($this->layers as &$layer) {
            foreach ($layer['pixels'] as &$row) {
                foreach ($row as &$pixel) {
                    $pixel[3] *= $factor;
                    if ($pixel[3] < 0.015) $pixel[3] = 0.0;
                }
                unset($pixel);
            }
            unset($row);
        }
        unset($layer);
        return $this;
    }

    public function clear(?string $layer = null): self
    {
        if ($layer === null) {
            foreach ($this->layers as &$definition) $definition['pixels'] = [];
            unset($definition);
        } elseif (isset($this->layers[$layer])) {
            $this->layers[$layer]['pixels'] = [];
        }
        $this->text = [];
        return $this;
    }

    /** Place ordinary text over braille cells; coordinates are 1-based. */
    public function drawText(int $x, int $y, string $text, ?string $color = null): self
    {
        if ($x < 1 || $y < 1 || $x > $this->width || $y > $this->height) {
            return $this;
        }

        preg_match_all('/\\X/u', $text, $matches);
        $characters = $matches[0] ?? [];
        foreach ($characters as $offset => $character) {
            $column = $x + $offset;
            if ($column > $this->width) break;
            $this->text[$y - 1][$column - 1] = ['char' => $character, 'color' => $color];
        }
        return $this;
    }

    public function render(): string
    {
        $ordered = array_values($this->layers);
        usort($ordered, static fn (array $a, array $b): int =>
            ($a['z'] <=> $b['z']) ?: ($a['order'] <=> $b['order'])
        );

        $useColor = $this->color ?? \BlueFission\Cli\Output\Support\Ansi::supportsColors();
        $rows = [];

        for ($cellY = 0; $cellY < $this->height; $cellY++) {
            $line = '';
            for ($cellX = 0; $cellX < $this->width; $cellX++) {
                if (isset($this->text[$cellY][$cellX])) {
                    $entry = $this->text[$cellY][$cellX];
                    $line .= $entry['color'] !== null && $useColor
                        ? \BlueFission\Cli\Output\Support\Ansi::colorize($entry['char'], $entry['color'], [], true)
                        : $entry['char'];
                    continue;
                }

                $mask = 0;
                $colors = [];
                for ($dotY = 0; $dotY < 4; $dotY++) {
                    for ($dotX = 0; $dotX < 2; $dotX++) {
                        $pixelX = ($cellX * 2) + $dotX;
                        $pixelY = ($cellY * 4) + $dotY;
                        $composite = [0.0, 0.0, 0.0, 0.0];

                        foreach ($ordered as $layer) {
                            $pixel = $layer['pixels'][$pixelY][$pixelX] ?? null;
                            if ($pixel === null) continue;

                            $alpha = $pixel[3] * $layer['opacity'];
                            if ($alpha <= 0.0) continue;
                            $inverse = 1.0 - $alpha;
                            for ($channel = 0; $channel < 3; $channel++) {
                                $composite[$channel] = ($pixel[$channel] * $alpha)
                                    + ($composite[$channel] * $inverse);
                            }
                            $composite[3] = $alpha + ($composite[3] * $inverse);
                        }

                        if ($composite[3] > 0.06) {
                            $bit = self::DOT_BITS[$dotY][$dotX];
                            $mask |= (1 << $bit);
                            $colors[] = [
                                $composite[0] / $composite[3],
                                $composite[1] / $composite[3],
                                $composite[2] / $composite[3],
                                $composite[3],
                            ];
                        }
                    }
                }

                $glyph = mb_chr(0x2800 + $mask, 'UTF-8');
                if ($mask !== 0 && $useColor && $colors !== []) {
                    $rgb = [0, 0, 0];
                    foreach ($colors as $pixel) {
                        for ($channel = 0; $channel < 3; $channel++) {
                            $rgb[$channel] += (int)round($pixel[$channel]);
                        }
                    }
                    foreach ($rgb as $channel => $value) {
                        $rgb[$channel] = (int)round($value / count($colors));
                    }
                    $line .= "\033[38;2;{$rgb[0]};{$rgb[1]};{$rgb[2]}m{$glyph}\033[0m";
                } else {
                    $line .= $glyph;
                }
            }
            $rows[] = $line;
        }

        return implode(PHP_EOL, $rows);
    }

    private function normalizeColor(string|array $color): array
    {
        if (is_array($color)) {
            if (count($color) < 3) {
                throw new \InvalidArgumentException('RGB colors require three channels.');
            }
            return array_map(
                static fn ($value): int => max(0, min(255, (int)$value)),
                array_slice(array_values($color), 0, 3)
            );
        }

        $color = strtolower(trim($color));
        if (isset(self::NAMED_COLORS[$color])) return self::NAMED_COLORS[$color];

        if (preg_match('/^#?([0-9a-f]{6})$/i', $color, $match) === 1) {
            return [
                hexdec(substr($match[1], 0, 2)),
                hexdec(substr($match[1], 2, 2)),
                hexdec(substr($match[1], 4, 2)),
            ];
        }

        throw new \InvalidArgumentException("Unsupported pixel color '{$color}'.");
    }
}

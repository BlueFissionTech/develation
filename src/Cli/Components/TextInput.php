<?php

namespace BlueFission\Cli\Components;

use BlueFission\Cli\Util\Support\Ansi;
use BlueFission\Cli\Util\Support\TerminalText;

/**
 * A render-first text input model.
 *
 * It owns editable text and a logical caret, but deliberately does not read
 * terminal input or manage a terminal event loop.
 */
class TextInput
{
    protected string $value;
    protected int $caret;
    protected string $placeholder;
    protected bool $outline;
    protected ?string $color;
    protected bool $multiline;
    protected bool $wrap;
    protected string $overflow;

    public function __construct(string $value = '', array $options = [])
    {
        $this->multiline = (bool)($options['multiline'] ?? false);
        $this->value = $this->normalizeValue($value);
        $this->caret = $this->countCharacters($this->value);
        $this->placeholder = (string)($options['placeholder'] ?? '');
        $this->outline = (bool)($options['outline'] ?? false);
        $this->color = isset($options['color']) ? (string)$options['color'] : null;
        $this->wrap = (bool)($options['wrap'] ?? false);
        $this->overflow = (string)($options['overflow'] ?? 'clip');

        if (!in_array($this->overflow, ['clip', 'scroll'], true)) {
            throw new \InvalidArgumentException('TextInput overflow must be clip or scroll.');
        }
    }

    public function value(): string
    {
        return $this->value;
    }

    public function setValue(string $value): self
    {
        $this->value = $this->normalizeValue($value);
        $this->caret = min($this->caret, $this->countCharacters($this->value));
        return $this;
    }

    public function placeholder(?string $placeholder = null): string|self
    {
        if ($placeholder === null) {
            return $this->placeholder;
        }
        $this->placeholder = $placeholder;
        return $this;
    }

    public function caretPosition(): int
    {
        return $this->caret;
    }

    public function moveCaret(int $position): self
    {
        $this->caret = max(0, min($position, $this->countCharacters($this->value)));
        return $this;
    }

    public function moveLeft(int $steps = 1): self
    {
        return $this->moveCaret($this->caret - max(0, $steps));
    }

    public function moveRight(int $steps = 1): self
    {
        return $this->moveCaret($this->caret + max(0, $steps));
    }

    public function insert(string $text): self
    {
        $text = $this->normalizeValue($text);
        $characters = $this->characters($this->value);
        $insert = $this->characters($text);
        array_splice($characters, $this->caret, 0, $insert);
        $this->value = implode('', $characters);
        $this->caret += count($insert);
        return $this;
    }

    public function backspace(int $count = 1): self
    {
        $count = max(0, $count);
        if ($count === 0 || $this->caret === 0) {
            return $this;
        }

        $characters = $this->characters($this->value);
        $remove = min($count, $this->caret);
        array_splice($characters, $this->caret - $remove, $remove);
        $this->caret -= $remove;
        $this->value = implode('', $characters);
        return $this;
    }

    public function delete(int $count = 1): self
    {
        $count = max(0, $count);
        $characters = $this->characters($this->value);
        if ($count === 0 || $this->caret >= count($characters)) {
            return $this;
        }

        array_splice($characters, $this->caret, $count);
        $this->value = implode('', $characters);
        return $this;
    }

    public function clear(): self
    {
        $this->value = '';
        $this->caret = 0;
        return $this;
    }

    /**
     * Render the input as text. Width is the total width including an outline.
     */
    public function render(?int $width = null): string
    {
        $border = $this->outline ? 2 : 0;
        $contentWidth = $width !== null
            ? max(0, $width - $border)
            : null;

        $display = $this->value;
        $isPlaceholder = ($display === '');
        if ($isPlaceholder) {
            $display = $this->placeholder;
        }

        $lines = $this->formatLines($display, $contentWidth, $isPlaceholder);
        if ($this->outline) {
            $innerWidth = $contentWidth ?? max(
                1,
                ...array_map([TerminalText::class, 'visibleWidth'], $lines)
            );
            $innerWidth = max(1, $innerWidth);
            $top = '+' . str_repeat('-', $innerWidth) . '+';
            $bottom = $top;
            $lines = array_map(
                fn (string $line): string => '|' . TerminalText::pad($line, $innerWidth) . '|',
                $lines
            );
            array_unshift($lines, $top);
            $lines[] = $bottom;
        }

        return implode(PHP_EOL, $lines);
    }

    protected function formatLines(string $text, ?int $width, bool $placeholder): array
    {
        $rawLines = $this->multiline ? explode("\n", $text) : [str_replace("\n", ' ', $text)];
        $lines = [];

        foreach ($rawLines as $line) {
            if ($width === null) {
                $lines[] = $this->style($line, $placeholder);
                continue;
            }

            if ($width <= 0) {
                $lines[] = '';
                continue;
            }

            if ($this->wrap) {
                foreach ($this->wrapLine($line, $width) as $wrapped) {
                    $lines[] = $this->style($wrapped, $placeholder);
                }
                continue;
            }

            if (TerminalText::visibleWidth($line) > $width) {
                $line = $this->overflow === 'scroll' && !$placeholder
                    ? $this->scrollWindow($line, $width)
                    : $this->clipLine($line, $width);
            }
            $lines[] = $this->style($line, $placeholder);
        }

        return $lines ?: [''];
    }

    protected function wrapLine(string $line, int $width): array
    {
        if ($width <= 0) {
            return [''];
        }

        $clusters = $this->characters($line);
        $lines = [];
        $current = '';
        $currentWidth = 0;

        foreach ($clusters as $cluster) {
            $clusterWidth = TerminalText::visibleWidth($cluster);
            if ($current !== '' && $currentWidth + $clusterWidth > $width) {
                $lines[] = $current;
                $current = '';
                $currentWidth = 0;
            }
            $current .= $cluster;
            $currentWidth += $clusterWidth;
        }

        $lines[] = $current;
        return $lines;
    }

    protected function clipLine(string $line, int $width): string
    {
        $output = '';
        $used = 0;
        foreach ($this->characters($line) as $cluster) {
            $clusterWidth = TerminalText::visibleWidth($cluster);
            if ($used + $clusterWidth > $width) {
                break;
            }
            $output .= $cluster;
            $used += $clusterWidth;
        }
        return $output;
    }

    protected function scrollWindow(string $line, int $width): string
    {
        $clusters = $this->characters($line);
        $start = max(0, $this->caret - $width);
        $start = min($start, max(0, count($clusters) - 1));
        $output = '';
        $used = 0;

        for ($index = $start; $index < count($clusters); $index++) {
            $clusterWidth = TerminalText::visibleWidth($clusters[$index]);
            if ($used + $clusterWidth > $width) {
                break;
            }
            $output .= $clusters[$index];
            $used += $clusterWidth;
        }

        return $output;
    }

    protected function style(string $text, bool $placeholder): string
    {
        if ($placeholder) {
            return Ansi::dim($text);
        }

        return $this->color !== null
            ? Ansi::colorize($text, $this->color)
            : $text;
    }

    protected function normalizeValue(string $value): string
    {
        return $this->multiline ? str_replace(["\r\n", "\r"], "\n", $value) : str_replace(["\r", "\n"], ' ', $value);
    }

    protected function characters(string $value): array
    {
        if ($value === '') {
            return [];
        }

        preg_match_all('/\X/u', $value, $matches);
        return $matches[0] ?? str_split($value);
    }

    protected function countCharacters(string $value): int
    {
        return count($this->characters($value));
    }
}

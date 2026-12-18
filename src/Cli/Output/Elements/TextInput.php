<?php

namespace BlueFission\Cli\Output\Elements;

use BlueFission\Arr;
use BlueFission\DataTypes;
use BlueFission\Flag;
use BlueFission\Num;
use BlueFission\Obj;
use BlueFission\Str;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Output\IRenderable;
use BlueFission\Cli\Output\Traits\Renders;
use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Cli\Output\Support\TerminalText;
use BlueFission\DevElation as Dev;

/**
 * A render-first text input model.
 *
 * TextInput owns its value and logical caret, but does not read terminal input
 * or manage a terminal event loop. Configuration is handled by Configurable;
 * editable state is stored through Obj.
 */
class TextInput extends Obj implements IRenderable, IConfigurable
{
    use Configurable {
        Configurable::__construct as private __configConstruct;
    }
    use Renders;

    protected $_config = [
        'placeholder' => '',
        'outline' => false,
        'color' => null,
        'multiline' => false,
        'wrap' => false,
        'overflow' => 'clip',
    ];

    protected $_data = [
        'value' => '',
        'caret' => 0,
    ];

    protected $_types = [
        'value' => DataTypes::STRING,
        'caret' => DataTypes::INTEGER,
    ];

    public function __construct(string $value = '', array $options = [])
    {
        $this->__configConstruct($options);
        parent::__construct();

        $overflow = Str::make((string)$this->config('overflow'))->lower()->val();
        if (!Arr::make(['clip', 'scroll'])->has($overflow)) {
            throw new \InvalidArgumentException('TextInput overflow must be clip or scroll.');
        }

        $value = $this->normalizeValue($value);
        $this->setValue($value);
        $this->setCaretPosition($this->countCharacters($value));
    }

    public function value(?string $value = null): string|self
    {
        if (func_num_args() > 0) {
            return $this->setValue($value ?? '');
        }

        return $this->getValue();
    }

    public function getValue(): string
    {
        return (string)$this->field('value');
    }

    public function setValue(string $value): self
    {
        $value = $this->normalizeValue((string)Dev::apply('_in', $value));
        $this->field('value', $value);
        $this->setCaretPosition((int)Num::min(
            $this->caretPosition(),
            $this->countCharacters($value)
        ));

        return $this;
    }

    public function placeholder(?string $placeholder = null): string|self
    {
        if (func_num_args() > 0) {
            $this->config('placeholder', (string)$placeholder);
            return $this;
        }

        return (string)$this->config('placeholder');
    }

    public function caretPosition(): int
    {
        return (int)$this->field('caret');
    }

    public function setCaretPosition(int $position): self
    {
        $position = (int)Num::max(
            0,
            Num::min($position, $this->countCharacters($this->getValue()))
        );
        $this->field('caret', $position);

        return $this;
    }

    public function moveCaret(int $position): self
    {
        return $this->setCaretPosition($position);
    }

    public function moveLeft(int $steps = 1): self
    {
        return $this->setCaretPosition(
            $this->caretPosition() - (int)Num::max(0, $steps)
        );
    }

    public function moveRight(int $steps = 1): self
    {
        return $this->setCaretPosition(
            $this->caretPosition() + (int)Num::max(0, $steps)
        );
    }

    public function insert(string $text): self
    {
        $text = $this->normalizeValue((string)Dev::apply('_in', $text));
        $characters = Arr::make($this->characters($this->getValue()));
        $insert = Arr::make($this->characters($text));

        $characters->splice($insert, $this->caretPosition(), 0);
        $this->field('value', $characters->join('')->val());
        $this->setCaretPosition(
            $this->caretPosition() + $insert->size()
        );

        return $this;
    }

    public function backspace(int $count = 1): self
    {
        $count = (int)Num::max(0, $count);
        $caret = $this->caretPosition();

        if ($count === 0 || $caret === 0) {
            return $this;
        }

        $remove = (int)Num::min($count, $caret);
        $characters = Arr::make($this->characters($this->getValue()));
        $characters->splice([], $caret - $remove, $remove);

        $this->field('value', $characters->join('')->val());
        $this->setCaretPosition($caret - $remove);

        return $this;
    }

    public function delete(int $count = 1): self
    {
        $count = (int)Num::max(0, $count);
        $characters = Arr::make($this->characters($this->getValue()));
        $caret = $this->caretPosition();

        if ($count === 0 || $caret >= $characters->size()) {
            return $this;
        }

        $characters->splice([], $caret, $count);
        $this->field('value', $characters->join('')->val());

        return $this;
    }

    public function clear(): self
    {
        $this->field('value', '');
        $this->setCaretPosition(0);

        return $this;
    }

    /**
     * Render the input as text. Width is the total width including an outline.
     */
    public function render(?int $width = null): string
    {
        $width = Dev::apply('_in', $width);
        $width = $width === null ? null : (int)$width;
        $outline = $this->optionEnabled('outline');
        $border = $outline ? 2 : 0;
        $contentWidth = $width !== null
            ? (int)Num::max(0, $width - $border)
            : null;

        $display = $this->getValue();
        $isPlaceholder = ($display === '');
        if ($isPlaceholder) {
            $display = (string)$this->config('placeholder');
        }

        $lines = $this->formatLines($display, $contentWidth, $isPlaceholder);
        if ($outline) {
            $innerWidth = $contentWidth ?? (int)Num::max(
                1,
                ...Arr::make($lines)
                    ->map(fn (string $line) => TerminalText::visibleWidth($line))
                    ->toArray()
            );
            $innerWidth = (int)Num::max(1, $innerWidth);
            $top = Str::make('+')
                ->append(Str::make('-')->repeat($innerWidth))
                ->append('+')
                ->val();

            $lines = Arr::make($lines)
                ->map(fn (string $line) => '|'
                    . TerminalText::pad($line, $innerWidth)
                    . '|')
                ->toArray();

            array_unshift($lines, $top);
            $lines[] = $top;
        }

        return (string)Dev::apply(
            '_out',
            Arr::make($lines)->join(PHP_EOL)->val()
        );
    }

    protected function formatLines(string $text, ?int $width, bool $placeholder): array
    {
        $multiline = $this->optionEnabled('multiline');
        $wrap = $this->optionEnabled('wrap');
        $overflow = (string)$this->config('overflow');
        $rawLines = $multiline
            ? Str::make($text)->replace("\r\n", "\n")->replace("\r", "\n")->split("\n")->val()
            : [Str::make($text)->replace("\n", ' ')->replace("\r", ' ')->val()];
        $lines = [];

        foreach ($rawLines as $line) {
            $line = (string)$line;

            if ($width === null) {
                $lines[] = $this->style($line, $placeholder);
                continue;
            }

            if ($width <= 0) {
                $lines[] = '';
                continue;
            }

            if ($wrap) {
                foreach ($this->wrapLine($line, $width) as $wrapped) {
                    $lines[] = $this->style($wrapped, $placeholder);
                }
                continue;
            }

            if (TerminalText::visibleWidth($line) > $width) {
                $line = $overflow === 'scroll' && !$placeholder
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

        $clusters = Arr::make($this->characters($line));
        $lines = Arr::make();
        $current = '';
        $currentWidth = 0;

        foreach ($clusters as $cluster) {
            $clusterWidth = TerminalText::visibleWidth($cluster);
            if ($current !== '' && $currentWidth + $clusterWidth > $width) {
                $lines->push($current);
                $current = '';
                $currentWidth = 0;
            }

            $current .= $cluster;
            $currentWidth += $clusterWidth;
        }

        $lines->push($current);

        return $lines->toArray();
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

            $output = Str::make($output)->append($cluster)->val();
            $used += $clusterWidth;
        }

        return $output;
    }

    protected function scrollWindow(string $line, int $width): string
    {
        $clusters = Arr::make($this->characters($line));
        $start = (int)Num::max(0, $this->caretPosition() - $width);
        $start = (int)Num::min($start, Num::max(0, $clusters->size() - 1));
        $output = '';
        $used = 0;

        for ($index = $start; $index < $clusters->size(); $index++) {
            $cluster = $clusters[$index];
            $clusterWidth = TerminalText::visibleWidth($cluster);

            if ($used + $clusterWidth > $width) {
                break;
            }

            $output = Str::make($output)->append($cluster)->val();
            $used += $clusterWidth;
        }

        return $output;
    }

    protected function style(string $text, bool $placeholder): string
    {
        if ($placeholder) {
            return Ansi::dim($text);
        }

        $color = $this->config('color');

        return $color !== null
            ? Ansi::colorize($text, (string)$color)
            : $text;
    }

    protected function normalizeValue(string $value): string
    {
        $value = Str::make($value)
            ->replace("\r\n", "\n")
            ->replace("\r", "\n")
            ->val();

        if (!$this->optionEnabled('multiline')) {
            $value = Str::make($value)->replace("\n", ' ')->val();
        }

        return $value;
    }

    /**
     * Split into grapheme clusters. PHP's \X is retained because Str currently
     * has no grapheme-aware split primitive.
     */
    protected function characters(string $value): array
    {
        if ($value === '') {
            return [];
        }

        $matches = [];
        preg_match_all('/\X/u', $value, $matches);

        return Arr::make($matches[0] ?? str_split($value))->toArray();
    }


    protected function optionEnabled(string $option): bool
    {
        return Flag::make($this->config($option))->toBool();
    }

    protected function countCharacters(string $value): int
    {
        return Arr::make($this->characters($value))->size();
    }

    public function __toString()
    {
        return $this->render();
    }
}

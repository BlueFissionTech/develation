<?php

namespace BlueFission\Cli\Output\Elements;

use BlueFission\Arr;
use BlueFission\Obj;
use BlueFission\DataTypes;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Output\IRenderable;
use BlueFission\Cli\Output\Traits\Renders;
use BlueFission\Cli\Output\Support\ManagesUtilityState;
use BlueFission\Cli\Output\Support\UsesAnsiColors;
use BlueFission\Cli\Output\Support\TerminalText;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\DevElation as Dev;

class StatusBar extends Obj implements IConfigurable, IRenderable
{
    use ManagesUtilityState, UsesAnsiColors, Configurable, Renders;

    // property to store the configurations
    protected $_defaults = [
        'colors' => [
            'text' => 'gray',
            'section' => null,
            'label' => null,
            'value' => null,
            'spacer' => null,
            'separator' => [
                'color' => 'gray',
                'styles' => ['dim'],
            ],
            'items' => [
                'tick' => [
                    'label' => 'cyan',
                    'value' => 'green',
                ],
                'mode' => 'magenta',
            ],
        ]
    ];

    public function __construct(?array $config = null)
    {
        parent::__construct(
            data: [
                'items' => [],
                'separator' => ' | ',
                'spacer' => ': ',
                'width' => 0,
            ],
            types: [
                'items' => DataTypes::ARRAY,
                'separator' => DataTypes::STRING,
                'width' => DataTypes::INTEGER,
            ]
        );
        $this->initializeConfigurable($config);
        $this->initializeAnsiColors();
        if ($config !== null) { $this->config($config); }
    }

    public function set(string $label, string $value): self
    {
        $label = Dev::apply('_in', $label);
        $value = Dev::apply('_in', $value);
        $items = Arr::make($this->arrayValue($this->field('items')));
        $items[$label] = $value;
        $this->field('items', $items->val());
        $this->trigger(Event::CHANGE, new Meta(data: ['label' => $label]));

        return $this;
    }

    public function remove(string $label): self
    {
        $items = Arr::make($this->arrayValue($this->field('items')));
        unset($items[$label]);
        $this->field('items', $items->val());
        $this->trigger(Event::CHANGE, new Meta(data: ['label' => $label]));

        return $this;
    }

    public function clear(): self
    {
        $this->field('items', []);
        $this->trigger(Event::CHANGE, new Meta(data: 'clear'));
        return $this;
    }

    /**
     * Backwards-compatible width fitting helper for subclasses.
     */
    protected function fitWidth(string $text, int $width): string
    {
        return TerminalText::fit($text, $width);
    }

    public function render(?int $width = null): string
    {
        Dev::do('_before', [$this, $width]);
        $items = Arr::make($this->arrayValue($this->field('items')));
        $colors = $this->colorConfiguration();
        $itemColors = is_array($colors['items'] ?? null) ? $colors['items'] : [];
        $spacer = (string)$this->field('spacer');
        $parts = [];

        $items->each(function ($value, $label) use (&$parts, $spacer, $colors, $itemColors) {
            $section = $itemColors[$label] ?? $colors['section'];
            if (is_array($section)) {
                $sectionColor = $section['color'] ?? $section['text'] ?? $colors['text'];
                $labelColor = $section['label'] ?? $sectionColor;
                $valueColor = $section['value'] ?? $sectionColor;
            } else {
                $labelColor = $section ?? $colors['label'] ?? $colors['text'];
                $valueColor = $section ?? $colors['value'] ?? $colors['text'];
            }
            $parts[] = $this->colorizeElement((string)$label, $labelColor)
                . $this->colorizeElement($spacer, $colors['spacer'] ?? $colors['text'])
                . $this->colorizeElement((string)$value, $valueColor);
        });

        $separator = (string)$this->field('separator');
        $pipeColor = $colors['separator'];
        // $separator = Str::replace($separator, '|', $this->colorizeElement('|', $pipeColor));
        $separator = $this->colorizeElement($separator, $pipeColor);
        $line = Arr::join($parts, $separator);

        $targetWidth = $width ?? (int)$this->field('width');
        if ($targetWidth > 0) {
            $line = TerminalText::fit($line, $targetWidth);
        }

        $line = Dev::apply('_out', $line);
        $this->trigger(Event::PROCESSED, new Meta(data: $line));
        Dev::do('_after', [$line, $this]);
        return $line;
    }

    protected function arrayValue($value): array
    {
        if (Arr::is($value)) {
            return $value;
        }

        if ($value instanceof \BlueFission\Arr) {
            return $value->val();
        }

        return [];
    }
}

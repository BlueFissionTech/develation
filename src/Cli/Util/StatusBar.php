<?php

namespace BlueFission\Cli\Util;

use BlueFission\Arr;
use BlueFission\Obj;
use BlueFission\Str;
use BlueFission\DataTypes;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Util\Support\ManagesUtilityState;
use BlueFission\Cli\Util\Support\UsesAnsiColors;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\DevElation as Dev;

class StatusBar extends Obj implements IConfigurable
{
    use ManagesUtilityState, UsesAnsiColors, Configurable;

    use Configurable { Configurable::__construct as private __configConstruct; }

    // property to store the configurations
    protected $_config = [
        'colors' => [
            'text' => 'gray',
            'pipes' => [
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

    protected $_data = [
        'items' => [],
        'separator' => ' | ',
        'width' => 0,
    ];

    protected $_types = [
        'items' => DataTypes::ARRAY,
        'separator' => DataTypes::STRING,
        'width' => DataTypes::INTEGER,
    ];

    public function __construct(?array $config = null)
    {
        $this->__configConstruct();
        parent::__construct();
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

    public function render(?int $width = null): string
    {
        Dev::do('_before', [$this, $width]);
        $items = Arr::make($this->arrayValue($this->field('items')));
        $colors = $this->config('colors');
        $colors = is_array($colors) ? $colors : [];
        $itemColors = is_array($colors['items'] ?? null) ? $colors['items'] : [];
        $parts = [];

        $items->each(function ($value, $label) use (&$parts, $colors, $itemColors) {
            $section = $itemColors[$label] ?? ($colors['section'] ?? null);
            $textColor = $colors['text'] ?? 'gray';
            if (is_array($section)) {
                $sectionColor = $section['color'] ?? $section['text'] ?? $textColor;
                $labelColor = $section['label'] ?? $sectionColor;
                $valueColor = $section['value'] ?? $sectionColor;
            } else {
                $labelColor = $section ?? ($colors['label'] ?? $textColor);
                $valueColor = $section ?? ($colors['value'] ?? $textColor);
            }
            $parts[] = $this->colorizeComponent((string)$label, $labelColor)
                . $this->colorizeComponent(': ', $colors['colon'] ?? $textColor)
                . $this->colorizeComponent((string)$value, $valueColor);
        });

        $separator = (string)$this->field('separator');
        $pipeColor = $colors['pipes'] ?? ($colors['separator'] ?? ['color' => 'gray', 'styles' => ['dim']]);
        $separator = str_replace('|', $this->colorizeComponent('|', $pipeColor), $separator);
        $line = implode($separator, $parts);

        $targetWidth = $width ?? (int)$this->field('width');
        if ($targetWidth > 0) {
            $line = $this->fitWidth($line, $targetWidth);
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

    protected function fitWidth(string $line, int $width): string
    {
        $length = Str::make(Ansi::strip($line))->size();

        if ($length === $width) {
            return $line;
        }

        if ($length < $width) {
            return $line . str_repeat(' ', $width - $length);
        }

        if ($width <= 3) {
            return $this->truncateAnsi($line, $width);
        }

        return $this->truncateAnsi($line, $width - 3) . '...';
    }

    protected function truncateAnsi(string $line, int $limit): string
    {
        preg_match_all('/\\033\\[[0-9;]*m|./us', $line, $matches);
        $output = '';
        $visible = 0;

        foreach ($matches[0] as $token) {
            if (str_starts_with($token, chr(27) . '[')) {
                $output .= $token;
                continue;
            }

            if ($visible >= $limit) {
                break;
            }

            $output .= $token;
            $visible++;
        }

        if (str_contains($output, chr(27) . '[')) {
            $output .= Ansi::RESET;
        }

        return $output;
    }
}

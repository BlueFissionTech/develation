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
use BlueFission\Cli\Util\Support\Ansi;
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
            'section' => null,
            'label' => null,
            'value' => null,
            'colon' => null,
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
        $this->initializeAnsiColors();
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
        $colors = $this->colorConfiguration();
        $itemColors = is_array($colors['items'] ?? null) ? $colors['items'] : [];
        $parts = [];

        $items->each(function ($value, $label) use (&$parts, $colors, $itemColors) {
            $section = $itemColors[$label] ?? $colors['section'];
            if (is_array($section)) {
                $sectionColor = $section['color'] ?? $section['text'] ?? $colors['text'];
                $labelColor = $section['label'] ?? $sectionColor;
                $valueColor = $section['value'] ?? $sectionColor;
            } else {
                $labelColor = $section ?? $colors['label'] ?? $colors['text'];
                $valueColor = $section ?? $colors['value'] ?? $colors['text'];
            }
            $parts[] = $this->colorizeComponent((string)$label, $labelColor)
                . $this->colorizeComponent(': ', $colors['colon'] ?? $colors['text'])
                . $this->colorizeComponent((string)$value, $valueColor);
        });

        $separator = (string)$this->field('separator');
        $pipeColor = $colors['pipes'];
        // $separator = Str::replace($separator, '|', $this->colorizeComponent('|', $pipeColor));
        $separator = $this->colorizeComponent($separator, $pipeColor);
        $line = Arr::join($parts, $separator);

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
        $length = $this->visibleWidth(Ansi::strip($line));

        if ($length === $width) {
            return $line;
        }

        if ($length < $width) {
            return $line . Str::repeat(' ', $width - $length);
        }

        if ($width <= 3) {
            return $this->truncateAnsi($line, $width);
        }

        return $this->truncateAnsi($line, $width - 3) . '...';
    }

    protected function visibleWidth(string $text): int
    {
        return function_exists('mb_strwidth')
            ? mb_strwidth($text, 'UTF-8')
            : Str::make($text)->size();
    }

    protected function truncateAnsi(string $line, int $limit): string
    {
        preg_match_all('/\033\[[0-9;]*m|./us', $line, $matches);
        $output = '';
        $visible = 0;

        foreach ($matches[0] as $token) {
            if (str_starts_with($token, chr(27) . '[')) {
                $output .= $token;
                continue;
            }

            $tokenWidth = $this->visibleWidth($token);
            if ($visible + $tokenWidth > $limit) {
                break;
            }

            $output .= $token;
            $visible += $tokenWidth;
        }

        if (Str::has($output, chr(27) . '[')) {
            $output .= Ansi::RESET;
        }

        return $output;
    }
}

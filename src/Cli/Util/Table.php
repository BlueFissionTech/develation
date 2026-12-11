<?php

namespace BlueFission\Cli\Util;

use BlueFission\Obj;
use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\Str;
use BlueFission\Val;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Util\Support\Ansi;
use BlueFission\Cli\Util\Support\BorderChars;
use BlueFission\Cli\Util\Support\UsesAnsiColors;
use BlueFission\Cli\Util\Support\TerminalText;
use BlueFission\DevElation as Dev;

class Table extends Obj implements IConfigurable
{
    use UsesAnsiColors, Configurable;

    use Configurable {
        Configurable::__construct as private __configConstruct;
    }

    /**
     * Table content.
     *
     * @var array
     */
    protected $_content = [];

    /**
     * Default configuration.
     *
     * Colors are semantic settings resolved through UsesAnsiColors.
     */
    protected $_config = [
        'columns' => '',
        'headers' => [],
        'title' => '',
        'showTitle' => false,
        'border' => ['exterior' => 'light', 'interior' => 'light'],
        'truncate' => '',
        'fields' => [],
        'colors' => [
            'title' => 'white',
            'border' => [
                'horizontal' => 'gray',
                'vertical' => 'gray',
                'corners' => 'gray',
                'intersections' => 'gray',
            ],
        ],
    ];

    public function __construct(?array $config = null)
    {
        $this->__configConstruct();
        $this->initializeAnsiColors();

        parent::__construct();

        if (Arr::is($config)) {
            $this->config($config);
        }
    }

    /**
     * Get or set table content.
     *
     * @param mixed|null $content
     * @return mixed
     */
    public function content($content = null)
    {
        if (Val::isNotNull($content)) {
            $this->_content = Arr::toArray($content);
        }

        return $this->_content;
    }

    /**
     * Backwards-compatible static renderer.
     */
    public static function render(
        array $headers,
        array $rows,
        array $options = []
    ): string {
        $table = new self();

        return $table->renderTable($headers, $rows, $options);
    }

    /**
     * Render the configured headers and stored content.
     *
     * This provides a configuration-driven usage pattern similar
     * to HTML\Table without removing the existing static API.
     */
    public function renderConfigured(array $options = []): string
    {
        $headers = $this->config('headers') ?? [];

        return $this->renderTable(
            Arr::is($headers) ? $headers : [],
            $this->content(),
            $options
        );
    }

    /**
     * Render a CLI table.
     */
    public function renderTable(
        array $headers,
        array $rows,
        array $options = []
    ): string {
        $headers = Dev::apply('_in', $headers);
        $rows = Dev::apply('_in', $rows);
        $options = Dev::apply('_in', $options);

        Dev::do('_before', [$headers, $rows, $options, $this]);

        $options = Arr::make($options);

        $padding = (int)Num::max(
            0,
            $options->hasKey('padding')
                ? (int)$options['padding']
                : 1
        );

        $borderStyles = Arr::make(
            $options->hasKey('border') ? (array)$options['border'] : (array)($this->config('border') ?? [])
        );
        $exteriorStyle = (string)($borderStyles['exterior'] ?? 'light');
        $interiorStyle = (string)($borderStyles['interior'] ?? 'light');
        $title = (string)($options->hasKey('title') ? $options['title'] : ($this->config('title') ?? ''));
        $showTitle = (bool)($options->hasKey('showTitle') ? $options['showTitle'] : ($this->config('showTitle') ?? false));
        $title = $showTitle ? $title : '';

        $align = Arr::make(
            $options->hasKey('align')
                ? (array)$options['align']
                : []
        );

        // $rowCount = Arr::size($rows);
        $colCount = Arr::size($headers);

        foreach ($rows as $row) {
            $colCount = (int)Num::max(
                $colCount,
                Arr::size($row)
            );
        }

        $headers = self::normalizeRow($headers, $colCount);

        $normalizedRows = Arr::make();

        foreach ($rows as $row) {
            $normalizedRows->push(
                self::normalizeRow($row, $colCount)
            );
        }

        // Determine visible column widths, excluding ANSI codes.
        $widths = array_fill(0, $colCount, 0);

        for ($i = 0; $i < $colCount; $i++) {
            $widths[$i] = (int)Num::max(
                $widths[$i],
                TerminalText::visibleWidth((string)$headers[$i])
            );
        }

        foreach ($normalizedRows as $row) {
            for ($i = 0; $i < $colCount; $i++) {
                $widths[$i] = (int)Num::max(
                    $widths[$i],
                    TerminalText::visibleWidth((string)$row[$i])
                );
            }
        }

        if ($colCount > 0 && $title !== '') {
            $widths[0] = (int)Num::max($widths[0], TerminalText::visibleWidth($title) + 4);
        }

        $lines = Arr::make();

        if ($colCount > 0) {
            $lines->push(
                $this->borderLine($widths, $padding, 'top', $exteriorStyle, $interiorStyle, $title)
            );

            if ($headers) {
                $lines->push(
                    $this->rowLine($headers, $widths, $padding, $align, $exteriorStyle, $interiorStyle)
                );

                $lines->push(
                    $this->borderLine($widths, $padding, 'middle', $exteriorStyle, $interiorStyle)
                );
            }

            foreach ($normalizedRows as $row) {
                $lines->push(
                    $this->rowLine($row, $widths, $padding, $align, $exteriorStyle, $interiorStyle)
                );
            }

            $lines->push(
                $this->borderLine($widths, $padding, 'bottom', $exteriorStyle, $interiorStyle)
            );
        }

        $output = $lines->join(PHP_EOL)->val();

        $output = Dev::apply('_out', $output);

        $this->trigger(
            Event::PROCESSED,
            new Meta(data: $output)
        );

        Dev::do('_after', [$output, $this]);

        return $output;
    }

    /**
     * Backwards-compatible visible-width helper.
     */
    public static function visibleWidth(string $text): int
    {
        return TerminalText::visibleWidth($text);
    }

    /**
     * Normalize a row to the table's column count.
     */
    protected static function normalizeRow(
        array $row,
        int $colCount
    ): array {
        $values = Arr::make($row)->values();

        for ($i = $values->count(); $i < $colCount; $i++) {
            $values->push('');
        }

        return $values->val();
    }

    /**
     * Resolve a border color setting.
     *
     * A single string applies to every border component.
     * An array permits component-specific colors and styles.
     */
    protected function borderColor(string $component): mixed
    {
        $border = $this->colorSetting('border');

        if (Arr::is($border)) {
            return $border[$component] ?? null;
        }

        return $border;
    }

    /**
     * Render a table boundary.
     *
     * Positions:
     * - top:    ┌────┬────┐
     * - middle: ├────┼────┤
     * - bottom: └────┴────┘
     */
    protected function borderLine(
        array $widths,
        int $padding,
        string $position = 'middle',
        string $exteriorStyle = 'light',
        string $interiorStyle = 'light',
        string $title = ''
    ): string {
        if (empty($widths)) {
            return '';
        }

        $horizontalStyle = $position === 'middle' ? $interiorStyle : $exteriorStyle;
        $horizontal = BorderChars::styled('horizontal', $horizontalStyle);

        $left = match ($position) {
            'top' => BorderChars::styled('top_left', $exteriorStyle),
            'bottom' => BorderChars::styled('bottom_left', $exteriorStyle),
            default => BorderChars::styled('left', $interiorStyle),
        };

        $right = match ($position) {
            'top' => BorderChars::styled('top_right', $exteriorStyle),
            'bottom' => BorderChars::styled('bottom_right', $exteriorStyle),
            default => BorderChars::styled('right', $interiorStyle),
        };

        $intersection = match ($position) {
            'top' => BorderChars::styled('top', $interiorStyle),
            'bottom' => BorderChars::styled('bottom', $interiorStyle),
            default => BorderChars::styled('cross', $interiorStyle),
        };

        $horizontalColor = $this->borderColor('horizontal');
        $verticalColor = $this->borderColor('corners');
        $intersectionColor = $this->borderColor('intersections');

        $parts = Arr::make();

        foreach ($widths as $width) {
            $length = (int)Num::make($padding)
                ->times(2)
                ->plus($width)
                ->int();

            $parts->push(
                $this->colorizeComponent(
                    Str::make($horizontal)
                        ->repeat($length)
                        ->val(),
                    $horizontalColor
                )
            );
        }

        $titleSegment = '';
        if ($title !== '' && $position === 'top') {
            $titleSegment = $this->colorizeComponent($horizontal, $horizontalColor)
                . $this->colorizeComponent('[', $verticalColor)
                . $this->colorizeComponent(' ' . $title . ' ', $this->colorSetting('title'))
                . $this->colorizeComponent(']', $verticalColor)
                . $this->colorizeComponent($horizontal, $horizontalColor);

            $firstLength = (int)Num::make($padding)->times(2)->plus($widths[0])->int();
            $remaining = max(0, $firstLength - TerminalText::visibleWidth(
                $horizontal . '[ ' . $title . ' ]' . $horizontal
            ));
            $parts[0] = $this->colorizeComponent(
                Str::make($horizontal)->repeat($remaining)->val(),
                $horizontalColor
            );
        }

        return $this->colorizeComponent($left, $verticalColor)
            . $titleSegment
            . $parts->join(
                $this->colorizeComponent($intersection, $intersectionColor)
            )->val()
            . $this->colorizeComponent($right, $verticalColor);
    }

    /**
     * Render a table row.
     */
    protected function rowLine(
        array $row,
        array $widths,
        int $padding,
        Arr $align,
        string $exteriorStyle = 'light',
        string $interiorStyle = 'light'
    ): string {
        $parts = Arr::make();

        foreach ($row as $index => $cell) {
            $text = (string)$cell;

            $visible = TerminalText::visibleWidth($text);

            $width = $widths[$index];

            $alignment = $align->hasKey($index)
                ? (string)$align[$index]
                : 'left';

            $text = TerminalText::pad(
                $text,
                $width,
                $alignment
            );

            $parts->push(
                Str::make(' ')
                    ->repeat($padding)
                    ->append($text)
                    ->append(
                        Str::make(' ')->repeat($padding)
                    )
                    ->val()
            );
        }

        $outerVertical = BorderChars::styled('vertical', $exteriorStyle);
        $innerVertical = BorderChars::styled('vertical', $interiorStyle);
        $verticalColor = $this->borderColor('vertical');

        return $this->colorizeComponent($outerVertical, $verticalColor)
            . $parts->join($this->colorizeComponent($innerVertical, $verticalColor))->val()
            . $this->colorizeComponent($outerVertical, $verticalColor);
    }
}
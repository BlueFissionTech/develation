<?php

namespace BlueFission\Cli\Output\Elements;

use BlueFission\Obj;
use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\Str;
use BlueFission\Val;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Output\Support\Border;
use BlueFission\Cli\Output\Support\UsesAnsiColors;
use BlueFission\Cli\Output\Support\TerminalText;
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

        // Extend the table's outer width for a long title without changing
        // any cell or column dimensions.
        $baseWidth = array_sum($widths)
            + ($padding * 2 * $colCount)
            + Num::max(0, $colCount - 1);
        $extraWidth = $title !== '' && $exteriorStyle !== 'none'
            ? Num::max(0, TerminalText::visibleWidth($title) + 5 - $baseWidth)
            : 0;

        $lines = Arr::make();

        if ($colCount > 0) {
            $lines->push(
                $this->borderLine($widths, $padding, 'top', $exteriorStyle, $interiorStyle, $title, $extraWidth)
            );

            if ($headers) {
                $lines->push(
                    $this->rowLine($headers, $widths, $padding, $align, $exteriorStyle, $interiorStyle, $extraWidth)
                );

                $lines->push(
                    $this->borderLine($widths, $padding, 'middle', $exteriorStyle, $interiorStyle, '', $extraWidth)
                );
            }

            foreach ($normalizedRows as $row) {
                $lines->push(
                    $this->rowLine($row, $widths, $padding, $align, $exteriorStyle, $interiorStyle, $extraWidth)
                );
            }

            $lines->push(
                $this->borderLine($widths, $padding, 'bottom', $exteriorStyle, $interiorStyle, '', $extraWidth)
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

        for ($i = $values->size(); $i < $colCount; $i++) {
            $values->push('');
        }

        return $values->val();
    }

    /**
     * Render a table boundary through the shared Border renderer.
     */
    protected function borderLine(
        array $widths,
        int $padding,
        string $position = 'middle',
        string $exteriorStyle = 'light',
        string $interiorStyle = 'light',
        string $title = '',
        int $extraWidth = 0
    ): string {
        $border = new Border($this->colorConfiguration()['border'] ?? []);

        return $border->horizontal(
            $widths,
            $padding,
            $position,
            $exteriorStyle,
            $interiorStyle,
            $title,
            $this->colorSetting('title'),
            $extraWidth
        );
    }

    /**
     * Render a table row using the shared vertical border renderer.
     */
    protected function rowLine(
        array $row,
        array $widths,
        int $padding,
        Arr $align,
        string $exteriorStyle = 'light',
        string $interiorStyle = 'light',
        int $extraWidth = 0
    ): string {
        $parts = Arr::make();

        foreach ($row as $index => $cell) {
            $text = (string)$cell;
            $alignment = $align->hasKey($index)
                ? (string)$align[$index]
                : 'left';

            $text = TerminalText::pad($text, $widths[$index], $alignment);

            $parts->push(
                Str::make(' ')
                    ->repeat($padding)
                    ->append($text)
                    ->append(Str::make(' ')->repeat($padding))
                    ->val()
            );
        }

        $border = new Border($this->colorConfiguration()['border'] ?? []);

        return $border->vertical($exteriorStyle)
            . $parts->join($border->vertical($interiorStyle))->val()
            . str_repeat(' ', max(0, $extraWidth))
            . $border->vertical($exteriorStyle);
    }
}
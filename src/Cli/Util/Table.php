
<?php
namespace BlueFission\Cli\Util;

use BlueFission\Obj;
use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\Str;
use BlueFission\Val;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Cli\Util\Support\BorderChars;
use BlueFission\DevElation as Dev;

class Table extends Obj implements IConfigurable
{
    use UsesAnsiColors, Configurable;

    use Configurable {
        Configurable::__construct as private __configConstruct;
    }

    // property to store the configurations
    protected $_config = [
        'columns' => '',
        'headers' => [],
        'truncate' => '',
        'fields' => [],
        'colors' => []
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

    public static function render(
        array $headers,
        array $rows,
        array $options = []
    ): string {
        $table = new self();
        return $table->renderTable($headers, $rows, $options);
    }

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
            $options->hasKey('padding') ? (int)$options['padding'] : 1
        );

        $align = Arr::make(
            $options->hasKey('align')
                ? (array)$options['align']
                : []
        );

        $rowCount = Arr::size($rows);
        $colCount = Arr::size($headers);

        for ($i = 0; $i < $rowCount; $i++) {
            $colCount = (int)Num::max(
                $colCount,
                Arr::size($rows[$i])
            );
        }

        $headers = self::normalizeRow($headers, $colCount);

        $normalizedRows = Arr::make();

        foreach ($rows as $row) {
            $normalizedRows->push(
                self::normalizeRow($row, $colCount)
            );
        }

        // Calculate visible column widths.
        $widths = array_fill(0, $colCount, 0);

        for ($i = 0; $i < $colCount; $i++) {
            $widths[$i] = (int)Num::max(
                $widths[$i],
                Str::len(Ansi::strip((string)$headers[$i]))
            );
        }

        foreach ($normalizedRows as $row) {
            for ($i = 0; $i < $colCount; $i++) {
                $widths[$i] = (int)Num::max(
                    $widths[$i],
                    Str::len(Ansi::strip((string)$row[$i]))
                );
            }
        }

        $lines = Arr::make();

        if ($colCount > 0) {
            // Top boundary.
            $lines->push(
                self::borderLine($widths, $padding, 'top')
            );

            // Header and separator.
            if ($headers) {
                $lines->push(
                    self::rowLine($headers, $widths, $padding, $align)
                );

                $lines->push(
                    self::borderLine($widths, $padding, 'middle')
                );
            }

            // Data rows.
            foreach ($normalizedRows as $row) {
                $lines->push(
                    self::rowLine($row, $widths, $padding, $align)
                );
            }

            // Bottom boundary.
            $lines->push(
                self::borderLine($widths, $padding, 'bottom')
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
     * Render a table boundary.
     *
     * Positions:
     * - top:    ┌────┬────┐
     * - middle: ├────┼────┤
     * - bottom: └────┴────┘
     */
    protected static function borderLine(
        array $widths,
        int $padding,
        string $position = 'middle'
    ): string {
        if (empty($widths)) {
            return '';
        }

        $horizontal = BorderChars::char('horizontal');

        $left = match ($position) {
            'top' => BorderChars::char('top_left'),
            'bottom' => BorderChars::char('bottom_left'),
            default => BorderChars::char('left'),
        };

        $right = match ($position) {
            'top' => BorderChars::char('top_right'),
            'bottom' => BorderChars::char('bottom_right'),
            default => BorderChars::char('right'),
        };

        $intersection = match ($position) {
            'top' => BorderChars::char('top'),
            'bottom' => BorderChars::char('bottom'),
            default => BorderChars::char('cross'),
        };

        $parts = Arr::make();

        foreach ($widths as $width) {
            $length = (int)Num::make($padding)
                ->times(2)
                ->plus($width)
                ->int();

            $parts->push(
                Str::make($horizontal)
                    ->repeat($length)
                    ->val()
            );
        }

        return Str::make($left)
            ->append($parts->join($intersection))
            ->append($right)
            ->val();
    }

    protected static function rowLine(
        array $row,
        array $widths,
        int $padding,
        Arr $align
    ): string {
        $parts = Arr::make();

        foreach ($row as $index => $cell) {
            $text = (string)$cell;

            $visible = Str::len(
                Ansi::strip($text)
            );

            $width = $widths[$index];

            $space = (int)Num::max(
                0,
                Num::make($width)->minus($visible)->val()
            );

            $alignment = $align->hasKey($index)
                ? $align[$index]
                : 'left';

            if ($alignment === 'right') {
                $text = Str::make(' ')
                    ->repeat($space)
                    ->append($text)
                    ->val();

            } elseif ($alignment === 'center') {
                $left = Num::make($space)->by(2)->int();

                $right = Num::make($space)
                    ->minus($left)
                    ->int();

                $text = Str::make(' ')
                    ->repeat($left)
                    ->append($text)
                    ->append(
                        Str::make(' ')->repeat($right)
                    )
                    ->val();

            } else {
                $text = Str::make($text)
                    ->append(
                        Str::make(' ')->repeat($space)
                    )
                    ->val();
            }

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

        $vertical = BorderChars::char('vertical');

        return Str::make($vertical)
            ->append($parts->join($vertical))
            ->append($vertical)
            ->val();
    }
}

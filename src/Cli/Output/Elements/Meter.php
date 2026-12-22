<?php
namespace BlueFission\Cli\Output\Elements;

use BlueFission\Obj;
use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\Str;
use BlueFission\DataTypes;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Output\Support\ManagesUtilityState;
use BlueFission\Cli\Output\Support\UsesAnsiColors;
use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Cli\Output\Support\BlockChars;
use BlueFission\DevElation as Dev;

class Meter extends Obj implements IConfigurable
{
    use ManagesUtilityState, UsesAnsiColors, Configurable;

    protected $_defaults = [
        'colors' => [
            'filled' => 'yellow',
            'reserve' => 'yellow',
            'boundary' => 'red',
            'overflow' => 'red',
        ]
    ];

    public function __construct(
        int $total = 100,
        int $width = 7,
        int $overflowWidth = 3,
        ?string $filledChar = null,
        ?string $remainingChar = null,
        ?string $boundaryChar = null,
        ?array $config = null
    ) {
        parent::__construct(
            data: [
                'total' => 100,
                'current' => 0,
                'width' => 7,
                'overflowWidth' => 3,
                'filledChar' => '',
                'remainingChar' => '',
                'boundaryChar' => '',
                'showOverflow' => true,
                'showPercent' => true,
                'showCount' => false,
            ],
            types: [
                'total' => DataTypes::INTEGER,
                'current' => DataTypes::INTEGER,
                'width' => DataTypes::INTEGER,
                'overflowWidth' => DataTypes::INTEGER,
                'filledChar' => DataTypes::STRING,
                'remainingChar' => DataTypes::STRING,
                'boundaryChar' => DataTypes::STRING,
                'showOverflow' => DataTypes::BOOLEAN,
                'showPercent' => DataTypes::BOOLEAN,
                'showCount' => DataTypes::BOOLEAN,
            ]
        );
        $this->initializeConfigurable($config);
        $this->initializeAnsiColors();

        $total = Dev::apply('_in', $total);
        $width = Dev::apply('_in', $width);
        $overflowWidth = Dev::apply('_in', $overflowWidth);

        $filledChar = Dev::apply('_in', $filledChar)
            ?? BlockChars::char('filled');

        $remainingChar = Dev::apply('_in', $remainingChar)
            ?? BlockChars::char('remaining');

        $boundaryChar = Dev::apply('_in', $boundaryChar)
            ?? BlockChars::char('boundary');

        $this->setValue('total', (int)Num::max(0, $total));
        $this->setValue('current', 0);
        $this->setValue('width', (int)Num::max(1, $width));
        $this->setValue('overflowWidth', (int)Num::max(0, $overflowWidth));

        $this->setValue('filledChar', $filledChar);
        $this->setValue('remainingChar', $remainingChar);
        $this->setValue('boundaryChar', $boundaryChar);

        $this->setValue('showOverflow', true);
        $this->setValue('showPercent', true);
        $this->setValue('showCount', false);

        $this->behavior(new Action(Action::UPDATE), function ($behavior, $args) {
            $meta = $this->behaviorMeta($args);
            $data = $this->behaviorData($args);

            foreach ([
                'total',
                'current',
                'width',
                'overflowWidth',
            ] as $key) {
                if ($data->hasKey($key)) {
                    $value = (int)$data[$key];

                    $minimum = $key === 'width' ? 1 : 0;

                    $this->setValue(
                        $key,
                        (int)Num::max($minimum, $value)
                    );
                }
            }

            foreach ([
                'filledChar',
                'remainingChar',
                'boundaryChar',
            ] as $key) {
                if ($data->hasKey($key)) {
                    $this->setValue($key, (string)$data[$key]);
                }
            }

            foreach ([
                'showOverflow',
                'showPercent',
                'showCount',
            ] as $key) {
                if ($data->hasKey($key)) {
                    $this->setValue($key, (bool)$data[$key]);
                }
            }

            $this->trigger(Event::CHANGE, $meta);
        });

        $this->behavior(new Action(Action::PROCESS), function () {
            $output = $this->render();

            $this->trigger(
                Event::PROCESSED,
                new Meta(data: $output)
            );
        });
    }

    public function setTotal(int $total): self
    {
        $this->perform(
            new Action(Action::UPDATE),
            new Meta(data: ['total' => $total])
        );

        return $this;
    }

    public function setCurrent(int $current): self
    {
        $this->perform(
            new Action(Action::UPDATE),
            new Meta(data: ['current' => $current])
        );

        return $this;
    }

    public function advance(int $step = 1): self
    {
        return $this->setCurrent(
            (int)$this->getValue('current') + $step
        );
    }

    public function width(int $width): self
    {
        $this->perform(
            new Action(Action::UPDATE),
            new Meta(data: ['width' => $width])
        );

        return $this;
    }

    public function overflowWidth(int $width): self
    {
        $this->perform(
            new Action(Action::UPDATE),
            new Meta(data: ['overflowWidth' => $width])
        );

        return $this;
    }

    public function showOverflow(bool $show): self
    {
        $this->perform(
            new Action(Action::UPDATE),
            new Meta(data: ['showOverflow' => $show])
        );

        return $this;
    }

    public function showPercent(bool $show): self
    {
        $this->perform(
            new Action(Action::UPDATE),
            new Meta(data: ['showPercent' => $show])
        );

        return $this;
    }

    public function showCount(bool $show): self
    {
        $this->perform(
            new Action(Action::UPDATE),
            new Meta(data: ['showCount' => $show])
        );

        return $this;
    }

    public function render(?int $current = null): string
    {
        Dev::do('_before', [$this, $current]);

        if ($current !== null) {
            $this->setCurrent($current);
        }

        $total = (int)$this->getValue('total');
        $currentValue = (int)$this->getValue('current');

        $width = (int)$this->getValue('width');
        $overflowWidth = (int)$this->getValue('overflowWidth');

        $filledChar = (string)$this->getValue('filledChar');
        $remainingChar = (string)$this->getValue('remainingChar');
        $boundaryChar = (string)$this->getValue('boundaryChar');

        $showOverflow = (bool)$this->getValue('showOverflow');

        // Calculate rated capacity.
        $progress = $total > 0
            ? Num::min(1, Num::max(0, $currentValue / $total))
            : 0;

        $filled = (int)floor($progress * $width);
        $remaining = $width - $filled;

        // Build the main capacity segment.
        $bar = $this->colorizeComponent(
            Str::repeat($filledChar, $filled),
            $this->colorSetting('filled')
        ) . Ansi::dim(
            Str::repeat($remainingChar, $remaining)
        );

        // Calculate and render overflow.
        if ($showOverflow && $overflowWidth > 0 && $total > 0) {
            $overflow = Num::max(0, $currentValue - $total);
            $hasOverflow = $overflow > 0;

            $overflowProgress = Num::min(1, $overflow / $total);

            $overflowFilled = (int)Num::floor(
                $overflowProgress * $overflowWidth
            );

            $overflowRemaining = $overflowWidth - $overflowFilled;

            // The boundary is active red when overflowing,
            // otherwise it remains visible but dimmed.
            $boundary = $hasOverflow
                ? $this->colorizeComponent(
                    $boundaryChar,
                    $this->colorSetting('boundary')
                )
                : Ansi::dim($boundaryChar);

            $bar .= $boundary;

            // Filled overflow cells use the configured overflow color.
            $bar .= $this->colorizeComponent(
                Str::repeat($filledChar, $overflowFilled),
                $this->colorSetting('overflow')
            );

            // Remaining overflow cells retain the overflow color,
            // but are dimmed to distinguish them from filled cells.
            $bar .= $this->colorizeComponent(
                Str::repeat($remainingChar, $overflowRemaining),
                [
                    'color' => Arr::is($this->colorSetting('overflow'))
                        ? ($this->colorSetting('overflow')['color'] ?? null)
                        : $this->colorSetting('overflow'),
                    'styles' => ['dim'],
                ]
            );
        }

        $parts = [$bar];

        // Percentage can exceed 100% when overflow is present.
        if ($this->getValue('showPercent')) {
            $percent = $total > 0
                ? (int)Num::round(($currentValue / $total) * 100)
                : 0;

            $parts[] = $percent . '%';
        }

        if ($this->getValue('showCount')) {
            $parts[] = '(' . $currentValue . '/' . $total . ')';
        }

        $output = Arr::join($parts, ' ');

        $output = Dev::apply('_out', $output);

        $this->trigger(
            Event::PROCESSED,
            new Meta(data: $output)
        );

        Dev::do('_after', [$output, $this]);

        return $output;
    }
}

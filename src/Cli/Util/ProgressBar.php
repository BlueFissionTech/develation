<?php
namespace BlueFission\Cli\Util;

use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\Obj;
use BlueFission\Str;
use BlueFission\Val;
use BlueFission\DataTypes;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Util\Support\ManagesUtilityState;
use BlueFission\Cli\Util\Support\UsesAnsiColors;
use BlueFission\Cli\Util\Support\BlockChars;
use BlueFission\DevElation as Dev;

class ProgressBar extends Obj implements IConfigurable
{
    use ManagesUtilityState, UsesAnsiColors, Configurable;

    use Configurable {
        Configurable::__construct as private __configConstruct;
    }

    // property to store the configurations
    protected $_config = [
        'colors' => [
            'fill' => 'cyan',
            'pending' => 'gray',
            'empty' => 'gray',
            'delimiter' => 'gray',
        ]
    ];

    protected $_data = [
        'total' => 0,
        'current' => 0,
        'width' => 40,
        'fillChar' => '#', // TODO: use unicode ▓ when available
        'emptyChar' => '-', // TODO: use unicode ░ when available
        'pendingChar' => '=', // TODO: use unicode ▒ when available
        'activeChar' => '>', // TODO: use unicode ▓ when available
        'showPercent' => true,
        'showCount' => true,
    ];

    protected $_types = [
        'total' => DataTypes::INTEGER,
        'current' => DataTypes::INTEGER,
        'width' => DataTypes::INTEGER,
        'fillChar' => DataTypes::STRING,
        'emptyChar' => DataTypes::STRING,
        'pendingChar' => DataTypes::STRING,
        'activeChar' => DataTypes::STRING,
        'showPercent' => DataTypes::BOOLEAN,
        'showCount' => DataTypes::BOOLEAN,
    ];

    public function __construct(int $total, int $width = 40, ?string $fillChar = null, ?string $emptyChar = null, ?string $pendingChar = null, ?string $activeChar = null, ?array $config = null)
    {
        $this->__configConstruct();
        parent::__construct();

        if (Arr::is($config)) {
            $this->config($config);
        }

        $total = Dev::apply('_in', $total);
        $width = Dev::apply('_in', $width);
        $fillChar = Dev::apply('_in', $fillChar) ?? BlockChars::char('full');
        $emptyChar = Dev::apply('_in', $emptyChar) ?? BlockChars::char('light');
        $pendingChar = Dev::apply('_in', $pendingChar) ?? BlockChars::char('medium');
        $activeChar = Dev::apply('_in', $activeChar) ?? BlockChars::char('dark');

        $this->setValue('total', (int)Num::max(0, $total));
        $this->setValue('current', 0);
        $this->setValue('width', (int)Num::max(1, $width));
        $this->setValue('fillChar', $fillChar);
        $this->setValue('emptyChar', $emptyChar);
        $this->setValue('pendingChar', $pendingChar);
        $this->setValue('activeChar', $activeChar);

        $this->behavior(new Action(Action::UPDATE), function ($behavior, $args) {
            $meta = $this->behaviorMeta($args);
            $data = $this->behaviorData($args);
            if ($data->hasKey('total')) {
                $this->setValue('total', (int)Num::max(0, (int)$data['total']));
            }
            if ($data->hasKey('current')) {
                $this->setValue('current', (int)Num::max(0, (int)$data['current']));
            }
            if ($data->hasKey('pending')) {
                $this->setValue('pending', (int)Num::max(0, (int)$data['pending']));
            }
            if ($data->hasKey('width')) {
                $this->setValue('width', (int)Num::max(1, (int)$data['width']));
            }
            if ($data->hasKey('showPercent')) {
                $this->setValue('showPercent', (bool)$data['showPercent']);
            }
            if ($data->hasKey('showCount')) {
                $this->setValue('showCount', (bool)$data['showCount']);
            }
            $this->trigger(Event::CHANGE, $meta);
        });

        $this->behavior(new Action(Action::PROCESS), function ($behavior, $args) {
            $output = $this->render();
            $this->trigger(Event::PROCESSED, new Meta(data: $output));
        });
    }

    public function setTotal(int $total): self
    {
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['total' => $total]));
        return $this;
    }

    public function setCurrent(int $current): self
    {
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['current' => $current]));
        return $this;
    }

    public function setPending(int $pending): self
    {
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['pending' => $pending]));
        return $this;
    }

    public function advance(int $step = 1): self
    {
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['current' => $this->getValue('current') + $step]));
        return $this;
    }

    public function showPercent(bool $show): self
    {
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['showPercent' => $show]));
        return $this;
    }

    public function showCount(bool $show): self
    {
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['showCount' => $show]));
        return $this;
    }

    public function render(?int $current = null): string
    {
        Dev::do('_before', [$this, $current]);
        if (Val::isNotNull($current)) {
            $this->setCurrent($current);
        }

        $total = (int)$this->getValue('total');
        $currentValue = (int)$this->getValue('current');
        $bufferedValue = (int)$this->getValue('pending');
        $width = (int)$this->getValue('width');

        $progress = 0.0;
        if ($total > 0) {
            $progress = Num::min(1, Num::make($currentValue)->by($total)->val());
        }

        // TODO: Render the pending and active portions of the progress bar
        $staged = $progress;
        if ($total > 0) {
            $staged = Num::min(1, Num::make($bufferedValue)->by($total)->val());
        }

        $filled = Num::make($progress)->times($width)->int();
        $pending = max(0, (int)floor($staged * $width) - $filled);
        $pending = min($pending, max(0, $width - $filled));
        $empty = max(0, $width - $filled - $pending);

        $fill = $this->colorizeComponent(
            (string)$this->getValue('fillChar'),
            $this->colorSetting('fill', 'cyan')
        );
        $pendingText = $this->colorizeComponent(
            (string)$this->getValue('pendingChar'),
            $this->colorSetting('pending', 'gray')
        );
        $emptyText = $this->colorizeComponent(
            (string)$this->getValue('emptyChar'),
            $this->colorSetting('empty', 'gray')
        );
        $left = $this->colorizeComponent('[', $this->colorSetting('delimiter', 'gray'));
        $right = $this->colorizeComponent(']', $this->colorSetting('delimiter', 'gray'));

        $bar = $left
            . str_repeat($fill, max(0, $filled))
            . str_repeat($pendingText, max(0, $pending))
            . str_repeat($emptyText, max(0, $empty))
            . $right;

        $parts = Arr::make([$bar]);

        if ($this->getValue('showPercent')) {
            $percent = Num::make($progress)->times(100)->round()->val();
            $parts->push(str_pad((string)$percent, 3, ' ', STR_PAD_LEFT) . '%');
        }

        if ($this->getValue('showCount')) {
            $parts->push(Str::make('(')
                ->append(Num::min($currentValue, $total))
                ->append('/')
                ->append($total)
                ->append(')')
                ->val()
            );
        }

        $output = $parts->join(' ')->val();
        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);
        return $output;
    }
}
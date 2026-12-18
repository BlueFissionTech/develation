<?php
namespace BlueFission\Cli\Output\Elements;

use BlueFission\Obj;
use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\Str;
use BlueFission\Val;
use BlueFission\DataTypes;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Cli\Output\Support\ManagesUtilityState;
use BlueFission\Cli\Output\Support\UsesAnsiColors;
use BlueFission\Cli\Output\Support\BlockChars;
use BlueFission\DevElation as Dev;

class Spinner extends Obj implements IConfigurable
{
    use ManagesUtilityState, UsesAnsiColors, Configurable;

    use Configurable {
        Configurable::__construct as private __configConstruct;
    }

    // property to store the configurations
    protected $_config = [
        'colors' => [
            'spinner' => 'magenta',
        ]
    ];

    protected $_data = [
        'label' => '',
        'frames' => [],
        'index' => 0,
        'intervalMs' => 120,
        'running' => false,
        'lastTick' => 0.0,
    ];

    protected $_types = [
        'label' => DataTypes::STRING,
        'frames' => DataTypes::ARRAY,
        'index' => DataTypes::INTEGER,
        'intervalMs' => DataTypes::INTEGER,
        'running' => DataTypes::BOOLEAN,
        'lastTick' => DataTypes::NUMBER,
    ];

    public function __construct(string $label = '', ?array $frames = null, int $intervalMs = 120, ?array $config = null)
    {
        $this->__configConstruct();
        $this->initializeAnsiColors();
        parent::__construct();

        if (Arr::is($config)) {
            $this->config($config);
        }

        $label = Dev::apply('_in', $label);
        $frames = Dev::apply('_in', $frames) ?? BlockChars::frames();
        $intervalMs = Dev::apply('_in', $intervalMs);

        $this->setValue('label', (string)$label);
        $this->setValue('frames', Arr::is($frames) ? $frames : $this->_data['frames']);
        $this->setValue('intervalMs', (int)Num::max(10, (int)$intervalMs));
        $this->setValue('index', 0);
        $this->setValue('running', false);
        $this->setValue('lastTick', 0.0);

        $this->behavior(new Action(Action::START), function () {
            $this->setValue('running', true);
            $this->setValue('lastTick', $this->timestampMs());
            $this->trigger(Event::STARTED);
        });

        $this->behavior(new Action(Action::STOP), function () {
            $this->setValue('running', false);
            $this->trigger(Event::STOPPED);
        });

        $this->behavior(new Action(Action::UPDATE), function ($behavior, $args) {
            $meta = $this->behaviorMeta($args);
            $data = $this->behaviorData($args);
            if ($data->hasKey('label')) {
                $this->setValue('label', (string)$data['label']);
            }
            if ($data->hasKey('frames') && Arr::is($data['frames'])) {
                $this->setValue('frames', $data['frames']);
                $this->setValue('index', 0);
            }
            if ($data->hasKey('intervalMs')) {
                $this->setValue('intervalMs', (int)Num::max(10, (int)$data['intervalMs']));
            }
            $this->trigger(Event::CHANGE, $meta);
        });

        $this->behavior(new Action(Action::PROCESS), function () {
            $output = $this->render();
            $this->trigger(Event::PROCESSED, new Meta(data: $output));
        });
    }

    public function start(): self
    {
        $this->perform(new Action(Action::START));
        return $this;
    }

    public function stop(): self
    {
        $this->perform(new Action(Action::STOP));
        return $this;
    }

    public function label(string $label): self
    {
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['label' => $label]));
        return $this;
    }

    public function frames(array $frames): self
    {
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['frames' => $frames]));
        return $this;
    }

    public function interval(int $intervalMs): self
    {
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['intervalMs' => $intervalMs]));
        return $this;
    }

    public function tick(?float $nowMs = null): string
    {
        $nowMs = Dev::apply('_in', $nowMs);
        if (!$this->getValue('running')) {
            $this->start();
        }

        $now = Val::isNotNull($nowMs) ? (float)$nowMs : $this->timestampMs();
        $lastTick = (float)$this->getValue('lastTick');
        $interval = (int)$this->getValue('intervalMs');

        if ($lastTick <= 0 || ($now - $lastTick) >= $interval) {
            $this->advance();
            $this->setValue('lastTick', $now);
        }

        $output = $this->render();
        $output = Dev::apply('_out', $output);
        Dev::do('_after', [$output, $this]);
        return $output;
    }

    public function render(): string
    {
        Dev::do('_before', [$this]);
        $label = (string)$this->getValue('label');
        $frame = $this->colorizeComponent(
            $this->frame(),
            $this->colorSetting('spinner')
        );

        $output = Str::make($label)->append(' ')
            ->append($frame)
            ->trim()
            ->val();
        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);
        return $output;
    }

    public function frame(): string
    {
        $frames = Arr::make($this->getValue('frames'));
        if ($frames->isEmpty()) {
            return '';
        }

        $index = (int)$this->getValue('index');
        $frame = $frames[$index % $frames->size()] ?? '';
        return (string)$frame;
    }

    public function advance(): self
    {
        $frames = Arr::make($this->getValue('frames'));
        $count = $frames->size();
        $index = (int)$this->getValue('index');
        $index = $count > 0 ? Num::make($index)
            ->plus(1)
            ->int() % $count : 0;
        $this->setValue('index', $index);
        $this->trigger(Event::CHANGE);
        return $this;
    }

    protected function timestampMs(): float
    {
        return Num::make(microtime(true))->times(1000)->val();
    }
}

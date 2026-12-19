<?php
namespace BlueFission\Cli\Output;

use BlueFission\Cli\Output\Support\ManagesUtilityState;
use BlueFission\Obj;
use BlueFission\Num;
use BlueFission\DataTypes;
use BlueFission\Cli\Output\Support\Display;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\DevElation as Dev;

class Cursor extends Obj
{
    use ManagesUtilityState;

    /**
     * @var bool
     */
    protected $_lockDataType = true;

    /**
     * @var bool
     */
    protected $_immutable = true;

    protected $_data = [
        'x' => 1,
        'y' => 1,
        'visible' => true,
    ];

    protected $_types = [
        'x' => DataTypes::INTEGER,
        'y' => DataTypes::INTEGER,
        'visible' => DataTypes::BOOLEAN,
    ];

    public function __construct(int $x = 1, int $y = 1, bool $visible = true)
    {
        parent::__construct();

        $x = Dev::apply('_in', $x);
        $y = Dev::apply('_in', $y);
        $visible = Dev::apply('_in', $visible);

        $this->setValue('x', (int)Num::max(1, $x));
        $this->setValue('y', (int)Num::max(1, $y));
        $this->setValue('visible', $visible);

        $this->behavior(new Action(Action::UPDATE), function ($behavior, $args) {
            $meta = $this->behaviorMeta($args);
            $data = $this->behaviorData($args);
            if ($data->hasKey('x')) {
                $this->setValue('x', (int)Num::max(1, (int)$data['x']));
            }
            if ($data->hasKey('y')) {
                $this->setValue('y', (int)Num::max(1, (int)$data['y']));
            }
            if ($data->hasKey('visible')) {
                $this->setValue('visible', (bool)$data['visible']);
            }
            $this->trigger(Event::CHANGE, $meta);
        });

        $this->behavior(new Action(Action::SEND), function ($behavior, $args) {
            $this->trigger(Event::SENT, $args instanceof Meta ? $args : null);
        });
    }

    /** Return the cursor's horizontal position as a native integer. */
    public function x(): int
    {
        return (int)$this->field('x');
    }

    /** Return the cursor's vertical position as a native integer. */
    public function y(): int
    {
        return (int)$this->field('y');
    }

    /** Return whether the cursor is visible. */
    public function visible(): bool
    {
        return (bool)$this->field('visible');
    }

    public function moveTo(int $x, int $y): self
    {
        Dev::do('_before', [$this, $x, $y]);
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['x' => $x, 'y' => $y]));
        Dev::do('_after', [$this]);
        return $this;
    }

    public function show(): self
    {
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['visible' => true]));
        return $this;
    }

    public function hide(): self
    {
        $this->perform(new Action(Action::UPDATE), new Meta(data: ['visible' => false]));
        return $this;
    }

    public function renderPosition(): string
    {
        Dev::do('_before', [$this]);
        $output = Display::moveCursor((int)$this->getValue('x'), (int)$this->getValue('y'));
        $output = Dev::apply('_out', $output);
        $this->perform(new Action(Action::SEND), new Meta(data: $output));
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);

        return $output;
    }

    public function renderVisibility(): string
    {
        Dev::do('_before', [$this]);
        $output = $this->getValue('visible') ? Display::showCursor() : Display::hideCursor();
        $output = Dev::apply('_out', $output);
        $this->perform(new Action(Action::SEND), new Meta(data: $output));
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);

        return $output;
    }
}

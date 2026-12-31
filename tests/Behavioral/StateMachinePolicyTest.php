<?php

namespace BlueFission\Tests\Behavioral;

use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Behavioral\StateMachine;
use BlueFission\Obj;
use PHPUnit\Framework\TestCase;

class StateMachinePolicyProbe extends Obj
{
    use StateMachine;

    public function __construct()
    {
        parent::__construct();
        $this->initializeProgrammable();
        $this->behavior(new State(State::NORMAL));
        $this->behavior(new State(State::MAINTENANCE));
        $this->behavior('operate');
        $this->allows(State::NORMAL, 'operate');
    }
}

class StateMachinePolicyTest extends TestCase
{
    public function testStateTransitionsRemainAvailableUnderActionAllowlist(): void
    {
        $host = new StateMachinePolicyProbe();

        $host->perform(State::NORMAL);
        self::assertTrue($host->is(State::NORMAL));
        self::assertFalse($host->can('unlisted-action'));

        $host->perform(State::MAINTENANCE);
        self::assertTrue($host->is(State::MAINTENANCE));
    }
}

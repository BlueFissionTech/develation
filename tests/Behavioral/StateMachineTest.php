<?php

namespace BlueFission\\Tests\\Behavioral;

use BlueFission\\Behavioral\\Behaviors\\State;
use BlueFission\\Behavioral\\StateMachine;
use BlueFission\\Obj;
use PHPUnit\\Framework\\TestCase;

class StateMachineTest extends TestCase
{
    public function testDeniedBehaviorsAreEvaluatedAgainstActiveStates(): void
    {
        $object = new StateMachineFixture();
        $object->behavior('restrictedOperation');

        $object->denies(State::NORMAL, 'restrictedOperation');
        $object->perform(State::NORMAL);

        self::assertFalse($object->can('restrictedOperation'));
    }

    public function testAllowedBehaviorsRestrictActiveStateToAllowList(): void
    {
        $object = new StateMachineFixture();
        $object->behavior('permittedOperation');
        $object->behavior('otherOperation');

        $object->allows(State::NORMAL, 'permittedOperation');
        $object->perform(State::NORMAL);

        self::assertTrue($object->can('permittedOperation'));
        self::assertFalse($object->can('otherOperation'));
    }

    public function testBehaviorPoliciesAreCombinedAcrossMultipleActiveStates(): void
    {
        $object = new StateMachineFixture();
        $object->behavior('operation');
        $object->denies(State::NORMAL, 'operation');

        $object->perform(State::NORMAL);
        $object->perform(State::BUSY);

        self::assertFalse($object->can('operation'));
    }
}

class StateMachineFixture extends Obj
{
    use StateMachine;

    public function __construct()
    {
        parent::__construct();
        $this->initializeProgrammable();
    }
}

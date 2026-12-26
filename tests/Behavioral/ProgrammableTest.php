<?php

namespace BlueFission\Tests\Behavioral;

use BlueFission\Behavioral\Programmable;
use BlueFission\Obj;

class ProgrammableTest extends ConfigurableTest
{
    public static $classname = 'BlueFission\Behavioral\Programmable';

    public function testDynamicLifecycleMethodsAreRejected(): void
    {
        foreach (['__construct', '__destruct'] as $method) {
            try {
                $this->object->{$method}();
                $this->fail("Dynamic lifecycle method {$method} should be rejected.");
            } catch (\\BadMethodCallException $exception) {
                $this->assertStringContainsString($method, $exception->getMessage());
            }
        }
    }

    public function testDynamicDispatchRequiresProgrammableInitialization(): void
    {
        $object = new class extends Obj {
            use Programmable;
        };

        $this->expectException(\\LogicException::class);
        $object->unknownTask();
    }

    public function testLearningTasksRequiresProgrammableInitialization(): void
    {
        $object = new class extends Obj {
            use Programmable;
        };

        $this->expectException(\\LogicException::class);
        $object->learn('task', fn () => null);
    }

    public function testAddMethodWithLearn()
    {
        $this->expectOutputString('This is a test');

        $this->object->learn('testMethod', function () {
            echo "This is a test";
        });

        $this->object->testMethod();
    }

    public function testAddMethodAsProperty()
    {
        $this->expectOutputString('This is another test');

        $this->object->testMethod = function () {
            echo "This is another test";
        };

        $this->object->testMethod();
    }

    public function testLearnedMethodAccessToMemberVariables()
    {
        $this->expectOutputString('Yet another test');

        $this->object->testProperty = "Yet another test";

        $this->object->testMethod = function () {
            echo $this->testProperty;
        };

        $this->object->testMethod();
    }

    public function testLearnedMethodAccessToProtectedVariables()
    {
        $this->object->var1 = 1;
        $this->object->var2 = 2;
        $this->object->var3 = 3;


        $this->object->testMethod = function () {
            return count($this->_data->toArray());
        };

        $number = $this->object->testMethod();

        $this->assertEquals(3, $number);
    }

    public function testClassCanForgetMethods()
    {
        $this->expectOutputString('Yet another test');

        $this->object->testProperty = "Yet another test";

        $this->object->testMethod = function () {
            echo $this->testProperty;
        };

        $this->object->testMethod();

        $this->object->forget('testMethod');

        $this->expectException(\RuntimeException::class);
        $this->object->testMethod();
    }
}

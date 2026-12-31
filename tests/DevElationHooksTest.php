<?php

namespace BlueFission\Tests;

use BlueFission\DevElation;
use PHPUnit\Framework\TestCase;

class DevElationHooksTest extends TestCase
{
    public function testInactiveHooksDoNotExecuteCallbacks(): void
    {
        $calls = 0;
        $name = 'tests.develation.inactive.' . spl_object_id($this);

        DevElation::action($name, static function () use (&$calls): void {
            $calls++;
        });

        DevElation::down();
        DevElation::do($name);

        self::assertSame(0, $calls);
    }

    public function testActiveNamedHooksExecuteAndDeactivateCleanly(): void
    {
        $calls = 0;
        $name = 'tests.develation.active.' . spl_object_id($this);

        DevElation::action($name, static function () use (&$calls): void {
            $calls++;
        });

        DevElation::up();
        try {
            DevElation::do($name);
            self::assertSame(1, $calls);
        } finally {
            DevElation::down();
        }

        DevElation::do($name);
        self::assertSame(1, $calls);
    }

    public function testInactiveGeneratedHooksReturnWithoutChangingValues(): void
    {
        DevElation::down();
        $value = ['stable' => true];

        self::assertSame($value, DevElation::apply(null, $value));
        DevElation::do(null);
    }
}

<?php

namespace BlueFission\Tests;

use BlueFission\Num;
use BlueFission\Behavioral\Behaviors\Event;

class NumTest extends ValTest
{
    public static $classname = 'BlueFission\Num';
    protected $object;
    protected $blankObject;
    protected $zeroObject;
    protected $integerObject;
    protected $largeObject;

    public function setUp(): void
    {
        $this->value = 42;

        $this->blankObject = new static::$classname();
        $this->zeroObject = new static::$classname(0);
        $this->integerObject = new static::$classname(1);
        $this->largeObject = new static::$classname(29);
        $this->nullObject = new static::$classname(null);
        $this->emptyObject = new static::$classname("");
        $this->valueObject = new static::$classname(2.5);
    }

    // public function tearDown() {
    // 	//... clean up here
    // }

    // Default
    public function testValueReturnsAsNumeric()
    {
        $object = new Num('letters');
        $this->assertFalse(is_numeric($object->val()));
        $this->assertTrue(is_numeric($object()));
        // $this->assertTrue(is_numeric($object->cast()->val()));
    }

    public function testAutomaticCastingPreservesLargeFiniteFloatsAndCallableIsolation()
    {
        foreach ([1e100, -1e100, (float)PHP_INT_MAX] as $value) {
            $number = new Num($value);

            $this->assertSame($value, $number->val());
            $this->assertSame($value, $number());
            $this->assertSame($value, $number->val());
            $this->assertSame($value, (new Num($value))->cast()->val());
            $this->assertSame($value, (new Num($value, cast: true))->val());
        }
    }

    public function testAutomaticCastingKeepsRepresentableIntegersAndNegativeZeroDistinct()
    {
        $this->assertSame(42, (new Num(42.0))->cast()->val());
        $this->assertSame(PHP_INT_MIN, (new Num((float)PHP_INT_MIN))->cast()->val());
        $this->assertSame(42, (new Num('42'))->cast()->val());
        $this->assertSame(42, (new Num('42', cast: true))->val());
        $this->assertSame(PHP_INT_MAX, (new Num((string)PHP_INT_MAX))->cast()->val());
        $this->assertSame(PHP_INT_MIN, (new Num((string)PHP_INT_MIN, cast: true))->val());
        $this->assertSame(2.5, (new Num(2.5))->cast()->val());
        $this->assertSame(1e100, (new Num('1e100', cast: true))->val());
        $this->assertSame(0, (new Num(null))->cast()->val());

        $negativeZero = new Num(-0.0);
        $this->assertSame(serialize(-0.0), serialize($negativeZero()));
        $this->assertSame(serialize(-0.0), serialize($negativeZero->cast()->val()));
        $this->assertSame(serialize(-0.0), serialize((new Num(-0.0, cast: true))->val()));
    }

    public function testAutomaticCastingPreservesNonfiniteValuesAndChangeEvent()
    {
        $this->assertTrue(is_infinite((new Num(INF))->cast()->val()));
        $this->assertTrue(is_nan((new Num(NAN))->cast()->val()));

        $number = new Num(1e100);
        $changes = 0;
        $number->when(Event::CHANGE, function () use (&$changes): void {
            $changes++;
        });
        $this->assertSame(1e100, $number->cast()->val());
        $this->assertSame('double', $number->getType());
        $this->assertSame(1, $changes);
    }

    public function testZeroAsValidNumber()
    {
        $this->assertTrue($this->zeroObject->isValid());
        $this->assertFalse($this->blankObject->isValid());
    }

    public function testIntegerHelperDoesNotCoerceStrings()
    {
        $this->assertTrue(Num::isInt(0));
        $this->assertTrue(Num::isInt(42));
        $this->assertFalse(Num::isInt('42'));
        $this->assertFalse(Num::isInt(42.0));
        $this->assertFalse(Num::isInt(''));
    }

    public function testFloatHelpersDoNotCoerceIntegersOrStrings()
    {
        $this->assertTrue(Num::isFloat(0.0));
        $this->assertTrue(Num::isFloat(2.5));
        $this->assertTrue(Num::isDouble(2.5));
        $this->assertFalse(Num::isFloat(2));
        $this->assertFalse(Num::isFloat('2.5'));
        $this->assertFalse(Num::isDouble('2.5'));
    }

    public function testFiniteHelperAcceptsOnlyFiniteNativeNumbers()
    {
        $this->assertTrue(Num::isFinite(0));
        $this->assertTrue(Num::isFinite(-42));
        $this->assertTrue(Num::isFinite(0.0));
        $this->assertTrue(Num::isFinite(-2.5));
        $this->assertFalse(Num::isFinite(NAN));
        $this->assertFalse(Num::isFinite(INF));
        $this->assertFalse(Num::isFinite(-INF));
        $this->assertFalse(Num::isFinite('2.5'));
        $this->assertFalse(Num::isFinite('INF'));
        $this->assertFalse(Num::isFinite(true));
        $this->assertFalse(Num::isFinite(null));
        $this->assertFalse(Num::isFinite([]));
        $this->assertFalse(Num::isFinite(new \stdClass()));

        $this->assertTrue(Num::make(3.5)->isFinite());
        $this->assertFalse(Num::make(INF)->isFinite());
        $this->assertFalse(Num::make('3.5')->isFinite());
    }

    public function testClampUsesInclusiveBoundsWithoutMutatingTheNumber()
    {
        $number = new Num(5);

        $this->assertSame(5, $number->clamp(0, 10));
        $this->assertSame(5, $number->val());
        $this->assertSame(0, Num::clamp(-2, 0, 10));
        $this->assertSame(10, Num::clamp(12, 0, 10));
        $this->assertSame(-2, Num::clamp(-2, -2, 3));
        $this->assertSame(3, Num::clamp(3, -2, 3));
        $this->assertSame(4, Num::clamp(8, 4, 4));
        $this->assertSame(1.5, Num::clamp('1.5', Num::make(0), Num::make(2)));
    }

    public function testClampRejectsReversedBounds()
    {
        $this->expectException(\InvalidArgumentException::class);
        Num::clamp(5, 10, 0);
    }

    public function testClampRejectsNonNumericBounds()
    {
        $this->expectException(\InvalidArgumentException::class);
        Num::clamp(5, 0, 'invalid');
    }

    public function testClampRejectsNonNumericSource()
    {
        $this->expectException(\InvalidArgumentException::class);
        Num::clamp('invalid', 0, 10);
    }

    public function testPercentageReturnsCorrectValue()
    {
        $this->assertEquals(0.058, $this->largeObject->percentage(5));
    }

    public function testSetsValue()
    {
        $object = new static::$classname();
        $object->val(1);
        $this->assertEquals(1, $object->val());
    }

    public function testClearsValue()
    {
        $object = new static::$classname(1);
        $object->clear();
        $this->assertNull($object->val());
    }

    public function testSetsReference()
    {
        $object = new static::$classname();
        $value = 1;
        $object->ref($value);
        $this->assertEquals(1, $object->val());
        $value = 2;
        $this->assertEquals(2, $object->val());
        $object->val(3);
        $this->assertEquals(3, $value);
    }

    public function testSnapshotsValue()
    {
        $object = new static::$classname(1);
        $object->snapshot();
        $this->assertEquals(1, $object->val());
        $object->val(2);
        $this->assertEquals(2, $object->val());
        $object->reset();
        $this->assertEquals(1, $object->val());
    }

    public function testClearsSnapshot()
    {
        $object = new static::$classname(1);
        $object->snapshot();
        $this->assertEquals(1, $object->val());
        $object->clearSnapshot();
        $object->val(2);
        $this->assertEquals(2, $object->val());
        $object->reset();
        $this->assertEquals(null, $object->val());
    }

    public function testGetsDelta()
    {
        $object = new static::$classname(1);
        $object->snapshot();
        $this->assertEquals(1, $object->val());
        $object->val(2);
        $this->assertEquals(2, $object->val());
        $this->assertEquals(1, $object->delta());
    }

    public function testsTagsAndGroups()
    {
        // Tagging numbers
        $number1 = static::$classname::make(10)->tag('prime');
        $number2 = static::$classname::make(20)->tag('prime');
        $number3 = static::$classname::make(30); // Not tagged as prime

        // Retrieving all prime numbers
        $primes = static::$classname::grp('prime');

        $amount = 0;
        foreach ($primes as $prime) {
            $amount += $prime(); // Outputs 10 and 20, but not 30
        }

        $this->assertEquals(30, $amount);
    }

    public function testRomanNumerals()
    {
        $roman = Num::rom(2012);
        $this->assertEquals('MMXII', $roman);

        $roman = Num::rom(756);
        $this->assertEquals('DCCLVI', $roman);
    }

    public function testArithmeticHelpersMutateValue()
    {
        $number = new Num(10);

        $this->assertEquals(15, $number->add(5)->val());
        $this->assertEquals(12, $number->sub(3)->val());
        $this->assertEquals(24, $number->multiply(2)->val());
        $this->assertEquals(6, $number->divide(4)->val());
    }

    public function testArithmeticPreservesNativeSignedZeroForInstanceAndStaticDispatch(): void
    {
        $cases = [
            ['multiply', -0.0, 0.9, -0.0 * 0.9],
            ['divide', -0.0, 0.9, -0.0 / 0.9],
            ['add', -0.0, -0.0, -0.0 + -0.0],
            ['subtract', -0.0, 0.0, -0.0 - 0.0],
            ['multiply', -0.0, '0.9', -0.0 * 0.9],
            ['multiply', '-0.0', 0.9, '-0.0' * 0.9],
            ['divide', '-0e0', 0.9, '-0e0' / 0.9],
            ['add', -0.0, 0.0, -0.0 + 0.0],
            ['subtract', -0.0, -0.0, -0.0 - -0.0],
            ['multiply', -0.0, -1.0, -0.0 * -1.0],
        ];

        foreach ($cases as [$operation, $left, $right, $expected]) {
            $actual = Num::make($left)->$operation($right)->val();
            $static = Num::$operation($left, $right);
            $this->assertIsFloat($actual);
            $this->assertIsFloat($static);
            $this->assertSame(json_encode($expected, JSON_PRESERVE_ZERO_FRACTION), json_encode($actual, JSON_PRESERVE_ZERO_FRACTION));
            $this->assertSame(json_encode($expected, JSON_PRESERVE_ZERO_FRACTION), json_encode($static, JSON_PRESERVE_ZERO_FRACTION));
        }
    }

    public function testArithmeticRetainsInvalidAndNonFiniteOperandPolicy(): void
    {
        $this->assertSame(0, Num::make(2)->multiply('not numeric')->val());
        $this->assertSame(3, Num::make(2)->add('1')->val());
        $this->assertSame(INF, Num::make(INF)->multiply(2)->val());
        $this->assertTrue(is_nan(Num::make(NAN)->add(2)->val()));

        $changes = 0;
        $number = Num::make(-0.0);
        $number->when(\BlueFission\Behavioral\Behaviors\Event::CHANGE, static function () use (&$changes): void { $changes++; });
        $number->multiply(0.9);
        $this->assertSame('-0.0', json_encode($number->val(), JSON_PRESERVE_ZERO_FRACTION));
        $this->assertSame(0, $changes);
    }

    public function testMathAliasesAcceptValueObjects()
    {
        $number = Num::make(10);

        $number
            ->plus(Num::make(5))
            ->times(Num::make(2))
            ->by(Num::make(5))
            ->minus(Num::make(1));

        $this->assertEquals(5, $number->val());
        $this->assertEquals(15, Num::plus(10, Num::make(5)));
        $this->assertEquals(8, Num::subtract(10, Num::make(2)));
        $this->assertEquals(20, Num::times(10, Num::make(2)));
        $this->assertEquals(5, Num::by(10, Num::make(2)));
    }

    public function testPowerAndRootHelpersMutateValue()
    {
        $number = new Num(9);

        $this->assertEquals(81, $number->sq()->val());
        $this->assertEquals(9, $number->sqrt()->val());
        $this->assertEquals(729, $number->pow(3)->val());
        $this->assertEquals(log(729), $number->log()->val());
        $this->assertEquals(exp(log(729)), $number->exp()->val());
    }

    public function testAngleConversionHelpersMutateValueAndDispatchStatically()
    {
        $degrees = new Num(180);

        $this->assertEqualsWithDelta(M_PI, $degrees->deg2rad()->val(), 0.000000000001);
        $this->assertEqualsWithDelta(M_PI, Num::deg2rad(180), 0.000000000001);
        $this->assertEqualsWithDelta(M_PI / 2, Num::degreesToRadians(90), 0.000000000001);
        $this->assertEqualsWithDelta(-M_PI / 2, Num::deg2rad(-90), 0.000000000001);
        $this->assertEqualsWithDelta(0.0, Num::deg2rad(0), 0.000000000001);

        $this->assertEqualsWithDelta(180.0, Num::rad2deg(M_PI), 0.000000000001);
        $this->assertEqualsWithDelta(90.0, Num::radiansToDegrees(M_PI / 2), 0.000000000001);
        $this->assertEqualsWithDelta(-90.0, Num::rad2deg(-M_PI / 2), 0.000000000001);
        $this->assertEqualsWithDelta(0.0, Num::rad2deg(0), 0.000000000001);
    }

    public function testTrigonometryHelpersMatchPhpMath()
    {
        $angle = new Num(M_PI / 2);

        $this->assertEqualsWithDelta(1.0, $angle->sin()->val(), 0.000000000001);
        $this->assertEqualsWithDelta(sin(0), Num::sin(0), 0.000000000001);
        $this->assertEqualsWithDelta(sin(-M_PI / 2), Num::sin(-M_PI / 2), 0.000000000001);

        $this->assertEqualsWithDelta(cos(0), Num::cos(0), 0.000000000001);
        $this->assertEqualsWithDelta(cos(M_PI), Num::cos(M_PI), 0.000000000001);
        $this->assertEqualsWithDelta(cos(-M_PI), Num::cos(-M_PI), 0.000000000001);

        $this->assertEqualsWithDelta(atan2(1, 1), Num::atan2(1, 1), 0.000000000001);
        $this->assertEqualsWithDelta(atan2(0, 1), Num::atan2(0, 1), 0.000000000001);
        $this->assertEqualsWithDelta(atan2(-1, 0), Num::atan2(-1, 0), 0.000000000001);
    }

    public function testAbsoluteRoundAndIntegerHelpers()
    {
        $number = new Num(-12.75);

        $this->assertSame(12.75, $number->abs()->val());
        $this->assertSame(12.8, $number->round(1)->val());
        $this->assertSame(12, $number->int());
    }

    public function testFloorAndCeilMatchNativeValuesAndDispatchTypes(): void
    {
        $cases = [1.2, -1.2, 2, -0.0, 1.0e20];
        foreach ($cases as $input) {
            foreach (['floor', 'ceil'] as $method) {
                $expected = $method($input);
                $number = Num::make($input);
                $this->assertSame($number, $number->$method());
                $this->assertIsFloat($number->val());
                $this->assertSame(json_encode($expected, JSON_PRESERVE_ZERO_FRACTION), json_encode($number->val(), JSON_PRESERVE_ZERO_FRACTION));
                $static = Num::$method($input);
                $this->assertIsFloat($static);
                $this->assertSame(json_encode($expected, JSON_PRESERVE_ZERO_FRACTION), json_encode($static, JSON_PRESERVE_ZERO_FRACTION));
            }
        }
    }

    public function testFloorAndCeilRetainNativeNonFiniteAndInvalidInputPolicy(): void
    {
        $this->assertSame(INF, Num::floor(INF));
        $this->assertSame(-INF, Num::ceil(-INF));
        $this->assertTrue(is_nan(Num::floor(NAN)));
        $this->assertTrue(is_nan(Num::ceil(NAN)));

        $number = Num::make(1.2);
        $changes = 0;
        $number->when(\BlueFission\Behavioral\Behaviors\Event::CHANGE, static function () use (&$changes): void { $changes++; });
        $number->floor();
        $this->assertSame(1.0, $number->val());
        $this->assertSame(1, $changes);

        foreach (['floor', 'ceil'] as $method) {
            $invalid = Num::make('not numeric');
            try {
                $invalid->$method();
                $this->fail('Invalid input must not be rounded.');
            } catch (\TypeError $exception) {
                $this->assertSame('not numeric', $invalid->val());
            }
        }
    }

    public function testIncrementAndDecrementHelpers()
    {
        $number = new Num(3);

        $this->assertSame(4, $number->increment()->val());
        $this->assertSame(3, $number->decrement()->val());
    }

    public function testBaseConversionHelpersRoundTrip()
    {
        $number = new Num(42);

        $this->assertSame('101010', $number->bin());
        $this->assertSame('2a', $number->hex());
        $this->assertSame('52', $number->oct());

        $this->assertSame(42, (new Num())->bin('101010')->val());
        $this->assertSame(42, (new Num())->hex('2a')->val());
        $this->assertSame(42, (new Num())->oct('52')->val());
        $this->assertSame(42, (new Num())->rom('XLII')->val());
    }

    public function testFormattingAffectsStringOutput()
    {
        $number = new Num(1234.5);

        $this->assertSame('1,234.50', (string)$number);
        $this->assertSame('1 234,5', (string)$number->precision(1)->decimal(',')->thousands(' '));
        $this->assertSame('1234.500', (string)$number->format('%.3f'));
    }
}

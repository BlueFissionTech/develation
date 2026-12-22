<?php
namespace BlueFission\Tests;

use BlueFission\Arr;
use BlueFission\Val;
use BlueFission\Flag;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Collections\Collection;
use BlueFission\Collections\Group;
 
class ArrTest extends ValTest {
 
 	static $classname = 'BlueFission\Arr';
 	protected $object;

	public function setUp(): void
	{
		$this->value = ['foo', 'bar'];

		$this->object = new static::$classname('First Item');

		$this->blankObject = new static::$classname();
		$this->nullObject = new static::$classname(null);
		$this->emptyObject = new static::$classname([]);
		$this->zeroObject = new static::$classname(0);
		$this->valueObject = new static::$classname(['foo']);
	}

	public function testConstructionCreatesCountableIndex()
	{
		$this->assertEquals('First Item', $this->object[0]);
	}

	public function testCountsInstanceValuesThroughDynamicHelper()
	{
		$object = new static::$classname(['first', 'second']);

		$this->assertSame(2, $object->count());
	}

	public function testCountsStaticArrayValues()
	{
		$this->assertSame(3, static::$classname::count(['first', 'second', 'third']));
	}

	public function testStaticCountReturnsZeroWithoutValue()
	{
		$this->assertSame(0, static::$classname::count());
	}

	public function testSumSupportsNumericValuesWithoutChangingTheArray()
	{
		$values = ['first' => 2, 'second' => '3', 'third' => 1.5];
		$object = new Arr($values);

		$this->assertSame(6.5, $object->sum());
		$this->assertSame(6.5, Arr::sum($values));
		$this->assertSame($values, $object->val());
		$this->assertSame(6, Arr::sum([1, 2, 3]));
		$this->assertSame(3.5, Arr::sum(['2.5', 1]));
		$this->assertSame(0, Arr::sum([]));
		$this->assertSame(0, (new Arr([]))->sum());
	}

	public function testSumRejectsNonNumericEntries()
	{
		$this->expectException(\InvalidArgumentException::class);
		Arr::sum([1, 'not numeric']);
	}

	public function testNumericExtremaPreserveValuesAndSourceOrder()
	{
		$values = ['first' => 3.75, 'second' => -2, 'third' => 9.5, 'tie' => 9.5];
		$object = Arr::make($values);
		$changes = 0;
		$actions = 0;
		$object->when(Event::CHANGE, function () use (&$changes) { $changes++; });
		$object->when(Event::ACTION_PERFORMED, function () use (&$actions) { $actions++; });

		$this->assertSame(-2, $object->lowest());
		$this->assertSame(9.5, $object->highest());
		$this->assertSame(-2, Arr::lowest($values));
		$this->assertSame(9.5, Arr::highest($values));
		$this->assertSame($values, $object->val());
		$this->assertSame(0, $changes);
		$this->assertSame(2, $actions);
		$this->assertSame(9, $object->max()); // Legacy integer contract remains unchanged.
	}

	public function testNumericExtremaPreserveSignedZeroAndLargeFiniteValues()
	{
		$this->assertSame('-0', sprintf('%g', Arr::lowest([0.0, -0.0])));
		$this->assertSame('-0', sprintf('%g', Arr::lowest([-0.0, 0.0])));
		$this->assertSame('0', sprintf('%g', Arr::highest([-0.0, 0.0])));
		$this->assertSame('0', sprintf('%g', Arr::highest([0.0, -0.0])));
		$this->assertSame(1.0e300, Arr::highest([1.0e299, 1.0e300]));
		$this->assertSame(1.5, Arr::lowest([2, 1.5]));
		$this->assertSame(2, Arr::lowest(['a' => 2, 'b' => 2.0]));
		$this->assertSame(2.0, Arr::highest(['a' => 2.0, 'b' => 2]));
	}

	public function testNumericExtremaCompareMixedIntegersAndFloatsPrecisely()
	{
		$this->assertSame(3.5, Arr::highest([3, 3.5]));
		$this->assertSame(3, Arr::lowest([3.5, 3]));
		$this->assertSame(-3.5, Arr::lowest([-3, -3.5]));
		$this->assertSame(-3, Arr::highest([-3.5, -3]));
		$this->assertSame(0, Arr::highest([-0.5, 0]));
		$this->assertSame(0, Arr::lowest([0.5, 0]));

		if (PHP_INT_SIZE > 4) {
			$largeInteger = 9007199254740993;
			$roundedFloat = 9007199254740992.0;
			$this->assertSame($largeInteger, Arr::highest([$roundedFloat, $largeInteger]));
			$this->assertSame($roundedFloat, Arr::lowest([$largeInteger, $roundedFloat]));
			$this->assertSame(PHP_INT_MAX, Arr::lowest([(float) PHP_INT_MAX, PHP_INT_MAX]));
			$this->assertSame((float) PHP_INT_MAX, Arr::highest([PHP_INT_MAX, (float) PHP_INT_MAX]));
		} else {
			$this->assertSame(PHP_INT_MAX, Arr::highest([(float) PHP_INT_MAX, PHP_INT_MAX]));
		}
	}

	public function testNumericExtremaRejectEmptyAndUnsupportedValues()
	{
		foreach ([[], ['5', 2], [NAN, 2], [INF, 2], [false, 2]] as $values) {
			foreach (['lowest', 'highest'] as $method) {
				try {
					Arr::$method($values);
					$this->fail('Expected invalid collection rejection');
				} catch (\UnderflowException|\InvalidArgumentException $exception) {
					$this->assertInstanceOf($values === [] ? \UnderflowException::class : \InvalidArgumentException::class, $exception);
				}
			}
		}
	}

	public function testSortDescPreservesKeysAndNativeTieOrder()
	{
		$maps = [
			[],
			['only' => 4],
			['low' => 1, 7 => 3, '07' => 3, 'high' => 5],
			['first' => 3, 'second' => 3, 'third' => 2],
			['a' => '10', 'b' => 2, 'c' => '2', 'd' => 10],
			['already' => 4, 'ordered' => 2, 'last' => 1],
		];

		foreach ($maps as $map) {
			$original = $map;
			$expected = $map;
			arsort($expected, SORT_REGULAR);
			$object = Arr::make($map);

			$this->assertSame($expected, Arr::sortDesc($map));
			$this->assertSame($original, $map);
			$this->assertSame($object, $object->sortDesc());
			$this->assertSame($expected, $object->val());
		}

		$this->assertSame(['first', 'second', 'third'], array_keys(Arr::sortDesc([
			'first' => 3, 'second' => 3, 'third' => 2,
		])));
	}

	public function testSortDescEmitsChangeForReorderedMap()
	{
		$object = Arr::make(['low' => 1, 'high' => 2]);
		$changes = 0;
		$object->when(Event::CHANGE, function () use (&$changes) {
			$changes++;
		});

		$object->sortDesc();

		$this->assertSame(['high' => 2, 'low' => 1], $object->val());
		$this->assertSame(1, $changes);
		$object->sortDesc();
		$this->assertSame(1, $changes);
	}

	public function testAppendingWithBlankOffset()
	{
		$this->object[] = 'Second Item';
		$this->assertEquals('Second Item', $this->object[1]);
	}

	public function testAppendingToEmptyArrayWithBlankOffset()
	{
		$object = new static::$classname([]);
		$object[] = 'First Item';

		$this->assertEquals('First Item', $object[0]);
	}

	public function testAppendingWithNumericOffset()
	{
		$this->object[] = 'Second Item';
		$this->object[3] = 'Third Item';
		$this->assertEquals('Third Item', $this->object[3]);
	}

	public function testNumericIndicesArentAssociative()
	{
		$this->assertTrue($this->object->isIndexed());
		$this->assertFalse($this->object->isAssoc());
	}

	public function testListPredicateUsesPhpListSemantics()
	{
		$this->assertTrue(Arr::isList([]));
		$this->assertTrue(Arr::isList(['first', 'second']));
		$this->assertFalse(Arr::isList([1 => 'second']));
		$this->assertFalse(Arr::isList([1 => 'second', 0 => 'first']));
		$this->assertFalse(Arr::isList(['name' => 'first']));
		$this->assertFalse(Arr::isList('not an array'));
		$this->assertTrue((new Arr(['first']))->isList());
		$this->assertFalse((new Arr([2 => 'third']))->isList());
	}

	public function testAppendingWithAlphaOffset()
	{
		$this->object[] = 'Second Item';
		$this->object[3] = 'Third Item';
		$this->object['four'] = 'Fourth Item';
		$this->assertEquals('Fourth Item', $this->object['four']);
	}

	public function testMixedIndicesAreAssociative()
	{

		$this->object[] = 'Second Item';
		$this->object[3] = 'Third Item';
		$this->object['four'] = 'Fourth Item';
		
		$this->assertFalse($this->object->isIndexed());
		$this->assertTrue($this->object->isAssoc());
	}

	public function testReturnsKeysAsArrayObject()
	{
		$object = new static::$classname(['first' => 'foo', 'second' => 'bar']);

		$this->assertEquals(['first', 'second'], $object->keys()->val());
		$this->assertEquals(['first', 'second'], static::$classname::keys(['first' => 'foo', 'second' => 'bar']));
	}

	public function testFlipsKeysAndValues()
	{
		$object = new static::$classname(['first' => 'foo', 'second' => 'bar']);

		$this->assertEquals(['foo' => 'first', 'bar' => 'second'], $object->flip()->val());
		$this->assertEquals(['foo' => 'first', 'bar' => 'second'], static::$classname::flip(['first' => 'foo', 'second' => 'bar']));
	}

	public function testDiffKeyPreservesSourceEntriesAndMatchesNativeMultipleArrayComparison()
	{
		$source = ['name' => 'Ada', 0 => false, 2 => null, 'state' => 'open'];
		$first = ['name' => 'different value', 0 => true];
		$second = [2 => 'different value'];
		$expected = array_diff_key($source, $first, $second);
		$object = new static::$classname($source);

		$this->assertSame(['state' => 'open'], $expected);
		$this->assertSame($expected, static::$classname::diffKey($source, $first, $second));
		$this->assertSame($expected, $object->diffKey(new static::$classname($first), $second)->val());
		$this->assertSame($source, $object->val());
		$this->assertSame($source, static::$classname::diffKey($source, []));
		$this->assertSame([], static::$classname::diffKey([], []));
	}

	public function testDiffKeyRetainsNumericKeysWithoutReindexing()
	{
		$source = [1 => 'one', 3 => 'three', 5 => 'five'];
		$expected = [1 => 'one', 5 => 'five'];

		$this->assertSame($expected, static::$classname::diffKey($source, [3 => 'other']));
		$this->assertSame($expected, (new static::$classname($source))->diffKey([3 => 'other'])->val());
	}

	public function testReturnsValuesAsReindexedArray()
	{
		$object = new static::$classname(['first' => 'foo', 'second' => 'bar']);
		$this->assertEquals(['foo', 'bar'], $object->values()->val());
	}

	public function testReturnsValuesStatically()
	{
		$this->assertEquals(['foo', 'bar'], static::$classname::values(['first' => 'foo', 'second' => 'bar']));
	}

	public function testToArrayConvertsDevElationCollections()
	{
		$rows = [
			'first' => ['id' => 1],
			'second' => ['id' => 2],
		];

		$this->assertSame($rows, Arr::toArray(new Collection($rows)));
		$this->assertSame($rows, Arr::toArray(new Group($rows)));
	}

	public function testToArrayKeepsUnrelatedObjectsOpaque()
	{
		$object = (object)['id' => 1];

		$this->assertSame([$object], Arr::toArray($object));
	}

	public function testMergePreservesListAppendsStatically()
	{
		$this->assertEquals(['foo', 'bar'], static::$classname::merge(['foo'], ['bar']));
	}

	public function testReplaceMatchesArrayReplaceForAssociativeAndNumericKeys()
	{
		$base = ['state' => 'draft', 0 => 'first', 1 => 'second'];
		$overlay = ['state' => 'ready', 1 => 'replacement'];

		$this->assertSame(array_replace($base, $overlay), static::$classname::replace($base, $overlay));
	}

	public function testReplaceOverwritesNestedValuesAndAppliesMultipleOverlays()
	{
		$base = ['settings' => ['first' => true], 'state' => 'draft'];
		$first = ['settings' => ['second' => true], 'state' => 'review'];
		$second = ['state' => 'ready'];

		$this->assertSame(
			array_replace($base, $first, $second),
			static::$classname::replace($base, $first, $second)
		);
		$this->assertSame([], static::$classname::replace([], []));
	}

	public function testReplaceSupportsFluentArrOverlays()
	{
		$object = static::$classname::make(['first', 'second']);
		$overlay = new static::$classname([1 => 'replacement']);

		$this->assertSame($object, $object->replace($overlay));
		$this->assertSame(['first', 'replacement'], $object->val());
	}

	public function testUnshiftMutatesAndReturnsSelfForChaining()
	{
		$object = new static::$classname(['middle']);

		$result = $object->unshift('first');

		$this->assertSame($object, $result);
		$this->assertEquals(['first', 'middle'], $object->val());
		$this->assertEquals(['first', 'middle', 'last'], $object->append(['last'])->val());
	}

	public function testUnshiftReturnsUpdatedArrayStatically()
	{
		$this->assertEquals(['first', 'middle'], static::$classname::unshift(['middle'], 'first'));
	}

	public function testMergeRecursesAssociativeArraysAndAppendsNestedLists()
	{
		$merged = static::$classname::merge(
			['meta' => ['tags' => ['alpha'], 'status' => 'draft']],
			['meta' => ['tags' => ['beta'], 'status' => 'ready']]
		);

		$this->assertEquals(['meta' => ['tags' => ['alpha', 'beta'], 'status' => 'ready']], $merged);
	}

	public function testMergeAppendsDistinctRowsWhenBothOperandsAreLists()
	{
		$rows = new static::$classname([
			['code' => 'a'],
		]);

		$merged = $rows->merge([
			['code' => 'b'],
			['code' => 'a'],
		]);

		$this->assertSame($rows, $merged);
		$this->assertEquals(
			[
				['code' => 'a'],
				['code' => 'b'],
			],
			$rows->values()->toArray()
		);
	}

	public function testMergeRecursiveReplacesNestedAssociativeValues()
	{
		$merged = static::$classname::mergeRecursive(
			['db' => ['host' => 'localhost', 'options' => ['timeout' => 10]]],
			['db' => ['host' => 'mysql', 'options' => ['charset' => 'utf8mb4']]]
		);

		$this->assertEquals(
			['db' => ['host' => 'mysql', 'options' => ['timeout' => 10, 'charset' => 'utf8mb4']]],
			$merged
		);
	}

	public function testMergeRecursiveAppendsNumericListsAndPreservesDuplicates()
	{
		$merged = static::$classname::mergeRecursive(
			['middleware' => ['auth', 'csrf']],
			['middleware' => ['csrf', 'audit']]
		);

		$this->assertEquals(['middleware' => ['auth', 'csrf', 'csrf', 'audit']], $merged);
	}

	public function testMergeRecursiveHandlesMixedPayloads()
	{
		$merged = static::$classname::mergeRecursive(
			[
				'routes' => [
					['method' => 'GET', 'path' => '/health'],
				],
				'cache' => [
					'stores' => [
						'array' => ['driver' => 'array'],
					],
				],
			],
			[
				'routes' => [
					['method' => 'POST', 'path' => '/jobs'],
				],
				'cache' => [
					'stores' => [
						'redis' => ['driver' => 'redis'],
					],
				],
			]
		);

		$this->assertEquals(
			[
				'routes' => [
					['method' => 'GET', 'path' => '/health'],
					['method' => 'POST', 'path' => '/jobs'],
				],
				'cache' => [
					'stores' => [
						'array' => ['driver' => 'array'],
						'redis' => ['driver' => 'redis'],
					],
				],
			],
			$merged
		);
	}

	public function testMergeRecursiveWorksOnInstanceWithArrArguments()
	{
		$object = new static::$classname(['features' => ['alpha']]);
		$next = static::$classname::make(['features' => ['beta']]);

		$this->assertSame($object, $object->mergeRecursive($next));
		$this->assertEquals(['features' => ['alpha', 'beta']], $object->val());
	}

	public function testFiltersValuesWithCallback()
	{
		$filtered = static::$classname::filter(
			['first' => 1, 'second' => 2, 'third' => 3],
			fn ($value) => $value > 1
		);

		$this->assertSame(['second' => 2, 'third' => 3], $filtered);
	}

	public function testFiltersValuesWithKeyAwareCallback()
	{
		$filtered = static::$classname::filter(
			['first' => 1, 'second' => 2],
			fn ($value, $key) => $key === 'second' && $value === 2
		);

		$this->assertSame(['second' => 2], $filtered);
	}

	public function testMapsValuesWithCallbackAndPreservesKeys()
	{
		$mapped = static::$classname::map(
			['first' => 1, 'second' => 2],
			fn ($value, $key) => $key . ':' . ($value * 2)
		);

		$this->assertSame(['first' => 'first:2', 'second' => 'second:4'], $mapped);
	}

	public function testMapsValuesWithValueOnlyCallable()
	{
		$mapped = static::$classname::map(
			['first' => 'alpha', 'second' => 'beta'],
			'strtoupper'
		);

		$this->assertSame(['first' => 'ALPHA', 'second' => 'BETA'], $mapped);
	}

	public function testCommonStaticArrayHelpersReturnPlainArrays()
	{
		$this->assertSame(['bar'], static::$classname::slice(['foo', 'bar', 'baz'], 1, 1));
		$this->assertSame([1 => 'bar'], static::$classname::diff(['foo', 'bar'], ['foo']));
		$this->assertSame([1 => 'bar'], static::$classname::intersect(['foo', 'bar'], ['bar']));
		$this->assertSame(['foo', 'bar'], static::$classname::merge(['foo'], ['bar']));
	}

	public function testSliceReturnsArrForFluentChaining()
	{
		$object = new static::$classname(['foo', 'bar', 'baz']);

		$this->assertEquals(['BAR'], $object->slice(1, 1)->map('strtoupper')->val());
	}

	public function testReversesValues()
	{
		$object = new static::$classname(['foo', 'bar', 'baz']);

		$this->assertSame($object, $object->reverse());
		$this->assertEquals(['baz', 'bar', 'foo'], $object->val());
	}

	public function testReversesValuesStatically()
	{
		$this->assertEquals(['baz', 'bar', 'foo'], static::$classname::reverse(['foo', 'bar', 'baz']));
	}

	public function testReversesAndPreservesNumericKeys()
	{
		$this->assertEquals([5 => 'five', 2 => 'two'], static::$classname::reverse([2 => 'two', 5 => 'five'], true));
	}

	public function testSpliceMutatesAndReturnsSelfForChaining()
	{
		$object = new static::$classname(['hello', 'world']);

		$result = $object->splice(['my', 'friends'], 1, 1);

		$this->assertSame($object, $result);
		$this->assertSame(['hello', 'my', 'friends'], $object->val());
	}

	public function testSpliceReturnsUpdatedArrayStatically()
	{
		$this->assertSame(['hello', 'my', 'friends'], static::$classname::splice(['hello', 'world'], ['my', 'friends'], 1, 1));
	}

	public function testJoinReturnsStringPrimitiveAndStaticString()
	{
		$object = new static::$classname(['hello', 'my', 'friends']);

		$this->assertSame('hello my friends', $object->join()->val());
		$this->assertSame('hello,my,friends', static::$classname::join(['hello', 'my', 'friends'], ','));
		$this->assertSame('hello my friends', \BlueFission\Str::make('hello world')->split()->splice(['my', 'friends'], 1, 1)->join()->val());
	}

	public function testsRemovesDuplicates()
	{
		$object = new static::$classname(['foo', 'bar', 'foo']);
		$object->unique();
		$this->assertEquals(['foo', 'bar'], $object->val());
	}

	public function testsRemovesDuplicatesCaseInsensitive()
	{
		$object = new static::$classname(['foo', 'bar', 'Foo']);
		$object->iUnique();
		$this->assertEquals(['foo', 'bar'], $object->val());
	}

	public function testSetsValue()
	{
		$object = new static::$classname();
		$object->val(['foo']);
		$this->assertEquals(['foo'], $object->val());
	}

	public function testClearsValue()
	{
		$object = new static::$classname(['foobar']);
		$object->clear();
		$this->assertNull($object->val());
	}

	public function testSetsReference()
	{
		$object = new static::$classname();
		$value = ['foo'];
		$object->ref($value);
		$this->assertEquals(['foo'], $object->val());
		$value = ['bar'];
		$this->assertEquals(['bar'], $object->val());
		$object->val(['foobar']);
		$this->assertEquals(['foobar'], $value);
	}

	public function testSnapshotsValue()
	{
		$object = new static::$classname(['foo']);
		$object->snapshot();
		$this->assertEquals(['foo'], $object->val());
		$object->val(['bar']);
		$this->assertEquals(['bar'], $object->val());
		$object->reset();
		$this->assertEquals(['foo'], $object->val());
	}

	public function testClearsSnapshot()
	{
		$object = new static::$classname(['foo']);
		$object->snapshot();
		$this->assertEquals(['foo'], $object->val());
		$object->clearSnapshot();
		$object->val(['bar']);
		$this->assertEquals(['bar'], $object->val());
		$object->reset();
		$this->assertEquals(null, $object->val());
	}

	public function testGetsDelta()
	{
		$object = new static::$classname([1, 2]);
		$this->assertEquals([1, 2], $object->val());
		$object->val([2, 4]);
		$this->assertEquals([2, 4], $object->val());

		$this->assertEquals(3, $object->delta());
	}

	public function testsTagsAndGroups()
	{
		// Tagging arrays
		$array1 = static::$classname::make(['red', 'orange', 'yellow'])->tag('light');
		$array3 = static::$classname::make(['magenta', 'cyan']); // Not tagged as light
		$array2 = static::$classname::make(['green', 'blue', 'violet'])->tag('light');

		// Retrieving all light values
		$colors = static::$classname::grp('light');

		$rainbow = [];
		foreach ($colors as $color) {
		    $rainbow = array_merge($rainbow, $color());
		}

		$this->assertEquals(['red', 'orange', 'yellow', 'green', 'blue', 'violet'], $rainbow);
	}

	public function testRecognizesBlankAsNull()
	{
		$falseResult = $this->blankObject->isNull();
		$trueResult = $this->blankObject->isNotNull();
	
		$this->assertTrue( $trueResult );
		$this->assertFalse( $falseResult );
	}
	
	public function testRecognizesNullAsNull()
	{
		$falseResult = $this->nullObject->isNull();
		$trueResult = $this->nullObject->isNotNull();
	
		$this->assertTrue( $trueResult );
		$this->assertFalse( $falseResult );
	}

	public function testDoesntRecognizeEmptyAsNull()
	{
		$falseResult = $this->emptyObject->isNull();
		$trueResult = $this->emptyObject->isNotNull();
	
		$this->assertTrue( $trueResult );
		$this->assertFalse( $falseResult );
	}
	
	public function testDoesntRecognizeZeroAsNull()
	{
		$falseResult = $this->zeroObject->isNull();
		$trueResult = $this->zeroObject->isNotNull();
	
		$this->assertTrue( $trueResult );
		$this->assertFalse( $falseResult );
	}
	
	public function testDoesntRecognizeValueAsNull()
	{
		$falseResult = $this->valueObject->isNull();
		$trueResult = $this->valueObject->isNotNull();
	
		$this->assertTrue( $trueResult );
		$this->assertFalse( $falseResult );
	}

	// Empty Test
	public function testRecognizesBlankAsEmpty()
	{
		$trueResult = $this->blankObject->isEmpty();
		$falseResult = $this->blankObject->isNotEmpty();
	
		$this->assertTrue( $trueResult );
		$this->assertFalse( $falseResult );
	}
	
	public function testRecognizesNullAsEmpty()
	{
		$trueResult = $this->nullObject->isEmpty();
		$falseResult = $this->nullObject->isNotEmpty();
	
		$this->assertTrue( $trueResult );
		$this->assertFalse( $falseResult );
	}

	public function testRecognizesEmptyasEmpty()
	{
		$trueResult = $this->emptyObject->isEmpty();
		$falseResult = $this->emptyObject->isNotEmpty();
	
		$this->assertTrue( $trueResult );
		$this->assertFalse( $falseResult );
	}
	
	public function testRecognizesWrappedZeroAsPresent()
	{
		$this->assertSame([0], $this->zeroObject->val());
		$this->assertSame(1, $this->zeroObject->count());
		$this->assertFalse($this->zeroObject->isEmpty());
		$this->assertTrue($this->zeroObject->isNotEmpty());
	}
	
	public function testEmptinessUsesArrayCardinalityForSparseAndFalsyElements()
	{
		foreach ([[false], [0], [''], [null], ['name' => null], [1 => true]] as $array) {
			$values = Arr::make($array);
			$this->assertSame(1, $values->count());
			$this->assertSame(1, $values->size());
			$this->assertFalse($values->isEmpty());
			$this->assertTrue($values->isNotEmpty());
			$this->assertFalse(Arr::isEmpty($array));
		}

		$filtered = Arr::make([false, true])->filter(fn ($value) => $value);
		$this->assertSame([1 => true], $filtered->val());
		$this->assertSame(1, $filtered->count());
		$this->assertFalse($filtered->isEmpty());
		$this->assertSame([true], $filtered->values()->val());
		$this->assertFalse($filtered->values()->isEmpty());

		$collection = (new Collection([false, true]))->filter(fn ($value) => $value);
		$this->assertSame([1 => true], $collection->toArray());
		$this->assertSame(1, $collection->count());
		$this->assertFalse(Arr::isEmpty($collection->toArray()));
		$this->assertTrue(Arr::isEmpty([]));
		$this->assertTrue(Val::make(false)->isEmpty());
		$this->assertFalse(Flag::make(false)->isEmpty());
		$this->assertFalse(Arr::make([false])->isEmpty());
	}

	public function testAccurateFalsiness()
	{
		$trueResult = $this->blankObject->isFalsy();
		$this->assertTrue( $trueResult );
	
		$trueResult = $this->nullObject->isFalsy();
		$this->assertTrue( $trueResult );
	
		$trueResult = $this->emptyObject->isFalsy();
		$this->assertTrue( $trueResult );
	
		$falseResult = $this->zeroObject->isFalsy();
		$this->assertFalse( $falseResult );
	}
	
	public function testRecognizesZeroAsEmptyStatically()
	{
		$trueResult = static::$classname::isNotEmpty(['value']);
		$falseResult = static::$classname::isEmpty(['value']);
	
		$this->assertTrue( $trueResult );
		$this->assertFalse( $falseResult );
	}
	
	public function testDoesntRecognizeValueAsEmptyStatically()
	{
		for ($i = 1; $i<100; $i++) {
			$trueResult = static::$classname::isNotEmpty([$i]);
			$falseResult = static::$classname::isEmpty([$i]);
		
			$this->assertTrue( $trueResult );
			$this->assertFalse( $falseResult );
		}
	}

	public function testHasValueAndContainsSupportStrictMatching()
	{
		$values = ['1', 1, true];
		$this->assertTrue(Arr::has($values, 1));
		$this->assertTrue(Arr::hasValue($values, 1, true));
		$this->assertFalse(Arr::hasValue($values, false, true));
		$this->assertTrue(Arr::contains($values, '1', true));
	}

	public function testGetPathReadsNestedValuesSafely()
	{
		$data = [
			'meta' => [
				'profile' => [
					'name' => 'Ada',
					'roles' => ['admin', 'editor'],
				],
			],
		];

		$this->assertEquals('Ada', Arr::getPath($data, 'meta.profile.name'));
		$this->assertEquals('fallback', Arr::getPath($data, 'meta.profile.email', 'fallback'));
		$this->assertEquals(['admin', 'editor'], Arr::arrayAtPath($data, 'meta.profile.roles'));
	}
}

<?php

namespace BlueFission\\Tests\\Prototypes;

use BlueFission\\Prototypes\\Statement;
use PHPUnit\\Framework\\TestCase;

class StatementContractsTest extends TestCase
{
    public function testMassAssignmentMergesAndNormalizesAliases(): void
    {
        $statement = new Statement(['subject' => 'sensor', 'behavior' => 'observed']);
        $statement->assign(['object' => 21, 'relationship' => 'in']);

        self::assertSame('observed', $statement->predicate());
        self::assertSame('in', $statement->relator());
        self::assertSame(21, $statement->object());
        self::assertSame('sensor', $statement->subject());
        self::assertSame('observed', $statement->predicate());
        self::assertSame('in', $statement->relator());
        self::assertSame(21, $statement->object());
    }

    public function testMassAssignmentAcceptsJsonObjectsAndCanReplace(): void
    {
        $statement = new Statement(['subject' => 'old']);
        $statement->assign('{"subject":"new","predicate":"measured"}', true);

        self::assertSame(['subject' => 'new', 'predicate' => 'measured'], $statement->toArray());
    }

    public function testMassAssignmentRejectsNonObjectJson(): void
    {
        $this->expectException(\\InvalidArgumentException::class);
        (new Statement())->assign('[1,2,3]');
    }

    public function testMassAssignmentRejectsInvalidJson(): void
    {
        $this->expectException(\\InvalidArgumentException::class);
        (new Statement())->assign('{invalid');
    }
}

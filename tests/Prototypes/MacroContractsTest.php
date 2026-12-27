<?php

namespace BlueFission\\Tests\\Prototypes;

use BlueFission\\Prototypes\\Macro;
use PHPUnit\\Framework\\TestCase;

final class MacroContractsTest extends TestCase
{
    public function testMacroIsAnInspectableCompositionNotAnInterpreter(): void
    {
        $macro = new Macro(
            'provision-service',
            ['service'],
            ['environment'],
            ['validate', 'allocate'],
            ['permission:provision'],
            'provision service in environment',
            ['source' => 'fixture']
        );
        $macro->addOperation('configure');
        $macro->addRequirement('capability:network');

        $this->assertSame('provision-service', $macro->name());
        $this->assertSame(['validate', 'allocate', 'configure'], $macro->operations());
        $this->assertSame(['permission:provision', 'capability:network'], $macro->requirements());
        $this->assertSame('provision service in environment', $macro->expression());
        $this->assertSame('fixture', $macro->provenance()['source']);
        $this->assertSame($macro->toArray(), $macro->snapshot());
    }
}

<?php

namespace BlueFission\Tests\Cli\Output\Components;

use BlueFission\Cli\Output\Components\REPL;
use PHPUnit\Framework\TestCase;

final class ReplPromptTest extends TestCase
{
    public function testNewPromptReplacesPromptAndCursor(): void
    {
        $repl = new REPL();

        $textOutput = $this->getProperty($repl, '_textOutput');
        $children = $textOutput->getChildren();
        $initialCount = $children->count();

        $repl->newPrompt();
        $childrenAfterFirst = $textOutput->getChildren();
        $this->assertSame($initialCount, $childrenAfterFirst->count());

        $repl->newPrompt();
        $childrenAfterSecond = $textOutput->getChildren();
        $this->assertSame($initialCount, $childrenAfterSecond->count());

        $prompt = $this->getProperty($repl, '_prompt');
        $caret = $this->getProperty($repl, '_caret');
        $this->assertSame($prompt->getY(), $caret->getY());
        $this->assertSame($repl->getHeight() - 1, $prompt->getY());
    }

    private function getProperty(object $object, string $name)
    {
        $ref = new \ReflectionProperty($object, $name);
        $ref->setAccessible(true);
        return $ref->getValue($object);
    }
}

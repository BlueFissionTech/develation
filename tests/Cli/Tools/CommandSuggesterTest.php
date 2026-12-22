<?php

namespace BlueFission\Tests\Cli\Tools;

use BlueFission\Cli\Tools\CommandRegistry;
use BlueFission\Cli\Tools\CommandSuggester;
use PHPUnit\Framework\TestCase;

final class CommandSuggesterTest extends TestCase
{
    public function testHintReturnsTheUnmatchedCommandSuffix(): void
    {
        $suggester = new CommandSuggester(
            (new CommandRegistry())->register('list all resources')
        );

        $this->assertSame('t all resources', $suggester->hint('lis'));
    }

    public function testCompletionReturnsTheFullCommandAndTrailingSpace(): void
    {
        $suggester = new CommandSuggester(
            (new CommandRegistry())->register('list all resources')
        );

        $this->assertSame('list all resources ', $suggester->complete('lis'));
    }

    public function testAmbiguousAndUnknownInputsAreNotSuggested(): void
    {
        $registry = (new CommandRegistry())
            ->register('list all resources')
            ->register('list all commands');
        $suggester = new CommandSuggester($registry);

        $this->assertSame('', $suggester->hint('lis'));
        $this->assertSame('lis', $suggester->complete('lis'));
        $this->assertSame('', $suggester->hint('unknown'));
        $this->assertSame('unknown', $suggester->complete('unknown'));
    }

    public function testEmptyInputDoesNotSuggestEveryCommand(): void
    {
        $suggester = new CommandSuggester(
            (new CommandRegistry())->register('help')
        );

        $this->assertSame('', $suggester->hint(''));
        $this->assertSame('', $suggester->complete(''));
    }

    public function testSuggestionsReflectRegistryChanges(): void
    {
        $registry = new CommandRegistry();
        $suggester = new CommandSuggester($registry);

        $this->assertSame('hel', $suggester->complete('hel'));

        $registry->register('help');

        $this->assertSame('help ', $suggester->complete('hel'));
    }
    public function testHintAccountsForAlreadyTypedWordSeparator(): void
    {
        $suggester = new CommandSuggester(
            (new CommandRegistry())->register('list all resources')
        );

        $this->assertSame('all resources', $suggester->hint('list '));
    }

    public function testCompletingAnExactCommandAddsArgumentSpacingOnce(): void
    {
        $suggester = new CommandSuggester(
            (new CommandRegistry())->register('list all resources')
        );

        $this->assertSame('list all resources ', $suggester->complete('list all resources'));
        $this->assertSame('list all resources ', $suggester->complete('list all resources '));
    }

}

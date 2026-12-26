<?php

namespace BlueFission\Tests\Cli\Output\Elements;

use BlueFission\Cli\Stage;
use BlueFission\Cli\Tools\CommandRegistry;
use BlueFission\Cli\Tools\CommandSuggester;
use BlueFission\Cli\Output\Components\REPL;
use BlueFission\Cli\Output\Managers\DisplayManager;
use BlueFission\Cli\Output\Support\IDisplayDriver;
use BlueFission\Cli\Input\Managers\KeyInputManager;
use BlueFission\Cli\Input\Support\IInputSource;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;

final class ReplKeyInputTest extends TestCase
{
    public function testTypingUpdatesPromptBuffer(): void
    {
        $input = new SequenceInputSource(['h', 'i', "\n"]);
        $console = $this->makeConsole($input);
        $repl = new REPL();
        $console->addComponent($repl);

        $console->listen();
        $this->assertSame('h', $repl->inputValue());

        $console->listen();
        $this->assertSame('hi', $repl->inputValue());

        $console->listen();
        $this->assertSame('', $repl->inputValue());
    }

    public function testBackspaceRemovesCharacter(): void
    {
        $input = new SequenceInputSource(['t', 'e', 's', 't', "\x7F", "\n"]);
        $console = $this->makeConsole($input);
        $repl = new REPL();
        $console->addComponent($repl);

        $console->listen();
        $console->listen();
        $console->listen();
        $console->listen();
        $console->listen();

        $this->assertSame('tes', $repl->inputValue());

        $console->listen();
        $this->assertSame('', $repl->inputValue());
    }

    public function testHintUpdatesOnInput(): void
    {
        $input = new SequenceInputSource(['list']);
        $console = $this->makeConsole($input);
        $repl = new REPL();
        $suggester = new CommandSuggester(
            (new CommandRegistry())->register('list all resources')
        );
        $repl->setPromptHinter($suggester);
        $console->addComponent($repl);

        $console->listen();

        $this->assertSame(' all resources', $repl->hintValue());
    }

    public function testHintRenderingDoesNotMutatePromptOrCursor(): void
    {
        $input = new SequenceInputSource(['list']);
        $console = $this->makeConsole($input);
        $repl = new REPL();
        $console->addComponent($repl);
        $console->listen();

        $caretProperty = new ReflectionProperty($repl, '_caret');
        $caret = $caretProperty->getValue($repl);
        $before = [$repl->inputValue(), $caret->getX(), $caret->getY()];

        $updateHint = new ReflectionMethod($repl, 'updateHint');
        $updateHint->invoke($repl, 'show');

        $this->assertSame($before, [$repl->inputValue(), $caret->getX(), $caret->getY()]);
    }

    public function testTabCompletesPromptBuffer(): void
    {
        $input = new SequenceInputSource(['lis', "\t"]);
        $console = $this->makeConsole($input);
        $console->setPromptCompleter(new CommandSuggester(
            (new CommandRegistry())->register('list all resources')
        ));
        $repl = new REPL();
        $console->addComponent($repl);

        $console->listen();
        $console->listen();

        $this->assertSame('list all resources ', $repl->inputValue());
    }

    public function testTabWithLongPromptDoesNotTriggerStringOffsetWarnings(): void
    {
        $content = str_repeat('x', 180);
        $input = new SequenceInputSource([$content, "\t"]);
        $console = $this->makeConsole($input);
        $repl = new REPL();
        $console->addComponent($repl);

        $console->listen();
        $console->listen();

        $this->assertSame($content, $repl->inputValue());
    }

    private function makeConsole(IInputSource $input): Stage
    {
        $keyInput = new KeyInputManager($input, true);
        $displayDriver = new ReplNullDisplayDriver();
        $console = new Stage(new DisplayManager($displayDriver), $keyInput);
        $console->registerInputChannel('stdio');

        return $console;
    }
}

final class SequenceInputSource implements IInputSource
{
    private array $items;
    private int $index = 0;

    public function __construct(array $items)
    {
        $this->items = array_values($items);
    }

    public function read(): ?string
    {
        if (!$this->hasMore()) {
            return null;
        }

        $value = $this->items[$this->index];
        $this->index++;

        return (string)$value;
    }

    public function hasMore(): bool
    {
        return $this->index < count($this->items);
    }
}

final class ReplNullDisplayDriver implements IDisplayDriver
{
    public function handle($data, $type = null, $style = null): void
    {
    }

    public function send($data): void
    {
    }

    public function getContent(): array
    {
        return [];
    }

    public function flush(): void
    {
    }

    public function getTerminalSize(): array
    {
        return [80, 24];
    }

    public function init(): void
    {
    }

    public function update(): void
    {
    }

    public function draw(): void
    {
    }

    public function print(): void
    {
    }

    public function clear(): void
    {
    }

    public function clearScreen(): void
    {
    }
}

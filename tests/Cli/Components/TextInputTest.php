<?php

namespace BlueFission\Tests\Cli\Components;

use BlueFission\Cli\Output\Elements\TextInput;
use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Obj;
use PHPUnit\Framework\TestCase;

class TextInputTest extends TestCase
{

    public function testTextInputUsesObjStateAndConfigurableOptions(): void
    {
        $input = new TextInput('seed', [
            'placeholder' => 'Search',
            'outline' => true,
            'multiline' => false,
        ]);

        $this->assertInstanceOf(Obj::class, $input);
        $this->assertSame('seed', $input->field('value'));
        $this->assertSame(4, $input->field('caret'));
        $this->assertSame('Search', $input->config('placeholder'));
        $this->assertTrue($input->config('outline'));

        $input->config('placeholder', 'Filter');
        $this->assertSame('Filter', $input->placeholder());

        $input->setValue('changed');
        $this->assertSame('changed', $input->getValue());
        $this->assertSame('changed', $input->value());
    }

    public function testTextInputMaintainsValueAndLogicalCaret(): void
    {
        $input = new TextInput('abcd');
        $input->moveCaret(2)->insert('XY');

        $this->assertSame('abXYcd', $input->value());
        $this->assertSame(4, $input->caretPosition());

        $input->backspace();
        $this->assertSame('abXcd', $input->value());
        $this->assertSame(3, $input->caretPosition());

        $input->delete();
        $this->assertSame('abXd', $input->value());
    }

    public function testTextInputSupportsGraphemeAwareCaretMovement(): void
    {
        $input = new TextInput('A界é');
        $this->assertSame(3, $input->caretPosition());

        $input->moveLeft()->insert('!');
        $this->assertSame('A界!é', $input->value());
    }

    public function testPlaceholderAndOutlineRender(): void
    {
        $input = new TextInput('', ['placeholder' => 'Search', 'outline' => true]);

        $this->assertSame(
            implode(PHP_EOL, ['+------+','|Search|','+------+']),
            Ansi::strip($input->render())
        );
    }

    public function testInputCanClipOrScrollHorizontally(): void
    {
        $clip = new TextInput('abcdef');
        $this->assertSame('abc', $clip->render(3));

        $scroll = new TextInput('abcdef', ['overflow' => 'scroll']);
        $this->assertSame('def', $scroll->render(3));
    }

    public function testInputCanWrapAndAcceptMultipleLines(): void
    {
        $wrapped = new TextInput('abcdef', ['wrap' => true]);
        $this->assertSame("abc" . PHP_EOL . "def", $wrapped->render(3));

        $multiline = new TextInput("one\ntwo", ['multiline' => true]);
        $this->assertSame("one" . PHP_EOL . "two", $multiline->render());
    }

    public function testSingleLineInputNormalizesNewlines(): void
    {
        $input = new TextInput("one\ntwo");
        $this->assertSame('one two', $input->value());
    }

}

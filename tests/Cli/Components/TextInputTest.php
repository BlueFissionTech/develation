<?php

namespace BlueFission\Tests;

use BlueFission\Cli\Components\TextInput;
use BlueFission\Cli\Util\Support\BlockChars;
use BlueFission\Cli\Util\Support\Ansi;
use PHPUnit\Framework\TestCase;

class TextInputTest extends TestCase
{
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
            implode(PHP_EOL, ['+--------+', '|Search  |', '+--------+']),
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

    public function testBlockCharsExposeSelectionAndNumberedMenuGlyphs(): void
    {
        $this->assertSame('[x]', BlockChars::selection('checkbox', true, false));
        $this->assertSame('[ ]', BlockChars::selection('checkbox', false, false));
        $this->assertSame('(x)', BlockChars::selection('radio', true, false));
        $this->assertSame('( )', BlockChars::selection('radio', false, false));

        $this->assertSame('☑', BlockChars::selection('checkbox', true, true));
        $this->assertSame('☐', BlockChars::selection('checkbox', false, true));
        $this->assertSame('◉', BlockChars::selection('radio', true, true));
        $this->assertSame('◯', BlockChars::selection('radio', false, true));
        $this->assertSame('①', BlockChars::menuNumber(1, false, true));
        $this->assertSame('❶', BlockChars::menuNumber(1, true, true));
        $this->assertSame('1.', BlockChars::menuNumber(1, false, false));
        $this->assertSame('> 1.', BlockChars::menuNumber(1, true, false));
    }

    public function testBlockCharsRejectUnsupportedSelectionAndMenuValues(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BlockChars::menuNumber(21, false, true);
    }
}

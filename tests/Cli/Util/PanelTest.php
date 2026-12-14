<?php

namespace BlueFission\Tests\Cli\Util;

use BlueFission\Cli\Util\Panel;
use BlueFission\Cli\Util\ProgressBar;
use BlueFission\Cli\Util\Support\Ansi;
use BlueFission\Cli\Util\Support\BlockChars;
use BlueFission\Cli\Util\Support\BorderChars;
use BlueFission\Cli\Util\Support\TerminalText;
use PHPUnit\Framework\TestCase;

class PanelTest extends TestCase
{
    public function testRendersMultilineContentInsideBorder(): void
    {
        $panel = new Panel("First line\nSecond line");

        $output = $panel->render();
        $lines = explode(PHP_EOL, $output);

        $this->assertCount(4, $lines);
        $this->assertStringContainsString('First line', $output);
        $this->assertStringContainsString('Second line', $output);

        $widths = array_map(
            fn (string $line) => TerminalText::visibleWidth($line),
            $lines
        );

        $this->assertSame(1, count(array_unique($widths)));
    }

    public function testConfiguredWidthProducesConsistentOuterWidth(): void
    {
        $panel = new Panel('A longer line than the panel', [
            'width' => 18,
            'padding' => 1,
        ]);

        $lines = explode(PHP_EOL, $panel->render());

        foreach ($lines as $line) {
            $this->assertSame(18, TerminalText::visibleWidth($line));
        }
    }

    public function testConfiguredHeightPadsContentToRequestedHeight(): void
    {
        $panel = new Panel('Only line', ['height' => 3]);

        $this->assertCount(5, explode(PHP_EOL, $panel->render()));
    }

    public function testAcceptsRenderableContent(): void
    {
        $progress = new ProgressBar(10, 5);
        $progress->setCurrent(5);

        $panel = new Panel($progress);
        $this->assertStringContainsString('50%', $panel->render());
    }

    public function testAcceptsTraversableLineCollections(): void
    {
        $lines = (static function () {
            yield 'First';
            yield 'Second';
        })();

        $panel = new Panel($lines);

        $this->assertSame(['First', 'Second'], $panel->content());
    }

    public function testContentCanBeRetrievedAndReplaced(): void
    {
        $panel = new Panel('Original');
        $this->assertSame(['Original'], $panel->content());

        $panel->content(['Replacement', 'Second']);
        $this->assertSame(['Replacement', 'Second'], $panel->content());
    }

    public function testRejectsUnsupportedContentObjects(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Panel(new \stdClass());
    }
    public function testRendersRightAlignedStatusWithDefaultDimStyle(): void
    {
        $panel = new Panel('Body', ['status' => 'Ready']);
        $lines = explode(PHP_EOL, $panel->render());

        $bottom = TerminalText::stripAnsi(end($lines));
        $this->assertStringContainsString('[Ready]', $bottom);
        $this->assertStringEndsWith('[Ready]' . (BorderChars::supportsUnicode() ? '─┘' : '-+'), $bottom);
        $this->assertSame(
            TerminalText::visibleWidth($lines[0]),
            TerminalText::visibleWidth($bottom)
        );
        $this->assertCount(3, $lines);
    }

    public function testRendersFooterSeparatedByItsOwnBorder(): void
    {
        $panel = new Panel('Body', [
            'footer' => 'Footer text',
            'footerBorder' => 'double',
        ]);

        $lines = explode(PHP_EOL, $panel->render());

        $this->assertStringContainsString('Body', $lines[1]);
        $this->assertStringContainsString('Footer text', $lines[3]);
        $expectedRule = BorderChars::supportsUnicode() ? '═' : '-';
        $this->assertStringContainsString($expectedRule, $lines[2]);
        $divider = TerminalText::stripAnsi($lines[2]);
        $this->assertStringStartsWith(BorderChars::supportsUnicode() ? '╞' : '+', $divider);
        $this->assertStringEndsWith(BorderChars::supportsUnicode() ? '╡' : '+', $divider);
        $this->assertStringNotContainsString(BorderChars::supportsUnicode() ? '│├' : '|+', $divider);
        $this->assertSame(
            TerminalText::visibleWidth($lines[0]),
            TerminalText::visibleWidth($divider)
        );
    }

    public function testFooterAndStatusCanRenderUtilityObjects(): void
    {
        $progress = new ProgressBar(10, 5);
        $progress->setCurrent(5);

        $panel = new Panel('Body', [
            'footer' => $progress,
            'status' => 'Working',
        ]);

        $this->assertStringContainsString('50%', $panel->render());
        $this->assertStringContainsString('[Working]', $panel->render());
    }


    public function testFixedHeightDoesNotShowScrollIndicatorByDefault(): void
    {
        $panel = new Panel("One\nTwo\nThree\nFour", ['height' => 2]);
        $lines = explode(PHP_EOL, $panel->render());

        $this->assertCount(4, $lines);
        $this->assertStringContainsString('One', $lines[1]);
        $this->assertStringContainsString('Two', $lines[2]);
        $this->assertStringNotContainsString(
            BlockChars::char('dark'),
            $lines[1] . $lines[2]
        );
    }

    public function testScrollTrueShowsIndicatorWithoutOverflow(): void
    {
        $panel = new Panel('Only line', [
            'height' => 3,
            'scroll' => true,
        ]);
        $lines = explode(PHP_EOL, $panel->render());

        $this->assertStringContainsString(
            BlockChars::char('light'),
            $lines[2]
        );

        $rightBorder = BorderChars::supportsUnicode() ? '│' : '|';
        $this->assertStringEndsWith(
            BlockChars::char('light') . $rightBorder,
            TerminalText::stripAnsi($lines[2])
        );
    }

    public function testScrollAutoOnlyShowsIndicatorWhenContentOverflows(): void
    {
        $withoutOverflow = new Panel("One\nTwo", [
            'height' => 3,
            'scroll' => 'auto',
        ]);
        $withOverflow = new Panel("One\nTwo\nThree\nFour", [
            'height' => 2,
            'scroll' => 'auto',
        ]);

        $this->assertSame(
            $withoutOverflow->render(),
            (new Panel("One\nTwo", ['height' => 3]))->render()
        );
        $this->assertStringContainsString(
            BlockChars::char('dark'),
            $withOverflow->render()
        );
    }

    public function testScrollOffsetChangesVisibleContent(): void
    {
        $panel = new Panel("One\nTwo\nThree\nFour\nFive", [
            'height' => 2,
            'scroll' => true,
            'scrollOffset' => 2,
        ]);
        $output = $panel->render();

        $this->assertStringContainsString('Three', $output);
        $this->assertStringContainsString('Four', $output);
        $this->assertStringNotContainsString('One', $output);
        $this->assertStringNotContainsString('Two', $output);
    }

    public function testRejectsInvalidScrollMode(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Panel('Content', ['scroll' => 'sometimes']))->render();
    }


    public function testCollapsiblePanelShowsExpandedIndicator(): void
    {
        $panel = new Panel('Visible body', [
            'title' => 'Panel Name',
            'collapsible' => true,
        ]);

        $lines = explode(PHP_EOL, $panel->render());
        $indicator = BorderChars::supportsUnicode() ? '[▲]' : '[^]';

        $this->assertStringContainsString($indicator, $lines[0]);
        $suffixTail = BorderChars::supportsUnicode() ? '─┐' : '-+';
        $this->assertStringEndsWith($indicator . $suffixTail, $lines[0]);
        $this->assertStringContainsString('Visible body', $panel->render());
    }

    public function testCollapsedPanelHidesContentButRetainsFooterAndStatus(): void
    {
        $panel = new Panel('Sensitive body content', [
            'title' => 'Panel Name',
            'collapsible' => true,
            'collapsed' => true,
            'footer' => 'Footer remains',
            'status' => 'Ready',
        ]);

        $output = $panel->render();
        $lines = explode(PHP_EOL, $output);
        $indicator = BorderChars::supportsUnicode() ? '[▼]' : '[v]';

        $this->assertStringContainsString($indicator, $lines[0]);
        $this->assertStringNotContainsString('Sensitive body content', $output);
        $this->assertStringContainsString('Footer remains', $output);
        $this->assertStringContainsString('[Ready]', end($lines));
        $this->assertSame(3, count($lines));
        $this->assertStringNotContainsString('Body', $lines[1]);
        $this->assertStringNotContainsString('═', $lines[1]);
        $this->assertSame(
            TerminalText::visibleWidth($lines[0]),
            TerminalText::visibleWidth($lines[1])
        );
    }

    public function testCollapsedPanelUsesFirstContentLineWhenNoFooterExists(): void
    {
        $panel = new Panel("First visible line\nSecond hidden line", [
            'width' => 40,
            'collapsible' => true,
            'collapsed' => true,
            'status' => 'READY',
        ]);

        $lines = explode(PHP_EOL, $panel->render());

        $this->assertCount(3, $lines);
        $this->assertStringContainsString('First visible line', $lines[1]);
        $this->assertStringNotContainsString('Second hidden line', $lines[1]);
        $this->assertStringContainsString('[READY]', end($lines));
        $this->assertStringNotContainsString('[READY]', $lines[1]);
    }

    public function testExpandedPanelRendersStatusOnBottomBorderAfterFooter(): void
    {
        $panel = new Panel('Body', [
            'width' => 40,
            'footer' => "Footer first\nFooter final",
            'status' => 'READY',
        ]);

        $lines = explode(PHP_EOL, $panel->render());

        $this->assertCount(6, $lines);
        $this->assertStringContainsString('Footer first', $lines[3]);
        $this->assertStringContainsString('Footer final', $lines[4]);
        $this->assertStringNotContainsString('[READY]', $lines[4]);
        $this->assertStringContainsString('[READY]', end($lines));
    }

    public function testBottomBorderStatusDoesNotConsumeFooterRow(): void
    {
        $panel = new Panel('Body', [
            'width' => 20,
            'footer' => 'A substantially longer footer line',
            'status' => 'READY',
        ]);

        $lines = explode(PHP_EOL, $panel->render());
        $footerLine = $lines[3];

        $this->assertStringNotContainsString('[READY]', $footerLine);
        $this->assertSame(20, TerminalText::visibleWidth($footerLine));
        $this->assertStringNotContainsString(
            'A substantially longer footer line',
            $footerLine
        );
        $this->assertStringContainsString('[READY]', end($lines));
        $this->assertSame(20, TerminalText::visibleWidth(end($lines)));
    }

    public function testCollapseExpandAndToggleMethodsChangeState(): void
    {
        $panel = new Panel('Body');

        $this->assertFalse($panel->collapsed());

        $panel->collapse();
        $this->assertTrue($panel->collapsed());
        $collapsedLines = explode(PHP_EOL, $panel->render());
        $this->assertCount(3, $collapsedLines);
        $this->assertStringContainsString('Body', $collapsedLines[1]);

        $panel->expand();
        $this->assertFalse($panel->collapsed());
        $this->assertStringContainsString('Body', $panel->render());

        $panel->toggle();
        $this->assertTrue($panel->collapsed());

        $panel->toggle();
        $this->assertFalse($panel->collapsed());
    }

    public function testCollapsedPanelWithoutTitleStillShowsIndicator(): void
    {
        $panel = new Panel('Body', [
            'collapsible' => true,
            'collapsed' => true,
        ]);

        $indicator = BorderChars::supportsUnicode() ? '[▼]' : '[v]';

        $this->assertStringContainsString(
            $indicator,
            explode(PHP_EOL, $panel->render())[0]
        );
    }

    public function testActiveShadowRendersContinuousSolidExtrusion(): void
    {
        $plain = explode(PHP_EOL, (new Panel('Active panel'))->render());
        $shadowed = explode(PHP_EOL, (new Panel('Active panel', [
            'shadow' => 'active',
        ]))->render());

        $this->assertCount(count($plain) + 1, $shadowed);
        // The top edge stays clear; the right extrusion begins below it.
        $this->assertSame(
            TerminalText::visibleWidth($plain[0]),
            TerminalText::visibleWidth($shadowed[0])
        );
        $this->assertSame(
            TerminalText::visibleWidth($plain[1]) + 1,
            TerminalText::visibleWidth($shadowed[1])
        );
        // The lower extrusion is inset by one cell on the left.
        $this->assertSame(
            TerminalText::visibleWidth($plain[0]) + 1,
            TerminalText::visibleWidth(end($shadowed))
        );
        $this->assertStringStartsWith(' ', end($shadowed));
        $this->assertStringContainsString('Active panel', implode(PHP_EOL, $shadowed));
    }

    public function testBlockingShadowUsesContinuousOutlinedEdgesAndJoinedCorner(): void
    {
        $panel = new Panel('Warning', [
            'shadow' => 'blocking',
        ]);
        $lines = array_map(
            [Ansi::class, 'strip'], 
            explode(PHP_EOL, $panel->render())
        );

        $topCap = BorderChars::supportsUnicode() ? '╗' : '+';
        $vertical = BorderChars::supportsUnicode() ? '║' : '|';
        $leftCap = BorderChars::supportsUnicode() ? '╚' : '+';
        $corner = BorderChars::supportsUnicode() ? '╝' : '+';

        if (BorderChars::supportsUnicode()) {
            $this->assertStringNotContainsString('╗', $lines[0]);
        }
        $this->assertStringEndsWith($topCap, $lines[1]);
        if (BorderChars::supportsUnicode()) {
            $this->assertStringEndsWith('║╗', $lines[1]);
        }
        $this->assertStringEndsWith($vertical, $lines[2]);
        $this->assertStringEndsWith($vertical, $lines[count($lines) - 2]);
        $this->assertStringStartsWith(' ' . $leftCap, end($lines));
        $this->assertStringEndsWith($corner, end($lines));
        $shadowWidth = TerminalText::visibleWidth($lines[0]) + 1;

        $this->assertSame(
            $shadowWidth,
            TerminalText::visibleWidth($lines[1])
        );
        $this->assertSame(
            $shadowWidth,
            TerminalText::visibleWidth(end($lines))
        );
    }

    public function testBlockingShadowSupportsConfigurableExtrusionDepth(): void
    {
        $panel = new Panel("Warning\nDetails", [
            'border' => ['exterior' => 'double', 'interior' => 'light'],
            'shadow' => 'blocking',
            'shadowDepth' => 2,
        ]);
        $lines = array_map(
            [Ansi::class, 'strip'], 
            explode(PHP_EOL, $panel->render())
        );

        $shadowWidth = TerminalText::visibleWidth($lines[0]) + 2;
        if (BorderChars::supportsUnicode()) {
            $this->assertStringEndsWith('║═╗', $lines[1]);
            $this->assertStringEndsWith('║ ║', $lines[2]);
        } else {
            $this->assertStringEndsWith('| |', $lines[2]);
        }

        $this->assertSame(
            $shadowWidth,
            TerminalText::visibleWidth($lines[1])
        );
        $this->assertSame(
            $shadowWidth,
            TerminalText::visibleWidth(end($lines))
        );
    }

    public function testCustomShadowTexturePreservesConsumerDefinedCharacters(): void
    {
        $panel = new Panel('Custom', [
            'shadow' => ['....++++', '++....++', '########'],
        ]);

        $lines = array_map(
            [Ansi::class, 'strip'], 
            explode(PHP_EOL, $panel->render())
        );

        $shadow = implode(PHP_EOL, array_slice($lines, 1));

        $this->assertStringContainsString('.', $shadow);
        $this->assertStringContainsString('+', $shadow);
        $this->assertStringContainsString('#', $shadow);
        $this->assertStringNotContainsString(BlockChars::FULL, $shadow);
    }

    public function testShadowCanBeDisabledAndRejectsUnknownStyles(): void
    {
        $panel = new Panel('No shadow', ['shadow' => 'none']);
        $this->assertSame(
            (new Panel('No shadow'))->render(),
            $panel->render()
        );

        $this->expectException(\InvalidArgumentException::class);
        (new Panel('Invalid', ['shadow' => 'unknown']))->render();
    }

}

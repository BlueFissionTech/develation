<?php

namespace BlueFission\Tests\Cli\Output\Elements;

use BlueFission\Cli\Output\Elements\Checkbox;
use BlueFission\Cli\Output\Elements\Option;
use BlueFission\Cli\Output\Elements\Menu;
use BlueFission\Cli\Output\Elements\Radio;
use BlueFission\Cli\Output\Support\Ansi;
use BlueFission\Obj;
use PHPUnit\Framework\TestCase;

class SelectionElementsTest extends TestCase
{
    public function testCheckboxUsesObjectStateAndRendersAsciiSelection(): void
    {
        $checkbox = new Checkbox('Remember me', false, ['unicode' => false]);

        $this->assertInstanceOf(Obj::class, $checkbox);
        $this->assertFalse($checkbox->isSelected());
        $this->assertSame('[ ] Remember me', $checkbox->render());

        $checkbox->toggle();

        $this->assertTrue($checkbox->selected());
        $this->assertSame('[x] Remember me', $checkbox->render());

        $checkbox->selected(false);
        $this->assertSame('[ ] Remember me', $checkbox->render());
    }

    public function testCheckboxSupportsConfigurableSpacingAndSelectedColor(): void
    {
        $checkbox = new Checkbox('Enabled', true, [
            'unicode' => true,
            'spacing' => '  ',
            'selected_color' => 'green',
        ]);

        $this->assertSame('◼  Enabled', Ansi::strip($checkbox->render()));
        $this->assertSame('Enabled', $checkbox->label());

        $checkbox->config('spacing', ': ');
        $this->assertSame('◼: Enabled', Ansi::strip($checkbox->render()));
    }

    public function testRadioRendersAnIndividualOptionWithoutGroupBehavior(): void
    {
        $radio = new Radio('Standard', true, ['unicode' => false]);

        $this->assertSame('(x) Standard', $radio->render());
        $radio->toggle();
        $this->assertSame('( ) Standard', $radio->render());

        $radio->label('Express');
        $this->assertSame('( ) Express', $radio->render());
    }

    public function testMenuOptionRendersNumberAndRetainsItsValue(): void
    {
        $option = new Option(2, 'Open settings', 'settings', false, ['unicode' => true]);

        $this->assertInstanceOf(Obj::class, $option);
        $this->assertSame(2, $option->number());
        $this->assertSame('settings', $option->value());
        $this->assertSame('2. Open settings', $option->render());

        $option->setSelected(true);
        $this->assertTrue($option->selected());
        $this->assertSame('▸ 2. Open settings', $option->render());

        $option->setNumber(20);
        $this->assertSame('▸ 20. Open settings', $option->render());
    }

    public function testMenuOptionSupportsAsciiRenderingAndConfigurableSpacing(): void
    {
        $option = new Option(3, 'Quit', 'quit', true, [
            'unicode' => false,
            'spacing' => ' ',
        ]);

        $this->assertSame('> 3. Quit', $option->render());

        $option->config('spacing', ' — ');
        $this->assertSame('> 3. — Quit', $option->render());
    }

    public function testMenuRendersOptionsVerticallyOrHorizontally(): void
    {
        $first = new Option(1, 'One', 'one', false, ['unicode' => false]);
        $second = new Option(2, 'Two', 'two', false, ['unicode' => false]);
        $menu = new Menu([$first, $second]);

        $this->assertSame("1. One" . PHP_EOL . "2. Two", $menu->render());

        $menu->orientation('horizontal');
        $this->assertSame('1. One  2. Two', $menu->render());

        $menu->config('separator', ' | ');
        $this->assertSame('1. One | 2. Two', $menu->render());
    }

    public function testMenuSelectsOptionAndDispatchesItsValue(): void
    {
        $first = new Option(1, 'One', 'one', false, ['unicode' => false]);
        $second = new Option(2, 'Two', 'two', false, ['unicode' => true]);
        $menu = new Menu([$first, $second]);
        $received = null;

        $menu->when('OnSelect', function ($behavior, $args) use (&$received): void {
            $received = $args;
        });

        $menu->select(2);

        $this->assertFalse($first->isSelected());
        $this->assertTrue($second->isSelected());
        $this->assertSame('two', $menu->selectedValue());
        $this->assertSame('two', $received['value']);
        $this->assertSame('▸ 2. Two', $second->render());
    }

    public function testMenuSupportsStatusBarStyleColorConfiguration(): void
    {
        $menu = new class([
            new Option(1, 'One', 'one', false, ['unicode' => false]),
            new Option(2, 'Two', 'two', true, ['unicode' => false]),
        ], [
            'colors' => [
                'text' => 'gray',
                'option' => ['color' => 'cyan', 'styles' => ['dim']],
                'selected' => ['color' => 'green', 'styles' => ['bold']],
                'separator' => ['color' => 'yellow', 'styles' => ['dim']],
                'items' => [
                    1 => ['color' => 'blue', 'styles' => ['underline']],
                ],
            ],
        ]) extends Menu {
            public function resolvedColors(): array
            {
                return $this->colorConfiguration();
            }
        };

        $plain = Ansi::strip($menu->render());
        $this->assertSame("1. One" . PHP_EOL . "> 2. Two", $plain);
        $colors = $menu->resolvedColors();
        $this->assertSame('blue', $colors['items'][1]['color']);
        $this->assertSame(['bold'], $colors['selected']['styles']);

        $menu->orientation('horizontal');
        $menu->config('separator', ' | ');
        $this->assertStringContainsString(' | ', Ansi::strip($menu->render()));
    }

    public function testMenuCanContainNestedMenus(): void
    {
        $child = new Menu([
            new Option(1, 'Child', 'child', false, ['unicode' => false]),
        ]);
        $menu = new Menu();
        $menu->addMenu($child);

        $this->assertSame('1. Child', $menu->item(0)->render());
        $this->assertSame("1. Child", $menu->render());
    }

    public function testMenuOptionSupportsNumbersBeyondTheFormerGlyphRange(): void
    {
        $option = new Option(21, 'More options', 'more', false, ['unicode' => true]);

        $this->assertSame('21. More options', $option->render());
    }
}

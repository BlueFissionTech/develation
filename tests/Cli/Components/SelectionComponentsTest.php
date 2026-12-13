<?php

namespace BlueFission\\Tests;

use BlueFission\\Cli\\Components\\Checkbox;
use BlueFission\\Cli\\Components\\MenuOption;
use BlueFission\\Cli\\Components\\Radio;
use BlueFission\\Cli\\Util\\Support\\Ansi;
use BlueFission\\Obj;
use PHPUnit\\Framework\\TestCase;

class SelectionComponentsTest extends TestCase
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

        $this->assertSame('☑  Enabled', Ansi::strip($checkbox->render()));
        $this->assertSame('Enabled', $checkbox->label());

        $checkbox->config('spacing', ': ');
        $this->assertSame('☑: Enabled', Ansi::strip($checkbox->render()));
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
        $option = new MenuOption(2, 'Open settings', 'settings', false, ['unicode' => true]);

        $this->assertInstanceOf(Obj::class, $option);
        $this->assertSame(2, $option->number());
        $this->assertSame('settings', $option->value());
        $this->assertSame('② Open settings', $option->render());

        $option->setSelected(true);
        $this->assertTrue($option->selected());
        $this->assertSame('❷ Open settings', $option->render());

        $option->setNumber(20);
        $this->assertSame('⓴ Open settings', $option->render());
    }

    public function testMenuOptionSupportsAsciiRenderingAndConfigurableSpacing(): void
    {
        $option = new MenuOption(3, 'Quit', 'quit', true, [
            'unicode' => false,
            'spacing' => ' ',
        ]);

        $this->assertSame('> 3. Quit', $option->render());

        $option->config('spacing', ' — ');
        $this->assertSame('> 3. — Quit', $option->render());
    }

    public function testMenuOptionRejectsNumbersOutsideGlyphRange(): void
    {
        $this->expectException(\\InvalidArgumentException::class);
        new MenuOption(21, 'Unsupported');
    }
}

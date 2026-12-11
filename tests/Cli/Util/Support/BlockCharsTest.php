<?php
namespace BlueFission\Tests;

use BlueFission\Cli\Util\Support\BlockChars;

class BlockCharsTest extends \\PHPUnit\\Framework\\TestCase
{
    public function testQuadrantSpinnerRotatesClockwiseWhenUnicodeIsSupported(): void
    {
        if (!BlockChars::supportsUnicode()) {
            $this->markTestSkipped('Unicode terminal support is unavailable.');
        }

        $this->assertSame([
            "\\u{2598}",
            "\\u{259D}",
            "\\u{2597}",
            "\\u{2596}",
        ], BlockChars::frames());
    }
}

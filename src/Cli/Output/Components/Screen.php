<?php

namespace BlueFission\Cli\Output\Components;

use BlueFission\Cli\Output\Support\Draw;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\IObj;

class Screen implements IDrawable, IDispatcher, IObj
{
    use Traits\Drawable {
        Traits\Drawable::__construct as private __componentConstruct;
    }
    use Traits\CanResize;

    public function __construct()
    {
        // @TODO: This is a hack, we should get this from the Console
        list($width, $height) = Draw::getTerminalSize();
        $this->__componentConstruct(0, 0, $width, $height, '', 0);
    }

    public function update(): void
    {
        list($width, $height) = Draw::getTerminalSize();
        $this->setWidth($width);
        $this->setHeight($height);
    }
}
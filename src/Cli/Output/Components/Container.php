<?php

namespace BlueFission\Cli\Output\Components;

use BlueFission\Cli\Output\Support\Draw;
use BlueFission\Cli\Output\Components\Traits\Drawable as DrawableTrait;
use BlueFission\Behavioral\{IDispatcher, Dispatches};
use BlueFission\Arr;
use BlueFission\Str;

class Container implements IDrawable, IDispatcher
{
    use Dispatches;
    use DrawableTrait {
        DrawableTrait::__construct as private __componentConstruct;
        DrawableTrait::update as private __drawableUpdate;
    }
    use Traits\CanResize;
    use Traits\CanMove;

    public function __construct(int $x = 0, int $y = 0, int $width = 150, int $height = 10, string $content = '', int $zIndex = 0, bool $overflow = false, bool $responsive = false)
    {
        $this->initializeDispatches();
        $this->__componentConstruct($x, $y, $width, $height, $content, $zIndex);
        $this->_responsive = $responsive;
        $this->_overflow = $overflow;

        if ( $this->_overflow ) {
            $this->calculateOverflow();
        }
    }

    public function update(): void
    {
        if ( $this->_responsive ) {
            $newWidth = $this->getWidth();
            $newHeight = $this->getHeight();

            if ( $this->_parent ) {
                $newWidth = $this->_parent->getWidth();
                $newHeight = $this->_parent->getHeight();
            }

            $this->setDimensions($newWidth, $newHeight);
        }

        if ( $this->_overflow ) {
            $this->calculateOverflow();
        }

        $this->__drawableUpdate();
    }

    protected function calculateOverflow(): void
    {
        $width = $this->getWidth();
        $lines = Str::split(wordwrap($this->_content(), $width, PHP_EOL, $width > 0 ? true : false), PHP_EOL);
        $numLines = Arr::size($lines);

        if ( $numLines > $this->getHeight() ) {
            $this->setHeight( $numLines );
        }
    }
}

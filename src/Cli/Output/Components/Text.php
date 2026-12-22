<?php

namespace BlueFission\Cli\Output\Components;

use BlueFission\Cli\Output\Support\Draw;
use BlueFission\Behavioral\{IDispatcher, Dispatches};
use BlueFission\{Arr, IObj, Str};

class Text implements IDrawable, IObj, IDispatcher
{
    use Dispatches {
        Dispatches::__construct as private initializeDispatches;
    }

    use Traits\Drawable {
        Traits\Drawable::__construct as private __componentConstruct;
        Traits\Drawable::update as private componentUpdate;
    }
    use Traits\CanResize;
    use Traits\CanMove;

    protected bool $_responsive;
    protected bool $_overflow;

    public function __construct(int $x = 0, int $y = 0, int $width = 10, int $height = 5, string $content = '', int $zIndex = 0, bool $overflow = false, bool $responsive = false)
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

        $this->componentUpdate();
    }

    protected function calculateOverflow(): void
    {
        $width = $this->getWidth();
        $lines = Str::split(wordwrap($this->_content->val(), $width, PHP_EOL, $width > 0 ? true : false), PHP_EOL);
        $numLines = Arr::size($lines);

        if ( $numLines > $this->getHeight() ) {
            $this->setHeight( $numLines );
        }
    }
}

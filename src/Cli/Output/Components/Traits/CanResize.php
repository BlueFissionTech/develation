<?php

namespace BlueFission\Cli\Output\Components\Traits;

trait CanResize {

    public function setWidth(int $width): void
    {
        if ( $this->width->val() != $width) {
            $this->_needsRedraw = true;
        }

        $this->width->val($width);
    }

    public function setHeight(int $height): void
    {
        if ( $this->height->val() != $height) {
            $this->_needsRedraw = true;
        }

        $this->height->val($height);
    }

    public function setDimensions(int $width, int $height): void
    {
        $this->setWidth($width);
        $this->setHeight($height);
    }

}
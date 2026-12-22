<?php

namespace BlueFission\Cli\Output\Components;

use BlueFission\Cli\Output\Support\Draw;
use BlueFission\Cli\Output\Console;
use BlueFission\Behavioral\{IDispatcher, Dispatches};
use BlueFission\{Arr, IObj};

class TextOutput implements IObj, IDrawable, IDispatcher
{
    use Traits\Drawable {
        Traits\Drawable::__construct as private __componentConstruct;
        Traits\Drawable::addChild as public componentAddChild;
        Traits\Drawable::removeChild as public componentRemoveChild;
        Traits\Drawable::draw as public componentDraw;
    }
    use Traits\CanResize;
    use Traits\Collides;
    use Traits\CollidesChildren;
    use Dispatches {
        Dispatches::__construct as private initializeDispatches;
    }

    protected int $_bufferSize;
    protected Arr $_lines;
    protected int $_scrollTop; // The topmost visible line of the content
    protected int $_sequence = 0;

    public function __construct(int $x = 0, int $y = 0, int $width = 80, int $height = 24, int $bufferSize = 1024, int $zIndex = 0)
    {
        $this->initializeDispatches();
        $this->__componentConstruct($x, $y, $width, $height, '', $zIndex);
        $this->_bufferSize = $bufferSize;
        $this->_lines = Arr::make();

        $this->_scrollTop = 0;
    }

    public function addLine(string $line): void
    {
        $this->_sequence++;
        $this->addChild(new Text(0, 0, $this->getWidth(), 1, $line, $this->_sequence, true, false));

        if ( $this->_stage?->getDisplayMode() == Console::DYNAMIC_MODE ) {
            $this->_scrollTop = $this->calculateScrollTop();
            $this->update();
        }
    }

    public function addChild(IDrawable $child): void
    {
        $this->componentAddChild($child);
        if ( $this->_stage?->getDisplayMode() == Console::STATIC_MODE ) {
            $child->update();
            $output = $child->draw();
            $this->_stage->send(Arr::join($output, PHP_EOL));
        }
    }

    public function removeChild(IDrawable $child): void
    {
        $this->componentRemoveChild($child);
        $this->_needsRedraw = true;
    }

    protected function calculateScrollTop(): int
    {
        if ($this->_lines->size() <= $this->getHeight()) {
            return 0;
        }

        $scrollTop = $this->_lines->size() - $this->getHeight();

        return $scrollTop;
    }

    public function update(): void
    {
        $newBottom = 0;
        foreach ($this->_children as $child) {
            if (method_exists($child, 'setY')) {
                $child->setY($newBottom);
            }
            $newBottom += $child->getHeight();
        }

        $newWidth = $this->getWidth();
        $newHeight = $this->getHeight();

        if ( $this->_parent ) {
            $newWidth = $this->_parent->getWidth();
            $newHeight = $this->_parent->getHeight();
        }

        $this->setDimensions($newWidth, $newHeight);

        foreach ($this->_children as $key => $child) {
            if ($child->getY() + $child->getHeight() < 0) {
                unset($this->_children[$key]);
            }
        }
    }

    public function draw(): array
    {
        $contents = $this->componentDraw();
        $this->_lines = Arr::make($contents);

        return $contents;
    }

    public function getCharacterAtPosition(int $x, int $y): string
    {
        $line = ConsoleDisplayUtil::parseAnsiCodes($this->_lines[$y] ?? '')['content'] ?? '';
        return $line[$x] ?? ' ';
    }

    public function scroll(int $top): void
    {
        $this->_scrollTop = $top;
    }

    public function clear(): IObj
    {
        $this->_lines->val([]);
        $this->update();

        return $this;
    }
}

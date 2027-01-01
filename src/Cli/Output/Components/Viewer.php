<?php

namespace BlueFission\Cli\Output\Components;

use BlueFission\Cli\Output\Support\Draw;
use BlueFission\Cli\Output\Elements\{StatusBar, TextInput, Panel};
use BlueFission\Cli\Output\IRenderable;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\Dispatches;
use BlueFission\IObj;
use BlueFission\Arr;
use BlueFission\Str;

class Viewer implements IDrawable, IDispatcher, IObj
{
    use Dispatches;
    use Traits\Drawable {
        Traits\Drawable::__construct as private __componentConstruct;
        Traits\Drawable::setContent as public componentContent;

    }
    use Traits\CanResize;
    use Traits\CanMove;

    protected array $_panelConfig = [];

    public function __construct(int $x = 0, int $y = 0, int $width = 150, int $height = 10, string $content = '', int $zIndex = 0, bool $overflow = false, bool $responsive = false, array $panelConfig = [])
    {
        $this->initializeDispatches();
        $this->_panelConfig = $panelConfig;
        $this->__componentConstruct($x, $y, $width, $height, '', $zIndex);
        
        $panel = $this->buildPanel($content);
        $this->_content->val((string)$panel);
        $this->_responsive = $responsive;
        $this->_overflow = $overflow;

        if ( $this->_overflow ) {
            $this->calculateOverflow();
        }
    }

    private function buildPanel(string|IRenderable $content): IRenderable
    {
        $status = (new StatusBar())
            ->set('phase', 'processing')
            ->set('items', '4')
            ->set('mode', 'interactive');

        $input = new TextInput('', 
            ['placeholder' => 'Enter Text',
                'outline' => false,
                'color' => 'blue',
                'multiline' => false,
                'wrap' => false,
                'overflow' => 'clip'
            ]);

        $defaults = [
                'title' => 'Panel Name',
                'width' => $this->getWidth(),
                'height' => $this->getHeight(),
                'collapsible' => true,
                'scroll' => 'auto',
                'scrollOffset' => 0,
                'footer' => '> '.$input,
                'status' => $status,
                'colors' => [
                    'title' => 'cyan',
                    'status' => ['styles' => ['dim']],
                ],
            ];
        $panel = new Panel((string)$content, array_replace_recursive($defaults, $this->_panelConfig));

        return $panel;
    }

    public function setContent(string|IRenderable $content): void
    {
        $panel = $this->buildPanel($content);

        $this->componentContent($panel);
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

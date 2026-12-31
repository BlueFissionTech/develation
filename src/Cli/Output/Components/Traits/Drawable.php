<?php

namespace BlueFission\Cli\Output\Components\Traits;

use BlueFission\Cli\Output\Support\Draw;\nuse BlueFission\Cli\Output\Support\TerminalText;
use BlueFission\Cli\Output\Components\IDrawable;
use BlueFission\Cli\Output\IRenderable;
use BlueFission\Collections\Collection;
use BlueFission\Cli\Stage;
use BlueFission\{Str, Num, Arr, DataTypes, HasProperties, HasPropertyState};

trait Drawable
{
    use HasPropertyState;
    use HasProperties;

    protected Str $_content;
    protected Arr $_renderedLines;
    protected ?IDrawable $_parent;
    protected Collection $_children;
    protected bool $_needsRedraw;
    protected ?Stage $_stage;

    public function __construct(int $x = 0, int $y = 0, int $width = 10, int $height = 5, string $content = '', int $zIndex = 0)
    {
        $this->_exposeValueObject = true;
        $this->_lockDataType = true;

        if (!isset($this->_data)) {
            $this->_data = [];
        }

        $componentMembers = [
            'x' => [$x, DataTypes::INTEGER], 
            'y' => [$y, DataTypes::INTEGER],
            'z' => [$y, DataTypes::INTEGER],
            'width' => [$width, DataTypes::INTEGER], 
            'height' => [$height, DataTypes::INTEGER], 
        ];

        foreach ($componentMembers as $key=>$value) {
            $this->addOrUpdateField($key, $value[0], $value[1]);
        }

        $this->x = $x;
        $this->y = $y;
        $this->z = $zIndex;
        $this->width = $width;
        $this->height = $height;

        $this->_content = Str::make($content);
        $this->_children = new Collection();
        $this->_needsRedraw = true; // Initially needs to be drawn
        $this->_renderedLines = Arr::make([]);

        $this->_stage = null;
        $this->_parent = null;

        $this->initializeProperties();

        // Constrain positive-only numerical values
        $this->x->constraint(fn(&$v) => $v = $v < 0 ? 0 : $v);
        $this->y->constraint(fn(&$v) => $v = $v < 0 ? 0 : $v);
        $this->width->constraint(fn(&$v) => $v = abs($v) );
        $this->height->constraint(fn(&$v) => $v = abs($v) );
    }

    public function getX(): int
    {
        return $this->x->val();
    }

    public function getY(): int
    {
        return $this->y->val();
    }

    public function getWidth(): int
    {
        return $this->width->val();
    }

    public function getHeight(): int
    {
        return $this->height->val();
    }

    public function getContent(): string
    {
        return $this->_content->val();
    }

    public function setContent(string|IRenderable $content): void
    {
        $change = $this->_content->snapshot()->val((string)$content)->delta();
        $this->_content->clearSnapshot();

        if ( $change != 0) {
            $this->_needsRedraw = true;
        }
    }

    public function getZIndex(): int
    {
        return $this->z->val();
    }

    public function setZIndex(int $zIndex): void
    {
        if ( $this->z->val() != $zIndex) {
            $this->_needsRedraw = true;
        }

        $this->z->val($zIndex);
    }

    public function draw(): array
    {
        $lines = Draw::wrapAnsi($this->getContent(), $this->getWidth(), $this->getHeight());
        $lines = array_slice($lines, 0, $this->getHeight());
        $this->_children->sort(fn($a, $b) => $a->getZIndex() <=> $b->getZIndex());

        foreach ($this->_children as $child) {
            $child->update();
            $childLines = $child->draw();
            $childX = $child->getX();
            $childY = $child->getY();

            foreach ($childLines as $index => $line) {
                $targetY = $childY + $index;
                if ($targetY < 0 || $targetY >= $this->getHeight()) {
                    continue;
                }

                $base = $lines[$targetY] ?? '';
                $lines[$targetY] = TerminalText::overlay(
                    $base,
                    $line,
                    $childX,
                    $this->getWidth()
                );
            }
        }

        while (count($lines) < $this->getHeight()) {
            $lines[] = str_repeat(' ', $this->getWidth());
        }

        $this->_needsRedraw = $lines && $this->_renderedLines->snapshot()->val($lines)->delta() != 0;
        $this->_renderedLines->clearSnapshot();

        return $lines;
    }

    public function needsRedraw(): bool
    {
        if ( 
            $this->_renderedLines->size() > 0 
            && $this->_stage?->getDisplayMode() == Stage::STATIC_MODE 
        ) {
            return false;
        }

        foreach ($this->_children as $child) {
            if ( $child->needsRedraw() ) {
                return true;
            }
        }

        return $this->_needsRedraw;
    }

    public function requestRedraw(): void
    {
        $this->_needsRedraw = true;

        foreach ($this->_children as $child) {
            if (method_exists($child, 'requestRedraw')) {
                $child->requestRedraw();
            }
        }
    }

    public function setParent(IDrawable $parent = null): void
    {
        $this->_parent = $parent;
        if ($parent) {
            $parent->registerChildComponent($this);
        }
    }

    public function getParent(): ?IDrawable
    {
        return $this->_parent;
    }

    public function addChild(IDrawable $child): void
    {
        $this->_children[] = $child;
        $child->setParent($this);
        $this->registerChildComponent($child);
        if ( $this->_stage?->getDisplayMode() == Stage::DYNAMIC_MODE ) {
            $this->_needsRedraw = true;
        }
    }

    public function removeChild(IDrawable $child): void
    {
        $this->_children = $this->_children->filter(fn($c) => $c !== $child);
        $child->setParent(null);
    }

    public function getChildren(): Collection
    {
        return $this->_children;
    }

    public function getAbsoluteX(): int
    {
        $x = $this->getX();
        $parent = $this->getParent();
        while ($parent) {
            $x += $parent->getX();
            $parent = $parent->getParent();
        }
        return $x;
    }

    public function getAbsoluteY(): int
    {
        $y = $this->getY();
        $parent = $this->getParent();
        while ($parent) {
            $y += $parent->getY();
            $parent = $parent->getParent();
        }
        return $y;
    }

    public function registerChildComponent(IDrawable $component): IDrawable
    {
        if ($component instanceof Cursor || $component instanceof Prompt) {
            if ($this->_parent) {
                $this->_parent->registerChildComponent($component);
            } else if ($this->_stage) {
                $this->_stage->registerInteractives($component);
            }
        }

        foreach ($component->getChildren() as $child) {
            $component->registerChildComponent($child);
        }

        return $this;
    }

    public function setStage(Stage $stage): IDrawable
    {
        $this->_stage = $stage;
        foreach ($this->_children as $child) {
            $child->setStage($stage);
            $stage->registerInteractives($child);
        }
     
        return $this;
    }

    public function update(): void
    {
        // Update logic here
    }

    // via https://stackoverflow.com/questions/11239597/substr-replace-encoding-in-php
    protected function mbSubstrReplace($original, $replacement, $position, $length)
    {
        $startString = mb_substr($original, 0, $position, "UTF-8");
        $endString = mb_substr($original, $position + $length, mb_strlen($original), "UTF-8");

        $out = $startString . $replacement . $endString;

        return $out;
    }
}

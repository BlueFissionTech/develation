<?php

namespace BlueFission\Cli\Output\Components;

use BlueFission\Cli\Stage;
use BlueFission\Cli\Output\Components\Caret;
use BlueFission\Behavioral\Behaviors\{Event, Action, Meta};
use BlueFission\Behavioral\{IDispatcher, Dispatches};
use BlueFission\{Str, Num, Arr, IObj};
use BlueFission\Cli\Tools\IPromptHinter;

class REPL implements IObj, IDrawable, IDispatcher
{
    use Dispatches {
        Dispatches::__construct as private initializeDispatches;
    }

    use Traits\Drawable {
        Traits\Drawable::__construct as private __componentConstruct;
        Traits\Drawable::setStage as private componentSetStage;
        Traits\Drawable::update as private componentUpdate;
    }
    use Traits\CanResize;
    
    protected TextOutput $_textOutput;
    protected Prompt $_prompt;
    protected Caret $_caret;
    protected Text $_hint;
    protected ?IPromptHinter $_promptHinter = null;
    protected string $_hintContent = '';
    protected bool $_inputSuspended = false;

    public function __construct(string|Str|Drawable $content = '', int $bufferSize = 1024)
    {
        $this->initializeDispatches();
        $this->__componentConstruct(0, 0, 80, 24, '', 0);
        $this->_textOutput = new TextOutput(0, 0, $this->getWidth(), $this->getHeight() - 1, $bufferSize);
        $this->_prompt = new Prompt(0, $this->getHeight() - 1, $this->getWidth(), '', 1, true);
        $this->_hint = new Text(0, $this->getHeight() - 1, $this->getWidth(), 1, '', 2, false, false);
        $this->_caret = new Caret($this->_prompt->getLength(), $this->getHeight() - 1, 3);

        if ($content != '') {
            $this->addContent($content);
        }

        $this->addChild($this->_textOutput);
        $this->addChild($this->_prompt);
        $this->addChild($this->_hint);
        $this->addChild($this->_caret);
    }

    public function addContent(string|Str|Drawable $content) {
        if ($content instanceof Drawable) {
            $this->_textOutput->addChild($content);
            return;
        }

        if ($content instanceof Str) {
            $content = $content->val();
        }
        
        $this->_textOutput->addLine($content);
    }

    public function setContent(string $content): void
    {
        $this->addContent($content);
    }

    public function setStage( Stage $stage ): IDrawable
    {
        $this->_textOutput->setStage($stage);
        $this->_prompt->setStage($stage);
        $this->_caret->setStage($stage);

        $stage->when(Action::PROCESS, function($b, $m) {
            $data = $m->data[0];
            if ( !$data?->content || !$data?->channel ) return;

            if ($data?->channel == 'stdio') {
                $this->handleInput($data?->content);
            }
        });
        $stage->when(Event::RECEIVED, function($b, $m) {
            $data = $m->data[0];
            if ( !$data?->content || !$data?->channel ) return;

            if ($data?->channel == 'stdio') {
                $this->readInput($data?->content);
            }

            if ($data?->channel == 'system') {
                $this->appendSystemOutput((string)($data?->content ?? ''));
            }
        });

        return $this->componentSetStage($stage);
    }

    public function setPromptHinter(?IPromptHinter $hinter): static
    {
        $this->_promptHinter = $hinter;
        $this->updateHint($this->inputValue());

        return $this;
    }

    public function updatePromptContent(string $content): void
    {
        $this->_prompt->updateContent($content);
    }

    public function update(): void
    {
        $newWidth = $this->getWidth();
        $newHeight = $this->getHeight();

        if ( $this->_parent ) {
            $newWidth = $this->_parent->getWidth();
            $newHeight = $this->_parent->getHeight();
        }

        $this->setDimensions($newWidth, $newHeight);

        if ($this->_inputSuspended) {
            $this->_textOutput->setDimensions($newWidth, Num::max(1, $newHeight));
            $offscreen = $newHeight;
            $this->_prompt->setDimensions(0, 1);
            $this->_prompt->setY($offscreen);
            $this->_hint->setDimensions(0, 1);
            $this->_hint->setY($offscreen);
            $this->_caret->setPosition(0, $offscreen);
        } else {
            $this->_textOutput->setDimensions($newWidth, Num::max(1, $newHeight - 1));
            $this->_prompt->setDimensions($newWidth, 1);
            $this->_prompt->setY($newHeight - 1);
            $this->updateHintPosition();
            $this->_caret->setPosition($this->_prompt->getLength(), $this->_prompt->getY());
        }
        $this->componentUpdate();
    }

    public function readInput($input = null): void
    {
        if ($this->_inputSuspended) {
            return;
        }

        if ($input) {
            $this->updatePromptContent($input);
            $this->updateHint($input);
            $this->_caret->setPosition($this->_prompt->getLength(), $this->_prompt->getY());
        }
    }

    public function handleInput($input = null): void
    {
        if ($this->_inputSuspended) {
            return;
        }

        if ($input) {
            $this->_prompt->setActive(false);

            if ($this->_stage && $this->_stage->getDisplayMode() === Stage::DYNAMIC_MODE) {
                $lines = $this->_prompt->draw();
                foreach ($lines as $line) {
                    $this->_textOutput->addLine($line);
                }
            }

            if ($this->_stage) {
                $this->_stage->perform(Event::PROCESSED, new Meta(data: $input));
            }

            $this->newPrompt();
        }
    }

    public function newPrompt(): void
    {
        $this->_prompt->updateContent('');
        $this->_prompt->setActive(true);
        $this->updateHint('');
        $this->_caret->setPosition($this->_prompt->getLength(), $this->_prompt->getY());
    }

    public function suspendInput(): void
    {
        $this->_inputSuspended = true;
        $this->_prompt->setActive(false);
        $this->_prompt->updateContent('');
        $this->_hint->setContent('');
        $this->_hintContent = '';
        $this->update();
    }

    public function resumeInput(): void
    {
        $this->_inputSuspended = false;
        $this->_prompt->setActive(true);
        $this->update();
        $this->newPrompt();
    }

    public function inputValue(): string
    {
        return $this->_prompt->getContent();
    }

    public function hintValue(): string
    {
        return $this->_hintContent;
    }

    private function updateHintPosition(): void
    {
        $hintX = $this->_prompt->getLength();
        $hintY = $this->_prompt->getY();
        $availableWidth = Num::max(0, $this->getWidth() - $hintX);

        $this->_hint->setPosition($hintX, $hintY);
        $this->_hint->setDimensions($availableWidth, 1);
    }

    private function updateHint(string $input): void
    {
        $hint = $this->_promptHinter?->hint($input) ?? '';
        $this->updateHintPosition();

        $rendered = $this->formatHintOutput($hint);
        if ($hint !== $this->_hintContent) {
            $this->_hintContent = $hint;
        }

        $this->_hint->setContent($rendered);
    }

    private function formatHintOutput(string $hint): string
    {
        $availableWidth = $this->_hint->getWidth();
        if ($availableWidth <= 0) {
            return '';
        }

        $output = $hint === '' ? '' : "\033[90m{$hint}\033[0m";
        $visibleLength = $this->visibleLength($output);
        $pad = $availableWidth - $visibleLength;
        if ($pad > 0) {
            $output .= Str::repeat(' ', $pad);
        } elseif ($output === '' && $availableWidth > 0) {
            $output = Str::repeat(' ', $availableWidth);
        }

        return $output;
    }

    private function visibleLength(string $value): int
    {
        $stripped = preg_replace('/\e\\[[0-9;]*m/', '', $value);
        return mb_strlen($stripped ?? '');
    }

    private function appendSystemOutput(string $output): void
    {
        if ($output === '') {
            return;
        }

        $lines = preg_split('/\r\n|\r|\n/', $output);
        if (!Arr::is($lines)) {
            $this->addContent($this->formatSystemLine($output));
            return;
        }

        $lastIndex = Arr::size($lines) - 1;
        if ($lastIndex >= 0 && $lines[$lastIndex] === '') {
            array_pop($lines);
        }

        foreach ($lines as $line) {
            $this->addContent($this->formatSystemLine($line));
        }
    }

    private function formatSystemLine(string $line): string
    {
        return "\033[33m{$line}\033[39m";
    }
}

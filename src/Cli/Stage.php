<?php

namespace BlueFission\Cli;

use BlueFission\Cli\Input\Managers\KeyInputManager;
use BlueFission\Cli\Output\Managers\DisplayManager;
use BlueFission\Cli\Output\Components\{IDrawable, Cursor, Prompt};
use BlueFission\Cli\Output\Support\Draw;
use BlueFission\Cli\Tools\{IPromptCompleter, IPromptHinter};
use BlueFission\Behavioral\{Behaves, IDispatcher, IBehavioral};
use BlueFission\Behavioral\Behaviors\{Event, Action, State, Meta};
use BlueFission\Collections\Collection;
use BlueFission\Data\Message;
use BlueFission\{Str, Arr};

class Stage implements IDispatcher, IBehavioral
{
    use Behaves {
        Behaves::__construct as private __bConstruct;
    }

    const STATIC_MODE = 'static';
    const DYNAMIC_MODE = 'dynamic';

    protected $_displayMode;

    protected $_displayManager;
    protected $_keyInputManager;

    protected string $_buffer = '';
    protected Collection $_components;
    protected array $_content = [];
    protected array $_size = [];
    protected Arr $_inputChannels;
    protected Arr $_specialChars;

    protected ?Cursor $_activeCursor = null;
    protected ?Prompt $_activePrompt = null;
    protected ?IPromptHinter $_promptHinter = null;
    protected ?IPromptCompleter $_promptCompleter = null;

    public function __construct(DisplayManager $displayManager, KeyInputManager $keyInputManager)
    {
        $this->_displayManager = $displayManager;
        $this->_keyInputManager = $keyInputManager;
        $this->_components = new Collection();
        $this->_inputChannels = Arr::make();

        $this->_displayMode = self::STATIC_MODE;

        $this->__bConstruct();
    }

    public function setPromptHinter(?IPromptHinter $hinter): Stage
    {
        $this->_promptHinter = $hinter;

        return $this;
    }

    public function setPromptCompleter(?IPromptCompleter $completer): Stage
    {
        $this->_promptCompleter = $completer;

        return $this;
    }

    public function setDisplayMode($mode): void
    {
        $this->_displayMode = $mode;
    }

    public function getDisplayMode(): string
    {
        return $this->_displayMode;
    }

    public function addComponent(IDrawable $component): Stage
    {
        $this->_components[] = $component;
        // usort($this->_components, fn($a, $b) => $a->getZIndex() <=> $b->getZIndex());
        $this->_components->sort(fn($a, $b) => $a->getZIndex() <=> $b->getZIndex());
        $this->checkForActiveComponents($component);
        $component->setStage($this);
        
        return $this;
    }

    public function removeComponent(IDrawable $component): Stage
    {
        // $this->_components = array_filter($this->_components, fn($c) => $c !== $component);
        $this->_components->filter(fn($c) => $c !== $component);
        if ($component === $this->_activeCursor) {
            $this->_activeCursor = null;
        }
        if ($component === $this->_activePrompt) {
            $this->_activePrompt = null;
        }

        return $this;
    }

    public function registerInteractives(IDrawable $component): Stage
    {
        $this->checkForActiveComponents($component);

        return $this;
    }

    public function registerInputChannel($name): Stage
    {
        $this->_inputChannels->set($name, '');

        return $this;
    }

    public function output(string $content, ?string $channelName = null): void
    {
        if ( !$channelName ) {
            $channelName = $this->_inputChannels->keys()->shift();
        }

        if (! $this->_inputChannels->keys()->has($channelName) ) {
            throw(new \Exception('Input channel not registered'));
        }

        $this->_inputChannels[$channelName] = $content;
        $this->trigger(Event::RECEIVED, new Meta(data: new Message( channel: $channelName, content: $content)));
    }

    protected function checkForActiveComponents(IDrawable $component): void
    {
        if ($component instanceof Cursor) {
            $this->_activeCursor = $component;
        }
        if ($component instanceof Prompt) {
            $this->_activePrompt = $component;
        }

        foreach ($component->getChildren() as $child) {
            $this->checkForActiveComponents($child);
        }
    }

    public function render(): Stage
    {
        // $this->_size = $this->getDisplaySize();

        $lines = [];

        foreach ($this->_components as $component) {
            // @TODO: Disable subsequent component updates to screen in `static` mode (for LLM agents and "chat" based output)
            $component->update();
            $componentLines = $component->draw();
            $x = $component->getX();
            $y = $component->getY();


            foreach ($componentLines as $index => $line) {
                $parsedLine = Draw::parseAnsiCodes($line);
                $lineContent = $parsedLine['content'];
                $lineLength = mb_strlen($lineContent);

                $targetLine = $y + $index;

                if (!isset($lines[$targetLine])) {
                    $lines[$targetLine] = Str::repeat(' ', $x) . $line;
                } else {
                    $lines[$targetLine] = substr_replace(
                        $lines[$targetLine],
                        $lineContent,
                        $x,
                        $lineLength
                    );
                }
            }
        }

        $this->addToContent(Arr::join($lines, PHP_EOL));

        return $this;
    }


    public function addToContent($input, $args = []) {
        $lines = Str::split($input, PHP_EOL);
        foreach($lines as $line) {
            $this->_content[] = ['line'=>$line, 'args'=>$args];
        }
    }

    public function send($input) {
        $this->_displayManager->send($input);
    }

    public function displayManager(): DisplayManager
    {
        return $this->_displayManager;
    }

    public function update(): Stage 
    {
        $this->_displayManager->update();

        return $this;
    }

    public function display(): Stage
    {
        if ( $this->needsRedraw() ) {
            $this->update()->render()->draw();
        } else {
            $this->print();
        }

        return $this;
    }

    public function print(): Stage
    {
        if ( Arr::size($this->_content) == 0 ) {
            return $this;
        }

        foreach($this->_content as $content) {
            $this->_displayManager->display($content['line'] . PHP_EOL, $content['args']);
        }
        $this->_displayManager->print();
        $this->_content = [];

        return $this;
    }

    public function draw(): Stage 
    {
        foreach($this->_content as $content) {
            $this->_displayManager->display($content['line'] . PHP_EOL, $content['args']);
        }

        $this->_displayManager->draw();

        // If there is an active cursor drawn to the screen, move the console cursor to that position
        if ($this->_activeCursor) {
            $cursorY = $this->_activeCursor->getAbsoluteY() + 1;
            $cursorX = $this->_activeCursor->getAbsoluteX() + 1;
            echo "\033[" . $cursorY . ";" . $cursorX . "H";
            // Show the cursor only in static mode to avoid double cursors in dynamic draws.
            if ($this->getDisplayMode() === self::STATIC_MODE) {
                echo "\033[?25h";
            } else {
                echo "\033[?25l";
            }
        }

        $this->_content = [];

        return $this;
    }

    public function listen(): Stage
    {
        // If there is a `Prompt` drawn to the screen whose `Prompt::getActive()` is `true`, then listen for input
        if ($this->_activePrompt && $this->_activePrompt->getActive()) {
            $this->perform(State::RECEIVING);
            $input = $this->input();
            if ($input != '') {
                $this->processInput($input);
            }
            $this->halt(State::RECEIVING);
        }

        // On return key press, set the `Prompt::active` property to `false`
        return $this;
    }

    public function inputSilent( $prompt = "" ) {
        if (preg_match('/^win/i', PHP_OS)) {
            $vbscript = sys_get_temp_dir() . 'prompt_password.vbs';
            file_put_contents(
              $vbscript, 'wscript.echo(InputBox("'
              . addslashes($prompt)
              . '", "", "password here"))');
            $command = "cscript //nologo " . escapeshellarg($vbscript);
            $password = rtrim(shell_exec($command));
            unlink($vbscript);
            return $password;
        } else {
            $command = "/usr/bin/env bash -c 'echo OK'";
            if (rtrim(shell_exec($command)) !== 'OK') {
                trigger_error("Can't invoke bash");
                return;
            }
            $command = "/usr/bin/env bash -c 'read -s -p \""
              . addslashes($prompt)
              . "\" mypassword && echo \$mypassword'";
            $password = rtrim(shell_exec($command));
            echo "\n";
            return $password;
        }
    }

    public function input( $input = null ) {
        if ( $input || $input = $this->capture() ) {
            return $input;
        }
        return '';
    }

    protected function capture() {
        return $this->_keyInputManager->capture();
    }

    public function needsRedraw() {
        if ( $this->getDisplayMode() == self::STATIC_MODE && Arr::size($this->_content) > 0) { 
            return false;
        }

        foreach( $this->_components as $component ) {
            if ( $component->needsRedraw() ) {
                return true;
            }
        }

        return false;
    }

    private function processInput($input) {

        if ( !isset($this->_specialChars) ) {
            // Special characters like backspace, up, down, etc
            $this->_specialChars = Arr::make([
                "\e[A" => 'UP',
                "\e[B" => 'DOWN',
                "\e[C" => 'RIGHT',
                "\e[D" => 'LEFT',
                "\e[3~" => 'DELETE',
                "\e[1~" => 'HOME',
                "\e[4~" => 'END',
                "\e[5~" => 'PAGE_UP',
                "\e[6~" => 'PAGE_DOWN',
                "\e[2~" => 'INSERT',
                "\e" => 'ESCAPE',
                "\x7F" => 'BACKSPACE',
                "\x0D" => 'NEWLINE',
                "\n" => 'ENTER',
                "\r" => 'RETURN',
                "\t" => 'TAB',
                "\0" => 'NULL',
                "\x1B" => 'ESC',
                // Arrow keys
                "\033[A" => 'UP',
                "\033[B" => 'DOWN',
                "\033[C" => 'RIGHT',
                "\033[D" => 'LEFT',
            ]);
        }

        if (! $this->_buffer) {
            $this->_buffer = '';
        }

        if ( $this->inputStartsWith($input, $this->_specialChars->flip()->get('BACKSPACE')) ) {
            // Handle backspace
            $this->_buffer = substr($this->_buffer, 0, -1);
            $this->trigger(Event::RECEIVED, new Meta(data: new Message( channel: 'stdio', content: $this->_buffer)));
            return;
        }

        if ( $this->inputStartsWith($input, $this->_specialChars->flip()->get('TAB')) ) {
            if ($this->_promptCompleter) {
                $completion = $this->_promptCompleter->complete($this->_buffer);
                if ($completion !== $this->_buffer) {
                    $this->_buffer = $completion;
                    $this->trigger(Event::RECEIVED, new Meta(data: new Message( channel: 'stdio', content: $this->_buffer)));
                }
            }
            return;
        }

        if ( $this->inputStartsWith($input, $this->_specialChars->flip()->get('UP')) ) {
            // Handle up arrow
            return;
        }

        if ( $this->inputStartsWith($input, $this->_specialChars->flip()->get('DOWN')) ) {
            // Handle down arrow
            return;
        }

        if ( $this->inputStartsWith($input, $this->_specialChars->flip()->get('RIGHT')) ) {
            // Handle right arrow by moving the cursor
            $this->send("\033[1C");
            return;
        }

        if ( $this->inputStartsWith($input, $this->_specialChars->flip()->get('LEFT')) ) {
            // Handle left arrow by moving the cursor
            $this->send("\033[1D");
            return;
        }

        $normalized = Str::replace($input, "\r", "\n");
        $segments = Str::split($normalized, "\n");
        $segmentCount = Arr::size($segments);
        foreach ($segments as $index => $segment) {
            if ($segment !== '') {
                $this->_buffer .= $segment;
            }

            $this->trigger(Event::RECEIVED, new Meta(data: new Message( channel: 'stdio', content: $this->_buffer)));

            if ($index < $segmentCount - 1) {
                $this->trigger(Action::PROCESS, new Meta(data: new Message( channel: 'stdio', content: $this->_buffer)));
                $this->_buffer = '';
            }
        }
    }

    public function clear() {
        $this->_content = [];
        $this->_displayManager->clear();
        $this->_displayManager->print();
        $this->requestRedraw();
    }

    public function clearScreen() {
        $this->_displayManager->clearScreen();
        $this->_displayManager->print();
        $this->requestRedraw();
    }

    public function getDisplaySize() {
        return $this->_displayManager->getSize();
    }

    private function requestRedraw(): void
    {
        foreach ($this->_components as $component) {
            if (method_exists($component, 'requestRedraw')) {
                $component->requestRedraw();
            }
        }
    }

    private function inputStartsWith(string $input, ?string $prefix): bool
    {
        if ($prefix === null || $prefix === '') {
            return false;
        }

        return strncmp($input, $prefix, strlen($prefix)) === 0;
    }
}

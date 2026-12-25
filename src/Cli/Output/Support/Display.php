<?php
namespace BlueFission\Cli\Output\Support;

use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\Dispatches;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\DevElation as Dev;

class Display implements IDispatcher
{
    use Dispatches;

    public function __construct()
    {
        $this->initializeDispatches();
    }

    public static function clearLine(): string
    {
        $display = new self();
        return $display->clearLineOutput();
    }

    public static function clearDisplay(): string
    {
        $display = new self();
        return $display->clearDisplayOutput();
    }

    public static function moveCursor(int $x, int $y): string
    {
        $display = new self();
        return $display->moveCursorOutput($x, $y);
    }

    public static function saveCursor(): string
    {
        $display = new self();
        return $display->saveCursorOutput();
    }

    public static function restoreCursor(): string
    {
        $display = new self();
        return $display->restoreCursorOutput();
    }

    public static function hideCursor(): string
    {
        $display = new self();
        return $display->hideCursorOutput();
    }

    public static function showCursor(): string
    {
        $display = new self();
        return $display->showCursorOutput();
    }

    public static function rewriteLine(string $text): string
    {
        $display = new self();
        return $display->rewriteLineOutput($text);
    }

    public function clearLineOutput(): string
    {
        Dev::do('_before', [$this]);
        $output = "\033[2K";
        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);
        return $output;
    }

    public function clearDisplayOutput(): string
    {
        Dev::do('_before', [$this]);
        $output = "\033[2J\033[H";
        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);
        return $output;
    }

    public function moveCursorOutput(int $x, int $y): string
    {
        list($x, $y) = Dev::apply('_in', [$x, $y]);

        Dev::do('_before', [$x, $y, $this]);
        $output = "\033[" . $y . ";" . $x . "H";
        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);
        return $output;
    }

    public function saveCursorOutput(): string
    {
        Dev::do('_before', [$this]);
        $output = "\033[s";
        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);
        return $output;
    }

    public function restoreCursorOutput(): string
    {
        Dev::do('_before', [$this]);
        $output = "\033[u";
        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);
        return $output;
    }

    public function hideCursorOutput(): string
    {
        Dev::do('_before', [$this]);
        $output = "\033[?25l";
        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);
        return $output;
    }

    public function showCursorOutput(): string
    {
        Dev::do('_before', [$this]);
        $output = "\033[?25h";
        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);
        return $output;
    }

    public function rewriteLineOutput(string $text): string
    {
        $text = Dev::apply('_in', $text);
        Dev::do('_before', [$text, $this]);
        $output = "\r" . $this->clearLineOutput() . $text;
        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);
        return $output;
    }

    public function resetLineOutput(): string
    {
        Dev::do('_before', [$this]);
        $output = Ansi::RESET;
        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);
        return $output;
    }
}

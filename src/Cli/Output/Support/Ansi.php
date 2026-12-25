<?php
namespace BlueFission\Cli\Output\Support;

use BlueFission\Val;
use BlueFission\Arr;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\DevElation as Dev;

use BlueFission\Behavioral\Behaves;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\IBehavioral;

class Ansi implements IDispatcher, IBehavioral
{
    /** ANSI reset sequence (legacy public API). */
    public const RESET = TerminalText::RESET;

    use Behaves;

    public function __construct(bool $initialize = true)
    {
        if ($initialize) {
            $this->initializeBehaves();
        }
    }

    protected static array $colors = [
        'black' => 30,
        'red' => 31,
        'green' => 32,
        'yellow' => 33,
        'blue' => 34,
        'magenta' => 35,
        'cyan' => 36,
        'white' => 37,
        'default' => 39,
        'gray' => 90,
        'bright_red' => 91,
        'bright_green' => 92,
        'bright_yellow' => 93,
        'bright_blue' => 94,
        'bright_magenta' => 95,
        'bright_cyan' => 96,
        'bright_white' => 97,
    ];

    protected static array $styles = [
        'bold' => 1,
        'dim' => 2,
        'italic' => 3,
        'underline' => 4,
        'blink' => 5,
        'reverse' => 7,
        'hide' => 8,
    ];

    public static function color($name) {
        return Ansi::$colors[$name];
    }

    public static function supportsColors(?bool $isTty = null): bool
    {
        $ansi = new self(false);
        return $ansi->supportsColorsCheck($isTty);
    }

    public static function colorize(string $text, ?string $color = null, array $styles = [], ?bool $force = null): string
    {
        $ansi = new self(false);
        return $ansi->colorizeText($text, $color, $styles, $force);
    }

    public static function highlight()
    {

    }

    public static function colorBackground()
    {
        
    }

    public static function dim(string $text, ?bool $force = null): string
    {
        $ansi = new self(false);
        return $ansi->colorizeText($text, null, ['dim'], $force);
    }

    public static function gray(string $text, ?bool $force = null): string
    {
        $ansi = new self(false);
        return $ansi->colorizeText($text, 'gray', [], $force);
    }

    public static function strip(string $text): string
    {
        $ansi = new self(false);
        return $ansi->stripText($text);
    }

    public function supportsColorsCheck(?bool $isTty = null): bool
    {
        $isTty = Dev::apply('_in', $isTty);
        Dev::do('_before', [$isTty, $this]);

        if (Val::isNull($isTty)) {
            $isTty = Tty::isTty();
        }

        $noColor = getenv('NO_COLOR');
        $term = strtolower((string)getenv('TERM'));

        if ($noColor !== false && $noColor !== '') {
            $supported = false;
        } elseif ($term === 'dumb') {
            $supported = false;
        } elseif (PHP_OS_FAMILY === 'Windows') {
            $supported = (bool)(
                getenv('ANSICON')
                || getenv('WT_SESSION')
                || getenv('ConEmuANSI') === 'ON'
                || $term === 'xterm'
                || $term === 'xterm-256color'
            );
        } else {
            $supported = true;
        }

        $result = (bool)$isTty && (bool)$supported;
        $result = (bool)Dev::apply('_out', $result);

        $this->trigger(Event::PROCESSED, new Meta(data: $result));
        Dev::do('_after', [$result, $this]);

        return $result;
    }

    public function colorizeText(string $text, ?string $color = null, array $styles = [], ?bool $force = null): string
    {
        $text = Dev::apply('_in', $text);
        $color = Dev::apply('_in', $color);
        $styles = Dev::apply('_in', $styles);
        $force = Dev::apply('_in', $force);
        Dev::do('_before', [$text, $color, $styles, $force, $this]);

        if ($force === false) {
            return $this->completeColorization($text);
        }

        if ($force !== true && !$this->supportsColorsCheck()) {
            return $this->completeColorization($text);
        }

        $codes = [];

        if (Val::isNotNull($color) && isset(self::$colors[$color])) {
            $codes[] = self::$colors[$color];
        }

        foreach ($styles as $style) {
            if (isset(self::$styles[$style])) {
                $codes[] = self::$styles[$style];
            }
        }

        if (!$codes) {
            return (string)Dev::apply('_out', $text);
        }

        $output = "\033[" . Arr::join($codes, ';') . "m"
            . $text
            . TerminalText::RESET;

        $output = $this->completeColorization($output);

        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);

        return $output;
    }

    protected function completeColorization(string $output): string
    {
        $output = (string)Dev::apply('_out', $output);

        $this->trigger(
            Event::PROCESSED,
            new Meta(data: $output)
        );

        Dev::do('_after', [$output, $this]);

        return $output;
    }

    public function stripText(string $text): string
    {
        $text = Dev::apply('_in', $text);
        Dev::do('_before', [$text, $this]);

        $output = TerminalText::stripAnsi($text);

        $output = Dev::apply('_out', $output);
        $this->trigger(Event::PROCESSED, new Meta(data: $output));
        Dev::do('_after', [$output, $this]);

        return $output;
    }
}

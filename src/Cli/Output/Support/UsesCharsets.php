<?php

namespace BlueFission\Cli\Output\Support;

use BlueFission\Arr;

trait UsesCharsets
{
    /**
     * Determine whether Unicode terminal characters are appropriate.
     *
     * This is a conservative heuristic, not a guarantee that
     * every Unicode glyph will render correctly.
     */
    public static function supportsUnicode(): bool
    {
        if (!Tty::isTty()) {
            return false;
        }

        $locale = Arr::join([
            getenv('LC_ALL') ?: '',
            getenv('LC_CTYPE') ?: '',
            getenv('LANG') ?: '',
        ], ' ');

        if (preg_match('/utf-?8/i', $locale)) {
            return true;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            return (bool)(
                getenv('WT_SESSION')
                || getenv('ANSICON')
                || getenv('ConEmuANSI') === 'ON'
            );
        }

        return false;
    }
}

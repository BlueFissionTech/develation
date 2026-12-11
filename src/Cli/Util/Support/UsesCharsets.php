<?php

namespace BlueFission\Cli\Util\Support;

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

        $environment = implode(' ', [
            getenv('LANG') ?: '',
            getenv('LC_ALL') ?: '',
            getenv('LC_CTYPE') ?: '',
        ]);

        $environmentSupportsUtf8 = (bool)preg_match(
            '/utf-?8/i',
            $environment
        );

        $phpSupportsUtf8 = function_exists('mb_internal_encoding')
            && strcasecmp(mb_internal_encoding(), 'UTF-8') === 0;

        return $environmentSupportsUtf8 || $phpSupportsUtf8;
    }
}

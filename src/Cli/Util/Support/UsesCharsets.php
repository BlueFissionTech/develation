<?php

trait UsesCharsets
{
    /**
     * Makes sure the terminal supports unicode and if it doesnt, or is outputting to a log or ascii env
     * returns false. Nix and Windows support
     * 
     * @return bool if this terminal supports unicode characters or not
     */
    public static function supportsUnicode() :bool
    {
        // Check if the output is a terminal
        if (!function_exists('posix_isatty') || !posix_isatty(STDOUT)) {
            return false;
        }

        // Check if the terminal supports unicode
        $encoding = mb_internal_encoding();
        if ($encoding !== 'UTF-8') {
            return false;
        }

        return true;
    }
}
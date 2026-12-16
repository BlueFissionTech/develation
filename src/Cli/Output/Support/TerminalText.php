<?php

namespace BlueFission\Cli\Output\Support;

use BlueFission\Arr;
use BlueFission\Num;
use BlueFission\Str;

final class TerminalText
{
    /**
     * Match terminal control sequences and visible grapheme clusters.
     *
     * Supports CSI sequences (including SGR) and OSC sequences,
     * including hyperlinks terminated by BEL or ST.
     */
    private const TOKEN_PATTERN =
        '~\e\[[0-?]*[ -/]*[@-\\x7E]'
        . '|\e\](?:[^\a\e]|\e(?!\\\\))*(?:\a|\e\\\\)'
        . '|\X~us';

    private const ANSI_PATTERN =
        '#\\x1B\\[[0-?]*[ -/]*[@-~]'
        . '|\\x1B\\].*?(?:\\x07|\\x1B\\\\\\\\)#s';

    public const RESET = "\033[0m";

    /**
     * Remove ANSI CSI and OSC control sequences.
     */
    public static function stripAnsi(string $text): string
    {
        return Str::make($text)
            ->replacePattern(self::ANSI_PATTERN, '')
            ->val();
    }

    /**
     * Calculate visible terminal columns.
     *
     * mb_strwidth handles wide Unicode characters. The fallback counts
     * grapheme clusters, but cannot reliably determine East Asian width.
     */
    public static function visibleWidth(string $text): int
    {
        $text = self::stripAnsi($text);

        $matches = [];

        if (preg_match_all('/\\X/u', $text, $matches) === false) {
            return Str::len($text);
        }

        if (!function_exists('mb_strwidth')) {
            return Arr::size($matches[0] ?? []);
        }

        $width = 0;

        foreach ($matches[0] as $grapheme) {
            $width += self::graphemeWidth($grapheme);
        }

        return $width;
    }

    /**
     * Measure one grapheme cluster in terminal columns.
     *
     * mb_strwidth counts decomposed combining marks as additional columns.
     * Treat ordinary combining sequences as the width of their base
     * character, while retaining the conventional two-column width for
     * emoji presentation and multi-codepoint emoji sequences.
     */
    private static function graphemeWidth(string $grapheme): int
    {
        if (
            preg_match(
                '/[\\x{200D}\\x{FE0F}\\x{20E3}]|[\\x{1F1E6}-\\x{1F1FF}]/u',
                $grapheme
            ) === 1
        ) {
            return 2;
        }

        $base = preg_replace('/\\p{M}/u', '', $grapheme);

        return mb_strwidth($base === null ? $grapheme : $base, 'UTF-8');
    }

    /**
     * Truncate to a maximum number of visible terminal columns.
     */
    public static function truncate(
        string $text,
        int $width,
        string $ellipsis = '...'
    ): string {
        $width = (int) Num::max(0, $width);

        if (self::visibleWidth($text) <= $width) {
            return $text;
        }

        if ($width === 0) {
            return '';
        }

        $ellipsisWidth = self::visibleWidth($ellipsis);

        if ($ellipsisWidth > $width) {
            return self::sliceVisible($ellipsis, $width);
        }

        $prefix = self::sliceVisible(
            $text,
            $width - $ellipsisWidth
        );

        return $prefix . $ellipsis;
    }

    /**
     * Pad text to a target visible width.
     *
     * Alignment: left, right, or center.
     * The pad string must occupy exactly one visible column.
     */
    public static function pad(
        string $text,
        int $width,
        string $alignment = 'left',
        string $pad = ' '
    ): string {
        $width = (int) Num::max(0, $width);
        $missing = $width - self::visibleWidth($text);

        if ($missing <= 0) {
            return $text;
        }

        if (self::visibleWidth($pad) !== 1) {
            throw new \InvalidArgumentException(
                'Padding must have a visible width of one column.'
            );
        }

        $alignment = Str::lower($alignment);

        $left = 0;
        $right = 0;

        switch ($alignment) {
            case 'right':
                $left = $missing;
                break;

            case 'center':
                $left = intdiv($missing, 2);
                $right = $missing - $left;
                break;

            case 'left':
                $right = $missing;
                break;

            default:
                throw new \InvalidArgumentException(
                    "Invalid alignment: {$alignment}"
                );
        }

        return self::repeat($pad, $left)
            . $text
            . self::repeat($pad, $right);
    }

    /**
     * Truncate or pad to an exact visible width.
     */
    public static function fit(
        string $text,
        int $width,
        string $ellipsis = '...'
    ): string {
        $width = (int) Num::max(0, $width);

        if (self::visibleWidth($text) > $width) {
            return self::truncate($text, $width, $ellipsis);
        }

        return self::pad($text, $width);
    }

    /**
     * Repeat a string using the DevElation string primitive.
     */
    private static function repeat(string $text, int $count): string
    {
        return Str::make($text)
            ->repeat($count)
            ->val();
    }

    /**
     * Return the first N visible columns, preserving control sequences.
     *
     * Tracks SGR styling and OSC-8 hyperlinks to ensure terminal state
     * is properly closed when truncation occurs.
     */
    private static function sliceVisible(string $text, int $width): string
    {
        if ($width <= 0) {
            return '';
        }

        $matches = [];

        if (preg_match_all(self::TOKEN_PATTERN, $text, $matches) === false) {
            return '';
        }

        $tokens = Arr::make($matches[0]);
        $output = '';
        $visible = 0;
        $truncated = false;
        $sawSgr = false;
        $hyperlinkOpen = false;

        $tokens->each(function ($token) use (
            &$output,
            &$visible,
            &$truncated,
            &$sawSgr,
            &$hyperlinkOpen,
            $width
        ) {
            if ($truncated) {
                return;
            }

            // ANSI control tokens do not consume visible columns.
            if (preg_match(self::ANSI_PATTERN, $token) === 1) {
                $output .= $token;

                // Track all SGR sequences, including extended color codes.
                if (preg_match('~^\e\[[0-?]*[ -/]*m$~', $token) === 1) {
                    $sawSgr = true;
                }

                // Track OSC-8 hyperlink state.
                if (
                    preg_match(
                        '~^\e\]8;[^;]*;(.*?)(?:\a|\e\\\\)$~s',
                        $token,
                        $matches
                    ) === 1
                ) {
                    $hyperlinkOpen = ($matches[1] !== '');
                }

                return;
            }

            $tokenWidth = self::visibleWidth($token);

            if ($visible + $tokenWidth > $width) {
                $truncated = true;
                return;
            }

            $output .= $token;
            $visible += $tokenWidth;
        });

        if ($truncated) {
            // Close any active OSC-8 hyperlink.
            if ($hyperlinkOpen) {
                $output .= "\033]8;;\033\\";
            }

            // Reset terminal styling if any SGR sequence was encountered.
            if ($sawSgr) {
                $output .= self::RESET;
            }
        }

        return $output;
    }
}

<?php

namespace BlueFission\Cli\Util\Support;

/**
 * Shared text measurement and manipulation for terminal output.
 *
 * All width calculations operate on visible terminal columns,
 * ignoring ANSI control sequences.
 */
final class TerminalText
{
    /**
     * Remove ANSI CSI escape sequences.
     */
    public static function stripAnsi(string $text): string
    {
        return preg_replace(
            '/\e\[[0-?]*[ -\/]*[@-~]/u',
            '',
            $text
        ) ?? $text;
    }

    /**
     * Calculate the visible terminal width of text.
     *
     * mb_strwidth() accounts for wide Unicode characters and
     * combining characters when mbstring is available.
     */
    public static function visibleWidth(string $text): int
    {
        $text = self::stripAnsi($text);

        if (function_exists('mb_strwidth')) {
            return mb_strwidth($text, 'UTF-8');
        }

        // Fallback: count Unicode code points rather than bytes.
        if (preg_match_all('/./us', $text, $matches) !== false) {
            return count($matches[0]);
        }

        return strlen($text);
    }

    /**
     * Truncate text to a maximum visible width.
     *
     * ANSI sequences are preserved, and an ANSI reset is added
     * when truncation interrupts styled text.
     */
    public static function truncate(
        string $text,
        int $width,
        string $ellipsis = '...'
    ): string {
        $width = max(0, $width);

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
     * Alignment:
     * - left: content first, padding afterward
     * - right: padding first, content afterward
     * - center: padding distributed on both sides
     */
    public static function pad(
        string $text,
        int $width,
        string $alignment = 'left',
        string $pad = ' '
    ): string {
        $width = max(0, $width);
        $currentWidth = self::visibleWidth($text);
        $missing = $width - $currentWidth;

        if ($missing <= 0) {
            return $text;
        }

        if (self::visibleWidth($pad) !== 1) {
            throw new \InvalidArgumentException(
                'Padding must have a visible width of one column.'
            );
        }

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

        return str_repeat($pad, $left)
            . $text
            . str_repeat($pad, $right);
    }

    /**
     * Fit text into an exact visible width.
     *
     * Longer text is truncated; shorter text is padded.
     */
    public static function fit(
        string $text,
        int $width,
        string $ellipsis = '...'
    ): string {
        if (self::visibleWidth($text) > $width) {
            return self::truncate($text, $width, $ellipsis);
        }

        return self::pad($text, $width);
    }

    /**
     * Return the first N visible columns while preserving
     * ANSI sequences encountered before the cutoff.
     */
    private static function sliceVisible(
        string $text,
        int $width
    ): string {
        if ($width <= 0) {
            return '';
        }

        $pattern = '/\e\[[0-?]*[ -\/]*[@-~]|./us';

        if (preg_match_all($pattern, $text, $matches) === false) {
            return '';
        }

        $output = '';
        $visible = 0;
        $truncated = false;
        $hasSgr = false;

        foreach ($matches[0] as $token) {
            // Preserve ANSI control sequences without counting
            // them as visible terminal columns.
            if (preg_match('/^\e\[[0-?]*[ -\/]*[@-~]$/u', $token)) {
                $output .= $token;

                if (preg_match('/^\e\[[0-9;]*m$/', $token)) {
                    $hasSgr = true;
                }

                continue;
            }

            $tokenWidth = self::visibleWidth($token);

            if ($visible + $tokenWidth > $width) {
                $truncated = true;
                break;
            }

            $output .= $token;
            $visible += $tokenWidth;
        }

        if ($truncated && $hasSgr) {
            $output .= Ansi::RESET;
        }

        return $output;
    }
}

<?php

namespace BlueFission\Cli\Util\Support;

use BlueFission\Str;

final class BlockText
{
    use UsesCharsets;

    /**
     * Compose text into terminal rows without emitting output.
     *
     * Options:
     * - charset: auto, unicode, or ascii (default: auto)
     * - character_spacing: blank columns between adjacent non-space glyphs
     * - word_spacing: blank columns represented by each space character
     * - line_spacing: blank rows between source lines
     * - fallback: replacement character for unsupported input (default: ?)
     */
    public static function compose(
        string $text,
        string $font = 'compact',
        array $options = []
    ): array {
        $metadata = BlockAlphaNum::fonts();
        $font = Str::lower($font);

        if (!isset($metadata[$font])) {
            throw new \InvalidArgumentException("Unknown block font: {$font}");
        }

        $unknownOptions = array_diff(
            array_keys($options),
            ['charset', 'character_spacing', 'word_spacing', 'line_spacing', 'fallback']
        );

        if ($unknownOptions) {
            throw new \InvalidArgumentException(
                'Unknown BlockText option(s): ' . implode(', ', $unknownOptions)
            );
        }

        $charset = Str::lower((string)($options['charset'] ?? 'auto'));

        if ($charset === 'auto') {
            $charset = self::supportsUnicode() ? 'unicode' : 'ascii';
        }

        if (!in_array($charset, ['unicode', 'ascii'], true)) {
            throw new \InvalidArgumentException("Invalid block text charset: {$charset}");
        }

        $characterSpacing = $options['character_spacing'] ?? $metadata[$font]['spacing'];
        $wordSpacing = $options['word_spacing'] ?? $metadata[$font]['cell_width'];
        $lineSpacing = $options['line_spacing'] ?? 0;
        $fallback = (string)($options['fallback'] ?? '?');

        foreach ([
            'character_spacing' => $characterSpacing,
            'word_spacing' => $wordSpacing,
            'line_spacing' => $lineSpacing,
        ] as $name => $value) {
            if (!is_int($value) || $value < 0) {
                throw new \InvalidArgumentException(
                    "{$name} must be a non-negative integer."
                );
            }
        }

        if ($fallback !== '' && preg_match('/^.$/us', $fallback) !== 1) {
            throw new \InvalidArgumentException(
                'Fallback must be empty or exactly one character.'
            );
        }

        if ($fallback !== '' && !BlockAlphaNum::supports($fallback, $font)) {
            throw new \\InvalidArgumentException(
                "Fallback character is not supported by the {$font} font."
            );
        }

        if ($text === '') {
            return [];
        }

        $text = Str::upper($text);
        $lines = preg_split('/\R/u', $text);

        if ($lines === false) {
            throw new \InvalidArgumentException('Block text must be valid UTF-8.');
        }

        $height = $metadata[$font]['height'];
        $output = [];

        foreach ($lines as $lineIndex => $line) {
            if ($lineIndex > 0 && $lineSpacing > 0) {
                for ($space = 0; $space < $lineSpacing; $space++) {
                    $output[] = '';
                }
            }

            $rendered = self::composeLine(
                $line,
                $font,
                $charset,
                $characterSpacing,
                $wordSpacing,
                $fallback,
                $height
            );

            if (!$output) {
                $output = $rendered;
                continue;
            }

            // A new source line starts a new group of glyph-height rows.
            $output = array_merge($output, $rendered);
        }

        return $output;
    }

    /**
     * Compose text into a newline-delimited string.
     */
    public static function render(
        string $text,
        string $font = 'compact',
        array $options = []
    ): string {
        return implode("\n", self::compose($text, $font, $options));
    }

    /**
     * Compose one source line into a fixed-height row set.
     */
    private static function composeLine(
        string $line,
        string $font,
        string $charset,
        int $characterSpacing,
        int $wordSpacing,
        string $fallback,
        int $height
    ): array {
        $rows = array_fill(0, $height, '');
        $characters = preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY);

        if ($characters === false) {
            throw new \InvalidArgumentException('Block text must be valid UTF-8.');
        }

        $previousWasSpace = true;

        foreach ($characters as $character) {
            if ($character === ' ') {
                // A space is represented by the font's blank glyph area.
                $blank = str_repeat(' ', $wordSpacing);

                foreach ($rows as $rowIndex => $row) {
                    $rows[$rowIndex] .= $blank;
                }

                $previousWasSpace = true;
                continue;
            }

            $glyph = BlockAlphaNum::glyph($character, $font);

            if ($glyph === null && $fallback === '') {
                $blank = str_repeat(' ', $wordSpacing);

                foreach ($rows as $rowIndex => $row) {
                    $rows[$rowIndex] .= $blank;
                }

                $previousWasSpace = true;
                continue;
            }

            if ($glyph === null) {
                $glyph = BlockAlphaNum::glyph($fallback, $font);
            }

            if (!$previousWasSpace && $characterSpacing > 0) {
                $gap = str_repeat(' ', $characterSpacing);

                foreach ($rows as $rowIndex => $row) {
                    $rows[$rowIndex] .= $gap;
                }
            }

            foreach ($rows as $rowIndex => $row) {
                $rows[$rowIndex] .= $glyph[$charset][$rowIndex];
            }

            $previousWasSpace = false;
        }

        return $rows;
    }
}

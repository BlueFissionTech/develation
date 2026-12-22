<?php

namespace BlueFission\Cli\Output\Support;

use BlueFission\Str;
use BlueFission\Arr;
use BlueFission\Num;

final class BlockText
{
    use UsesCharsets;

    public static function compose(string $text, string $font = 'compact', array $options = []): array
    {
        $metadata = BlockAlphaNum::fonts();
        $font = Str::lower($font);
        if (!isset($metadata[$font])) {
            throw new \InvalidArgumentException("Unknown block font: {$font}");
        }

        $allowed = ['charset', 'character_spacing', 'word_spacing', 'line_spacing', 'fallback', 'shadow'];
        $unknown = Arr::diff(Arr::keys($options), $allowed);
        if ($unknown) {
            throw new \InvalidArgumentException('Unknown BlockText option(s): ' . Arr::join($unknown, ', '));
        }

        $charset = Str::lower((string)($options['charset'] ?? 'auto'));
        if ($charset === 'auto') {
            $charset = self::supportsUnicode() ? 'unicode' : 'ascii';
        }
        if (!in_array($charset, ['unicode', 'ascii'], true)) {
            throw new \InvalidArgumentException("Invalid block text charset: {$charset}");
        }

        $characterSpacing = $options['character_spacing'] ?? $metadata[$font]['spacing'];
        $wordSpacing = $options['word_spacing'] ?? ($metadata[$font]['cell_width'] ?? 4);
        $lineSpacing = $options['line_spacing'] ?? 0;
        $fallback = (string)($options['fallback'] ?? '?');
        foreach (['character_spacing' => $characterSpacing, 'word_spacing' => $wordSpacing, 'line_spacing' => $lineSpacing] as $name => $value) {
            if (!Num::isInt($value) || $value < 0) {
                throw new \InvalidArgumentException("{$name} must be a non-negative integer.");
            }
        }
        if ($fallback !== '' && preg_match('/^.$/us', $fallback) !== 1) {
            throw new \InvalidArgumentException('Fallback must be empty or exactly one character.');
        }
        if ($fallback !== '' && !BlockAlphaNum::supports($fallback, $font)) {
            throw new \InvalidArgumentException("Fallback character is not supported by the {$font} font.");
        }
        if ($text === '') {
            return [];
        }

        $lines = preg_split('/\R/u', $text);
        if ($lines === false) {
            throw new \InvalidArgumentException('Block text must be valid UTF-8.');
        }

        $output = [];
        foreach ($lines as $lineIndex => $line) {
            if ($lineIndex > 0) {
                $output = array_merge($output, array_fill(0, $lineSpacing, ''));
            }
            $output = array_merge($output, self::composeLine(
                $line, $font, $charset, (int)$characterSpacing, (int)$wordSpacing,
                $fallback, !empty($options['shadow'])
            ));
        }
        return $output;
    }

    public static function render(string $text, string $font = 'compact', array $options = []): string
    {
        return Arr::join(self::compose($text, $font, $options), "\n");
    }

    private static function composeLine(
        string $line,
        string $font,
        string $charset,
        int $characterSpacing,
        int $wordSpacing,
        string $fallback,
        bool $shadow
    ): array {
        $characters = preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) {
            throw new \InvalidArgumentException('Block text must be valid UTF-8.');
        }

        $glyphs = [];
        $height = BlockAlphaNum::fonts()[$font]['height'] + ($shadow ? 1 : 0);
        foreach ($characters as $character) {
            if ($character === ' ') {
                $glyphs[] = null;
                continue;
            }
            $glyph = BlockAlphaNum::glyph($character, $font, ['shadow' => $shadow]);
            if ($glyph === null && $fallback !== '') {
                $glyph = BlockAlphaNum::glyph($fallback, $font, ['shadow' => $shadow]);
            }
            $glyphs[] = $glyph;
            if ($glyph !== null) {
                $height = max($height, count($glyph[$charset]));
            }
        }

        $rows = array_fill(0, $height, '');
        $previousWasSpace = true;
        foreach ($glyphs as $glyph) {
            if ($glyph === null) {
                $gap = str_repeat(' ', $wordSpacing);
                foreach ($rows as $i => $row) {
                    $rows[$i] .= $gap;
                }
                $previousWasSpace = true;
                continue;
            }
            if (!$previousWasSpace && $characterSpacing > 0) {
                $gap = str_repeat(' ', $characterSpacing);
                foreach ($rows as $i => $row) {
                    $rows[$i] .= $gap;
                }
            }
            foreach ($rows as $i => $row) {
                $rows[$i] .= $glyph[$charset][$i] ?? str_repeat(' ', self::glyphWidth($glyph[$charset]));
            }
            $previousWasSpace = false;
        }
        return $rows;
    }

    private static function glyphWidth(array $rows): int
    {
        $width = 0;
        foreach ($rows as $row) {
            $width = max($width, preg_match_all('/./us', $row));
        }
        return $width;
    }
}

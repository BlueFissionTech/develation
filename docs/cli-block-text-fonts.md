# Block Text Fonts

DevElation's block-text utilities separate glyph data from text composition:

- `BlockAlphaNum` owns font metadata and individual glyphs.
- `BlockText` composes glyphs into rows and newline-delimited output.
- The caller chooses the output charset (`unicode` or `ascii`); `auto` is available through `BlockText`.

Neither class writes to the terminal. Use `BlockText::render()` with a console/output utility, or `BlockText::compose()` when an array of rows is more useful.

## Font catalogue

| Font | Grid | Character | Intended visual role |
| --- | ---: | --- | --- |
| `compact` | 3 × 5 | Tight geometric strokes | Dense labels, status displays, narrow terminals |
| `solid` | 5 × 7 | Filled, expanded strokes | General-purpose headings and prominent labels |
| `outline` | 5 × 7 | Perimeter-only strokes | Technical, architectural, instrument-panel styling |
| `shadow` | 6 × 8 | Filled strokes with a lower-right shadow | Dimensional, retro display headings |

The compact font is the authored source grid. The larger styles are currently derived from its glyph geometry:

- `solid` expands the source glyph to a 5 × 7 grid.
- `outline` keeps the perimeter cells of that expanded shape.
- `shadow` renders the expanded glyph with a one-cell lower-right shadow.

This keeps character coverage consistent across the family while giving each style a distinct rendering treatment. These derived styles are an initial coherent family, not a claim that each is a separately hand-designed typeface. Their visual proportions can be revised after reviewing the specimen output.

All four fonts currently support uppercase A–Z, digits 0–9, space, and the punctuation characters:

`.,-:!?'" ;+=/\\()[]#@&%`

Lowercase input is normalized to uppercase. Unsupported input uses the configured fallback glyph (default `?`) or a blank glyph area when `fallback` is an empty string.

## Rendering specimen

Run from the repository root:

```powershell
php examples/cli/block-text.php
```

The default displays all fonts in both Unicode and ASCII. To narrow the output:

```powershell
php examples/cli/block-text.php --font=compact --charset=ascii
php examples/cli/block-text.php --font=solid --charset=unicode
php examples/cli/block-text.php --font=outline --charset=both
php examples/cli/block-text.php --font=shadow --charset=ascii
```

The specimen includes the alphabet, digits, punctuation, a phrase, spacing, and multiline output. It deliberately calls `BlockText::render()` rather than concatenating composed rows with an empty separator. The latter collapses all glyph rows into one long terminal line and makes the output appear corrupted.

## Composer API

```php
use BlueFission\Cli\Util\Support\BlockText;

$rows = BlockText::compose('Hello, world!', 'solid', [
    'charset' => 'ascii',
    'character_spacing' => 1,
    'word_spacing' => 6,
    'line_spacing' => 1,
    'fallback' => '?',
]);

$output = BlockText::render("HELLO\nWORLD", 'outline', [
    'charset' => 'unicode',
    'line_spacing' => 1,
]);
```

Options:

| Option | Default | Meaning |
| --- | --- | --- |
| `charset` | `auto` | `auto`, `unicode`, or `ascii` |
| `character_spacing` | Font metadata | Blank columns between adjacent non-space glyphs |
| `word_spacing` | Font cell width | Blank columns for each source space |
| `line_spacing` | `0` | Blank rows between source lines |
| `fallback` | `?` | One supported replacement character, or empty string for blank space |

`compose()` returns an array of rows. `render()` joins those rows with newline characters. Neither method emits output.

## Choosing a font

The styles are deliberately functional rather than branded typeface names. Choose by terminal width and visual purpose:

- Use `compact` when information density matters most.
- Use `solid` for readable, high-contrast headings.
- Use `outline` when a lighter, technical treatment is appropriate.
- Use `shadow` sparingly for display emphasis; its additional row and column increase the footprint.

Before treating the larger styles as final, inspect the specimen in the terminals and character encodings the application supports. Terminal font rendering, glyph cell width, and Unicode support can affect the perceived result.

<?php

namespace dokuwiki\plugin\chem;

/**
 * Parses chem notation into unescaped text tokens and renders them as markup.
 *
 * This class is independent of DokuWiki and its renderers.
 */
final class ChemicalFormatter
{
    public const TOKEN_TEXT = 'text';
    public const TOKEN_SUBSCRIPT = 'subscript';
    public const TOKEN_SUPERSCRIPT = 'superscript';

    /**
     * Parse the existing notation. All offsets are byte offsets.
     *
     * Alternatives are ordered to distinguish reaction arrows, isotope
     * markers, zero oxidation states, charges and stoichiometric subscripts.
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function tokenize(string $raw): array
    {
        $pattern = <<<'REGEX'
~(?<arrow><[-=]+>|[-=]+>|<[-=]+)
 |(?<isotope>\|?[0-9]+\^)
 |(?<zero>(?<=[A-Za-z)\]])0)
 |(?<charge>(?<=[^\s<>=|+\-])\|?(?:[+-][0-9]*|[0-9]*[+-]))
 |(?<subscript>(?<=[A-Za-z)\]])[1-9][0-9]*)
~x
REGEX;

        $result = preg_match_all(
            $pattern,
            $raw,
            $matches,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL
        );
        if ($result === false) {
            throw new \RuntimeException('Unable to tokenize chemical formula.');
        }

        $tokens = [];
        $offset = 0;

        foreach ($matches as $match) {
            [$lexeme, $position] = $match[0];

            self::appendToken(
                $tokens,
                self::TOKEN_TEXT,
                substr($raw, $offset, $position - $offset)
            );

            if ($match['arrow'][0] !== null) {
                self::appendToken($tokens, self::TOKEN_TEXT, $lexeme);
            } elseif ($match['isotope'][0] !== null) {
                self::appendToken(
                    $tokens,
                    self::TOKEN_SUPERSCRIPT,
                    ltrim(substr($lexeme, 0, -1), '|')
                );
            } elseif ($match['zero'][0] !== null) {
                self::appendToken($tokens, self::TOKEN_SUPERSCRIPT, $lexeme);
            } elseif ($match['charge'][0] !== null) {
                self::appendToken($tokens, self::TOKEN_SUPERSCRIPT, ltrim($lexeme, '|'));
            } elseif ($match['subscript'][0] !== null) {
                self::appendToken($tokens, self::TOKEN_SUBSCRIPT, $lexeme);
            }

            $offset = $position + strlen($lexeme);
        }

        self::appendToken($tokens, self::TOKEN_TEXT, substr($raw, $offset));

        return $tokens;
    }

    /**
     * Keep adjacent ordinary text in a single token.
     *
     * @param list<array{0: string, 1: string}> $tokens
     */
    private static function appendToken(array &$tokens, string $type, string $text): void
    {
        if ($text === '') {
            return;
        }

        $last = count($tokens) - 1;
        if ($type === self::TOKEN_TEXT && $last >= 0 && $tokens[$last][0] === $type) {
            $tokens[$last][1] .= $text;
            return;
        }

        $tokens[] = [$type, $text];
    }

    /**
     * Escape a text token before it is inserted into HTML or XML.
     */
    private static function escape(string $text): string
    {
        return htmlspecialchars(
            $text,
            ENT_QUOTES | ENT_SUBSTITUTE | ENT_DISALLOWED | ENT_XML1,
            'UTF-8'
        );
    }

    /**
     * @param list<array{0: string, 1: string}> $tokens
     */
    public static function renderHtml(array $tokens): string
    {
        $output = '';
        foreach ($tokens as [$type, $text]) {
            $text = self::escape($text);
            $output .= match ($type) {
                self::TOKEN_TEXT => $text,
                self::TOKEN_SUBSCRIPT => '<sub>' . $text . '</sub>',
                self::TOKEN_SUPERSCRIPT => '<sup>' . $text . '</sup>',
                default => throw new \InvalidArgumentException('Unknown chemical token type: ' . $type),
            };
        }
        return $output;
    }

    /**
     * @param list<array{0: string, 1: string}> $tokens
     */
    public static function renderOdt(array $tokens): string
    {
        $output = '';
        foreach ($tokens as [$type, $text]) {
            $text = self::escape($text);
            $output .= match ($type) {
                self::TOKEN_TEXT => $text,
                self::TOKEN_SUBSCRIPT => '<text:span text:style-name="sub">' . $text . '</text:span>',
                self::TOKEN_SUPERSCRIPT => '<text:span text:style-name="sup">' . $text . '</text:span>',
                default => throw new \InvalidArgumentException('Unknown chemical token type: ' . $type),
            };
        }
        return $output;
    }

    /**
     * @param string|string[] $raw
     * @return string|string[]
     */
    public static function formatHtml(string|array $raw): string|array
    {
        if (is_array($raw)) {
            return array_map(static fn($value) => self::renderHtml(self::tokenize($value)), $raw);
        }
        return self::renderHtml(self::tokenize($raw));
    }

    /**
     * @param string|string[] $raw
     * @return string|string[]
     */
    public static function formatOdt(string|array $raw): string|array
    {
        if (is_array($raw)) {
            return array_map(static fn($value) => self::renderOdt(self::tokenize($value)), $raw);
        }
        return self::renderOdt(self::tokenize($raw));
    }
}

<?php

namespace dokuwiki\plugin\chem;

/**
 * Converts the existing chem notation to HTML or ODT markup.
 *
 * This class is independent of DokuWiki and its renderers.
 */
final class ChemicalFormatter
{
    /**
     * @param string|string[] $raw
     * @return string|string[]|null
     */
    public static function formatHtml($raw)
    {
        $pattern = [
            "/([A-Za-z\]\)]+)(0)/",
            "/[\|]?([0-9]*)[\^]/",
            "/([^ ][\]\)]?)[\|]?(([\-\+][0-9]*)|([0-9]*[\-\+]))/",
            "/([A-Z]|[a-z]|\)|\])([1-9][0-9]*)/",
        ];
        $replace = [
            "\${1}<sup>\${2}</sup>",
            "<sup>\${1}</sup>",
            "\${1}<sup>\${2}</sup>",
            "\${1}<sub>\${2}</sub>",
        ];
        return preg_replace($pattern, $replace, $raw);
    }

    /**
     * @param string|string[] $raw
     * @return string|string[]|null
     */
    public static function formatOdt($raw)
    {
        $c = self::formatHtml($raw);
        $pattern = [
            "/<sup>([^<]+)<\/sup>/",
            "/<sub>([^<]+)<\/sub>/",
        ];
        $replace = [
            "<text:span text:style-name=\"sup\">\${1}</text:span>",
            "<text:span text:style-name=\"sub\">\${1}</text:span>",
        ];
        return preg_replace($pattern, $replace, $c);
    }
}

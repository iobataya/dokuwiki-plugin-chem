<?php

use dokuwiki\Extension\SyntaxPlugin;

if (!defined('DOKU_INC')) {
    die();
}

class syntax_plugin_chem extends SyntaxPlugin
{
    public function getType(): string
    {
        return 'formatting';
    }

    public function getAllowedTypes(): array
    {
        return ['formatting', 'substition', 'disabled'];
    }

    public function getSort(): int
    {
        return 158;
    }

    public function getPType(): string
    {
        return 'normal';
    }

    public function connectTo($mode): void
    {
        $this->Lexer->addEntryPattern('<chem>(?=.*?</chem>)', $mode, 'plugin_chem');
    }

    public function postConnect(): void
    {
        $this->Lexer->addExitPattern('</chem>', 'plugin_chem');
    }

    public function handle($match, $state, $pos, Doku_Handler $handler): array
    {
        return match ($state) {
            DOKU_LEXER_ENTER, DOKU_LEXER_EXIT => [$state, ''],
            DOKU_LEXER_UNMATCHED => [$state, $match],
            default => [],
        };
    }

    public function render($mode, Doku_Renderer $renderer, $data): bool
    {
        if ($mode !== 'xhtml' && $mode !== 'odt') {
            return false;
        }

        [$state, $match] = $data;

        if ($state === DOKU_LEXER_UNMATCHED) {
            if ($mode === 'xhtml') {
                $renderer->doc .= $this->getChemFormat($match);
            } elseif (!class_exists('ODTDocument')) {
                $this->renderOdtChemFormat($renderer, $match);
            } else {
                $renderer->generateSpansfromHTMLCode($this->getChemFormat($match));
            }
        }

        return true;
    }

    public function getChemFormat($raw)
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

    public function getOdtChemFormat($raw)
    {
        $c = $this->getChemFormat($raw);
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

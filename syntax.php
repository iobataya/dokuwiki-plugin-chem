<?php

use dokuwiki\Extension\SyntaxPlugin;
use dokuwiki\plugin\chem\ChemicalFormatter;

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
        return ChemicalFormatter::formatHtml($raw);
    }

    public function getOdtChemFormat($raw)
    {
        return ChemicalFormatter::formatOdt($raw);
    }
}

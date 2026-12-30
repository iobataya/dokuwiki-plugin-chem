<?php

/**
 * Standalone contract tests for the chem syntax plugin.
 *
 * Run with: php _test/run_renderer_tests.php
 * Minimal test doubles record the DokuWiki Renderer API calls. This does
 * not exercise the real DokuWiki or ODT document implementation.
 */
namespace dokuwiki\Extension {
    abstract class SyntaxPlugin
    {
    }
}

namespace {
    if (PHP_SAPI !== 'cli') {
        http_response_code(404);
        exit;
    }

    define('DOKU_INC', __DIR__ . '/');
    define('DOKU_LEXER_ENTER', 1);
    define('DOKU_LEXER_UNMATCHED', 3);
    define('DOKU_LEXER_EXIT', 4);

    class Doku_Renderer
    {
        public array $calls = [];

        public function cdata($text): void
        {
            $this->calls[] = ['cdata', $text];
        }

        public function subscript_open(): void
        {
            $this->calls[] = ['subscript_open'];
        }

        public function subscript_close(): void
        {
            $this->calls[] = ['subscript_close'];
        }

        public function superscript_open(): void
        {
            $this->calls[] = ['superscript_open'];
        }

        public function superscript_close(): void
        {
            $this->calls[] = ['superscript_close'];
        }
    }

    error_reporting(E_ALL);
    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        throw new \ErrorException($message, 0, $severity, $file, $line);
    });

    require_once __DIR__ . '/../ChemicalFormatter.php';
    require_once __DIR__ . '/../syntax.php';

    $sulfateCalls = [
        ['cdata', 'SO'],
        ['subscript_open'],
        ['cdata', '4'],
        ['subscript_close'],
        ['superscript_open'],
        ['cdata', '2-'],
        ['superscript_close'],
    ];

    // [description, mode, lexer data, expected return, expected API calls]
    $cases = [
        [
            'XHTML shared renderer',
            'xhtml',
            [DOKU_LEXER_UNMATCHED, 'SO4|2-'],
            true,
            $sulfateCalls,
        ],
        [
            'ODT shared renderer',
            'odt',
            [DOKU_LEXER_UNMATCHED, 'SO4|2-'],
            true,
            $sulfateCalls,
        ],
        [
            'XHTML literal text uses cdata',
            'xhtml',
            [DOKU_LEXER_UNMATCHED, '<b> & Na'],
            true,
            [['cdata', '<b> & Na']],
        ],
        [
            'ODT literal text uses cdata',
            'odt',
            [DOKU_LEXER_UNMATCHED, '<b> & Na'],
            true,
            [['cdata', '<b> & Na']],
        ],
        ['unsupported mode', 'metadata', [DOKU_LEXER_UNMATCHED, 'H2O'], false, []],
        ['entry state', 'xhtml', [DOKU_LEXER_ENTER, ''], true, []],
        ['exit state', 'odt', [DOKU_LEXER_EXIT, ''], true, []],
    ];

    $failures = 0;
    foreach ($cases as [$description, $mode, $data, $expectedResult, $expectedCalls]) {
        try {
            $renderer = new Doku_Renderer();
            $plugin = new syntax_plugin_chem();
            $result = $plugin->render($mode, $renderer, $data);

            if ($result === $expectedResult && $renderer->calls === $expectedCalls) {
                echo "[PASS] $description", PHP_EOL;
                continue;
            }
            ++$failures;
            echo "[FAIL] $description", PHP_EOL;
            echo '  Expected: ', var_export([$expectedResult, $expectedCalls], true), PHP_EOL;
            echo '  Actual:   ', var_export([$result, $renderer->calls], true), PHP_EOL;
        } catch (\Throwable $error) {
            ++$failures;
            echo "[FAIL] $description: ", $error->getMessage(), PHP_EOL;
        }
    }

    $total = count($cases);
    $passed = $total - $failures;
    echo PHP_EOL, "$passed/$total passed; $failures failed.", PHP_EOL;
    exit($failures === 0 ? 0 : 1);
}

<?php

/**
 * Standalone regression tests for ChemicalFormatter.
 *
 * Run with: php _test/run_formatter_tests.php
 * No DokuWiki installation or third-party test framework is required.
 */
use dokuwiki\plugin\chem\ChemicalFormatter;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../ChemicalFormatter.php';

// [description, method, input, expected output]
$cases = [
    ['empty', 'formatHtml', '', ''],
    ['plain element', 'formatHtml', 'Na', 'Na'],
    ['water', 'formatHtml', 'H2O', 'H<sub>2</sub>O'],
    ['glucose', 'formatHtml', 'C6H12O6', 'C<sub>6</sub>H<sub>12</sub>O<sub>6</sub>'],
    ['parentheses', 'formatHtml', 'Ca(OH)2', 'Ca(OH)<sub>2</sub>'],
    ['brackets', 'formatHtml', '[Fe(CN)6]', '[Fe(CN)<sub>6</sub>]'],
    ['positive charge', 'formatHtml', 'Fe3+', 'Fe<sup>3+</sup>'],
    ['negative charge', 'formatHtml', 'Cl-', 'Cl<sup>-</sup>'],
    ['explicit ammonium charge', 'formatHtml', 'NH4|+', 'NH<sub>4</sub><sup>+</sup>'],
    ['explicit sulfate charge', 'formatHtml', 'SO4|2-', 'SO<sub>4</sub><sup>2-</sup>'],
    ['sign before magnitude', 'formatHtml', 'Fe+3', 'Fe<sup>+3</sup>'],
    ['isotope', 'formatHtml', '14^C', '<sup>14</sup>C'],
    ['explicit isotope delimiter', 'formatHtml', '|13^C', '<sup>13</sup>C'],
    ['zero oxidation state', 'formatHtml', 'Fe0', 'Fe<sup>0</sup>'],
    ['multiple ions', 'formatHtml', 'H+ + OH-', 'H<sup>+</sup> + OH<sup>-</sup>'],
    ['ambiguous legacy charge', 'formatHtml', 'NH4+', 'NH<sup>4+</sup>'],
    [
        'HTML array input',
        'formatHtml',
        ['H2O', 'Fe3+'],
        ['H<sub>2</sub>O', 'Fe<sup>3+</sup>'],
    ],
    [
        'ODT subscript',
        'formatOdt',
        'H2O',
        'H<text:span text:style-name="sub">2</text:span>O',
    ],
    [
        'ODT superscript',
        'formatOdt',
        'Fe3+',
        'Fe<text:span text:style-name="sup">3+</text:span>',
    ],
    [
        'ODT mixed notation',
        'formatOdt',
        'NH4|+',
        'NH<text:span text:style-name="sub">4</text:span>'
        . '<text:span text:style-name="sup">+</text:span>',
    ],
    ['ODT empty input', 'formatOdt', '', ''],
    [
        'ODT array input',
        'formatOdt',
        ['H2O', 'Cl-'],
        [
            'H<text:span text:style-name="sub">2</text:span>O',
            'Cl<text:span text:style-name="sup">-</text:span>',
        ],
    ],
];

// Treat PHP warnings and deprecation notices as test failures.
error_reporting(E_ALL);
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new \ErrorException($message, 0, $severity, $file, $line);
});

$failures = 0;

foreach ($cases as [$description, $method, $input, $expected]) {
    try {
        $actual = ChemicalFormatter::$method($input);

        if ($actual === $expected) {
            echo "[PASS] $description", PHP_EOL;
            continue;
        }

        ++$failures;
        echo "[FAIL] $description", PHP_EOL;
        echo '  Input:    ', var_export($input, true), PHP_EOL;
        echo '  Expected: ', var_export($expected, true), PHP_EOL;
        echo '  Actual:   ', var_export($actual, true), PHP_EOL;
    } catch (\Throwable $error) {
        ++$failures;
        echo "[FAIL] $description: ", $error->getMessage(), PHP_EOL;
    }
}

$total = count($cases);
$passed = $total - $failures;

echo PHP_EOL, "$passed/$total passed; $failures failed.", PHP_EOL;

exit($failures === 0 ? 0 : 1);

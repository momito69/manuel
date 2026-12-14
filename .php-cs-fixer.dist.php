<?php

declare(strict_types=1);

use PhpCsFixer\Finder;
use PhpCsFixer\Config;

$finder = new Finder()
    ->in(__DIR__)
    ->exclude(['var', 'config/secrets'])
    ->notPath([
        'config/bundles.php',
        'config/reference.php',
    ])
;

return new Config()
    // Remove once PHP CS Fixer supports PHP 8.6: https://github.com/PHP-CS-Fixer/PHP-CS-Fixer/issues/10002
    ->setUnsupportedPhpVersionAllowed(true)
    ->setRiskyAllowed(true)
    ->setRules([
        '@Symfony' => true,
        '@Symfony:risky' => true,
        'declare_strict_types' => true,
    ])
    ->setFinder($finder)
;

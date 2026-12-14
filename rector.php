<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Concat\DirnameDirConcatStringToDirectStringPathRector;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/bin',
        __DIR__.'/config',
        __DIR__.'/public',
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withRootFiles()
    ->withSkip([
        __DIR__.'/config/bundles.php',
        __DIR__.'/config/reference.php',
        __DIR__.'/config/secrets',
        // Keeps dirname(__DIR__) in the files written by the Flex recipes, so that recipes:update applies cleanly.
        DirnameDirConcatStringToDirectStringPathRector::class,
    ])
    ->withCache(__DIR__.'/var/cache/rector')
    ->withImportNames(importShortClasses: false)
    ->withPhpSets()
    ->withComposerBased(doctrine: true, phpunit: true, symfony: true)
    ->withPreparedSets(deadCode: true, codeQuality: true, typeDeclarations: true, phpunitCodeQuality: true, symfonyCodeQuality: true)
;

<?php

declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__.'/Controller',
        __DIR__.'/Model',
        __DIR__.'/Repository',
        __DIR__.'/Security',
        __DIR__.'/Service',
        __DIR__.'/Support',
        __DIR__.'/Command',
        __DIR__.'/Form',
        __DIR__.'/Integration',
        __DIR__.'/tests',
        __DIR__.'/migrations',
        __DIR__.'/config',
    ])
    ->append([new SplFileInfo(__DIR__.'/Kernel.php')])
    ->exclude(['var', 'vendor'])
    ->notName('reference.php')
    ->name('*.php');

return (new PhpCsFixer\Config())
    ->setRules([
        '@PSR12' => true,
        '@PhpCsFixer' => true,
        'declare_strict_types' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'no_unused_imports' => true,
    ])
    ->setRiskyAllowed(true)
    ->setFinder($finder);
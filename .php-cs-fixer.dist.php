<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = Finder::create()
    ->in([
        __DIR__ . '/config',
        __DIR__ . '/migrations',
        __DIR__ . '/public',
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->append([__FILE__, __DIR__ . '/bin/console']);

return (new Config())
    ->setRiskyAllowed(true)
    ->setRules([
        // Base coding style (PHP-FIG "PER Coding Style")
        '@PER-CS' => true,

        // Every PHP file must start with declare(strict_types=1)
        'declare_strict_types' => true,

        // Imports
        'no_unused_imports' => true,
        'ordered_imports' => ['imports_order' => ['class', 'function', 'const']],

        // General
        'single_quote' => true,
        'no_empty_phpdoc' => true,
        'no_superfluous_phpdoc_tags' => ['allow_mixed' => true],

        // Tests: snake_case names, #[Test] attributes, self::assert*()
        'php_unit_method_casing' => ['case' => 'snake_case'],
        'php_unit_attributes' => true,
        'php_unit_test_case_static_method_calls' => ['call_type' => 'self'],
    ])
    ->setFinder($finder);

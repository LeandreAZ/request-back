<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__)
    ->exclude('var')
    ->notPath([
        'config/bundles.php',
        'config/reference.php',
    ])
;

return (new PhpCsFixer\Config())
    ->setParallelConfig(new PhpCsFixer\Runner\Parallel\ParallelConfig(4))
    ->setRules([
        '@Symfony' => true,
        'new_expression_parentheses' => ['use_parentheses' => false],
    ])
    ->setFinder($finder)
    ;

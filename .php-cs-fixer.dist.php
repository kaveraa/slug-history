<?php

declare(strict_types=1);

return (new PhpCsFixer\Config())
    ->setUnsupportedPhpVersionAllowed(true)
    ->setRules([
        '@PER-CS' => true,
        // The house style keeps `fn ()` and an empty body on two lines.
        'function_declaration' => ['closure_fn_spacing' => 'one'],
        'single_line_empty_body' => false,
    ])
    ->setFinder(PhpCsFixer\Finder::create()->in([__DIR__ . '/src', __DIR__ . '/tests', __DIR__ . '/config', __DIR__ . '/database']));

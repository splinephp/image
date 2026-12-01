<?php

return [
    'includes' => [
        __DIR__.'/vendor/phpstan/phpstan-phpunit/extension.neon',
    ],
    'parameters' => [
        'level' => 8,
        'paths' => [__DIR__.'/src', __DIR__.'/tests'],
        'excludePaths' => [
            'analyseAndScan' => [
                __DIR__.'/vendor/*',
                __DIR__.'/tests/Unit/fixtures/*',
            ],
        ],
        'ignoreErrors' => [
            // phpstan-phpunit flags an assertInstanceOf() whose subject is already
            // of that type as redundant. In the suite these are deliberate: they
            // document the contract a factory or accessor is expected to honour,
            // so a later signature change surfaces as a failing assertion rather
            // than a silently weakened test.
            ['identifier' => 'method.alreadyNarrowedType', 'path' => __DIR__.'/tests/*', 'reportUnmatched' => false],
        ],
    ],
];

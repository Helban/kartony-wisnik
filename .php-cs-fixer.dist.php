<?php

declare(strict_types=1);

$config = new PrestaShop\CodingStandards\CsFixer\Config();
$config->setFinder(
    PhpCsFixer\Finder::create()
        ->in([__DIR__ . '/modules', __DIR__ . '/tests', __DIR__ . '/content'])
        ->exclude(['vendor', 'browser'])
        ->append([__FILE__])
);

return $config;

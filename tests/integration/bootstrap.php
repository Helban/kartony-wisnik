<?php

/** These tests need the shop: they run inside its container, from /repo. */

declare(strict_types=1);

chdir('/var/www/html');
require '/var/www/html/config/config.inc.php';
require __DIR__ . '/../../vendor/autoload.php';

// PHPUnit includes this file from a method, and PrestaShop looks for a global kernel.
$GLOBALS['kernel'] = $kernel = new AdminKernel('prod', false);
$kernel->boot();
$context = Context::getContext();
$context->employee = new Employee(1);
$context->currency = Currency::getDefaultCurrency();

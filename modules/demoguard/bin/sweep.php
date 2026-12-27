<?php

/**
 * The hourly round of a demo shop, for the cron of the server: finishes payments, deletes day-old data, fills the shelves.
 *
 *     php modules/demoguard/bin/sweep.php
 */

declare(strict_types=1);

use KartonyWisnik\DemoGuard\Limits;
use KartonyWisnik\DemoGuard\Sweeper;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__, 3) . '/config/config.inc.php';
if (!isset($kernel)) {
    // PrestaShop 8 has one kernel, 9 has one for each application.
    /** @var class-string<AppKernel> $kernelClass */
    $kernelClass = class_exists(AdminKernel::class) ? AdminKernel::class : 'AppKernel';
    $kernel = new $kernelClass('prod', false);
    $kernel->boot();
}
Context::getContext()->employee = new Employee(1);
require_once dirname(__DIR__) . '/vendor/autoload.php';

const PIECES_ON_A_SHELF = 5000;

Hook::exec('actionDemoShopSweep');
$sweeper = new Sweeper();
$deleted = $sweeper->sweep();
$sweeper->restock(PIECES_ON_A_SHELF);
(new Limits())->forgetOld();

printf("%s deleted: %d customers, %d orders, %d carts\n", date('Y-m-d H:i'), $deleted['customers'], $deleted['orders'], $deleted['carts']);

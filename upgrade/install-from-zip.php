<?php

/** Installs every package of dist/ the way the panel does after an upload. */

declare(strict_types=1);

use PrestaShop\PrestaShop\Core\Addon\Module\ModuleManagerBuilder;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require getcwd() . '/config/config.inc.php';
$kernelClass = class_exists(AdminKernel::class) ? AdminKernel::class : 'AppKernel'; // the one of 8.2
$kernel = new $kernelClass('prod', false);
$kernel->boot();
$context = Context::getContext();
$context->employee = new Employee(1);
$context->language = new Language((int) Configuration::get('PS_LANG_DEFAULT'));

$manager = ModuleManagerBuilder::getInstance()->build();
foreach (glob('/repo/dist/*.zip') ?: [] as $package) {
    $name = basename($package, '.zip');
    $copy = sys_get_temp_dir() . '/' . basename($package);
    copy($package, $copy);
    try {
        $outcome = $manager->install($name, $copy) ? 'installed' : 'REFUSED: ' . $manager->getError($name);
    } catch (Throwable $error) {
        $outcome = 'FAILED: ' . $error::class . ': ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine();
    }
    echo _PS_VERSION_, ' ', $name, ' ', $outcome, "\n";
}

// The panel does this after every installation.
Tools::clearAllCache();
Tools::clearSf2Cache();

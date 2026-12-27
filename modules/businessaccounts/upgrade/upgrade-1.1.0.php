<?php

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/** The column was named after the Polish number, and the module now takes British ones as well. */
function upgrade_module_1_1_0(BusinessAccounts $module): bool
{
    $table = _DB_PREFIX_ . 'businessaccounts_application';
    if (Db::getInstance()->executeS("SHOW COLUMNS FROM `$table` LIKE 'tax_number'")) {
        return true;
    }

    return Db::getInstance()->execute(
        "ALTER TABLE `$table` CHANGE `nip` `tax_number` VARCHAR(15) NOT NULL, DROP KEY `nip`, ADD KEY `tax_number` (`tax_number`)"
    );
}

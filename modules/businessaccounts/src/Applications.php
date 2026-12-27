<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

/** Requests for a company account, one per customer. Approval puts the customer into the company group. */
final class Applications
{
    public const TABLE = 'businessaccounts_application';

    public static function createTable(): bool
    {
        return \Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_application` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_customer` INT UNSIGNED NOT NULL,
                `tax_number` VARCHAR(15) NOT NULL,
                `company` VARCHAR(255) NOT NULL,
                `status` VARCHAR(10) NOT NULL,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_application`),
                UNIQUE KEY `customer` (`id_customer`),
                KEY `tax_number` (`tax_number`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    public static function dropTable(): bool
    {
        return \Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    /** A customer who was turned down may ask again, one already approved keeps the approval. */
    public function submit(\Customer $customer, TaxNumber $number, string $company): void
    {
        if ($this->statusOf((int) $customer->id) === ApplicationStatus::Approved) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->forget((int) $customer->id);
        \Db::getInstance()->insert(self::TABLE, [
            'id_customer' => (int) $customer->id,
            'tax_number' => pSQL($number->digits()),
            'company' => pSQL($company),
            'status' => ApplicationStatus::Waiting->value,
            'date_add' => $now,
            'date_upd' => $now,
        ]);
    }

    public function decide(int $applicationId, ApplicationStatus $decision): void
    {
        $application = $this->row('id_application = ' . $applicationId);
        if (!$application) {
            throw new \OutOfBoundsException("No application number $applicationId");
        }
        $customer = new \Customer((int) $application['id_customer']);
        if (!\Validate::isLoadedObject($customer)) {
            throw new \OutOfBoundsException("The customer of the application number $applicationId is gone");
        }

        if ($decision === ApplicationStatus::Approved) {
            CompanyGroup::add($customer);
        } else {
            CompanyGroup::remove($customer);
        }
        \Db::getInstance()->update(
            self::TABLE,
            ['status' => $decision->value, 'date_upd' => date('Y-m-d H:i:s')],
            'id_application = ' . $applicationId,
        );
    }

    /** @return array{id_application: string, id_customer: string, tax_number: string, company: string, status: string}|null */
    public function ofCustomer(int $customerId): ?array
    {
        return $customerId ? $this->row('id_customer = ' . $customerId) : null;
    }

    public function statusOf(int $customerId): ?ApplicationStatus
    {
        $application = $this->ofCustomer($customerId);

        return $application ? ApplicationStatus::from($application['status']) : null;
    }

    public function forget(int $customerId): void
    {
        \Db::getInstance()->delete(self::TABLE, 'id_customer = ' . $customerId);
    }

    /** @return array{id_application: string, id_customer: string, tax_number: string, company: string, status: string}|null */
    private function row(string $where): ?array
    {
        $query = (new \DbQuery())->select('id_application, id_customer, tax_number, company, status')->from(self::TABLE)->where($where);

        return \Db::getInstance()->getRow($query) ?: null;
    }
}

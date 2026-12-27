<?php

declare(strict_types=1);

namespace KartonyWisnik\DemoGuard;

use KartonyWisnik\BusinessAccounts\Applications;
use KartonyWisnik\BusinessAccounts\ApplicationStatus;
use KartonyWisnik\BusinessAccounts\TaxSystem;
use PrestaShop\PrestaShop\Core\Crypto\Hashing;

/**
 * An approved company account made on the spot. Everybody gets one of their own: a shared one would show the cart and the
 * orders of one visitor to another.
 */
final class DemoCompany
{
    public static function isPossible(): bool
    {
        return \Module::isEnabled('businessaccounts') && class_exists(Applications::class);
    }

    public function open(\Context $context): void
    {
        $visitor = MadeUpVisitor::ofShop();
        $company = $visitor['company'];
        $customer = new \Customer();
        $customer->firstname = $visitor['person']['firstname'];
        $customer->lastname = $visitor['person']['lastname'];
        $customer->company = $company['name'];
        $customer->email = $company['mailbox'] . '-' . bin2hex(random_bytes(6)) . '@example.com';
        $customer->passwd = (new Hashing())->hash(bin2hex(random_bytes(16)));
        $customer->add();
        $this->addAddress($customer, $visitor);

        $number = TaxSystem::ofShop()->read($company['tax_number']) ?? throw new \LogicException('The tax number of the demo company is wrong');
        $applications = new Applications();
        $applications->submit($customer, $number, $company['name']);
        $application = $applications->ofCustomer((int) $customer->id) ?? throw new \LogicException('The application was not saved');
        $applications->decide((int) $application['id_application'], ApplicationStatus::Approved);

        $context->updateCustomer(new \Customer((int) $customer->id));
    }

    /** @param array{person: array<string, string>, company: array{name: string, tax_number: string, address_name: string}} $visitor */
    private function addAddress(\Customer $customer, array $visitor): void
    {
        $address = new \Address();
        $address->id_customer = (int) $customer->id;
        $address->id_country = (int) \Configuration::get('PS_COUNTRY_DEFAULT');
        $address->alias = $visitor['company']['address_name'];
        $address->company = $visitor['company']['name'];
        $address->vat_number = $visitor['company']['tax_number'];
        foreach ($visitor['person'] as $field => $detail) {
            $address->$field = $detail;
        }
        $address->add();
    }
}

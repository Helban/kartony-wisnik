<?php

declare(strict_types=1);

namespace KartonyWisnik\DemoGuard;

use KartonyWisnik\BusinessAccounts\Applications;
use KartonyWisnik\BusinessAccounts\ApplicationStatus;
use KartonyWisnik\BusinessAccounts\Nip;
use PrestaShop\PrestaShop\Core\Crypto\Hashing;

/**
 * An approved company account made on the spot. Everybody gets one of their own: a shared one would show the cart and the
 * orders of one visitor to another.
 */
final class DemoCompany
{
    private const NIP = '1234563218';
    private const COMPANY = 'Firma Pokazowa sp. z o.o.';

    public static function isPossible(): bool
    {
        return \Module::isEnabled('businessaccounts') && class_exists(Applications::class);
    }

    public function open(\Context $context): void
    {
        $customer = new \Customer();
        $customer->firstname = 'Anna';
        $customer->lastname = 'Pokazowa';
        $customer->company = self::COMPANY;
        $customer->email = 'firma-' . bin2hex(random_bytes(6)) . '@example.com';
        $customer->passwd = (new Hashing())->hash(bin2hex(random_bytes(16)));
        $customer->add();
        $this->addAddress($customer);

        $nip = Nip::fromText(self::NIP) ?? throw new \LogicException('The tax number of the demo company is wrong');
        $applications = new Applications();
        $applications->submit($customer, $nip, self::COMPANY);
        $application = $applications->ofCustomer((int) $customer->id) ?? throw new \LogicException('The application was not saved');
        $applications->decide((int) $application['id_application'], ApplicationStatus::Approved);

        $context->updateCustomer(new \Customer((int) $customer->id));
    }

    private function addAddress(\Customer $customer): void
    {
        $address = new \Address();
        $address->id_customer = (int) $customer->id;
        $address->id_country = (int) \Configuration::get('PS_COUNTRY_DEFAULT');
        $address->alias = 'Firma';
        $address->firstname = $customer->firstname;
        $address->lastname = $customer->lastname;
        $address->company = self::COMPANY;
        $address->vat_number = self::NIP;
        $address->address1 = 'ul. Zmyślona 12';
        $address->postcode = '00-001';
        $address->city = 'Warszawa';
        $address->phone = '500100200';
        $address->add();
    }
}

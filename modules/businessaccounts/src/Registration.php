<?php

declare(strict_types=1);

namespace KartonyWisnik\BusinessAccounts;

use PrestaShop\PrestaShop\Core\Crypto\Hashing;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Reads and checks the form of a company account. A visitor gets a customer account at the same time. */
final class Registration
{
    private const FIELDS = ['company', 'tax_number', 'firstname', 'lastname', 'email'];

    /** The length of these columns in PrestaShop. */
    private const LONGEST_TEXT = 255;

    private readonly TranslatorInterface $translator;

    /** @var array<string, string> */
    public readonly array $entered;
    /** @var array<string, string> */
    private array $errors = [];

    public function __construct(private readonly \Context $context)
    {
        $this->translator = $context->getTranslator();
        $entered = [];
        foreach (self::FIELDS as $field) {
            $entered[$field] = mb_substr(trim((string) \Tools::getValue($field)), 0, self::LONGEST_TEXT);
        }
        $this->entered = $entered;
    }

    /** @return array<string, string> errors by field, empty when the application was sent */
    public function submit(): array
    {
        $system = TaxSystem::ofShop();
        $number = $system->read($this->entered['tax_number']);
        if (!$number) {
            $this->errors['tax_number'] = match ($system) {
                TaxSystem::Poland => $this->translator->trans('This number is not right. Check the digits, a NIP has ten of them.', [], 'Modules.Businessaccounts.Shop'),
                TaxSystem::Britain => $this->translator->trans('This VAT number is not right. Check the digits, there are nine of them.', [], 'Modules.Businessaccounts.Shop'),
                TaxSystem::Elsewhere => $this->translator->trans('Enter the tax number of your company.', [], 'Modules.Businessaccounts.Shop'),
            };
        }
        if ($this->entered['company'] === '' || !\Validate::isGenericName($this->entered['company'])) {
            $this->errors['company'] = $this->translator->trans('Enter your company name.', [], 'Modules.Businessaccounts.Shop');
        }
        $customer = $this->context->customer->isLogged() ? $this->context->customer : $this->newCustomer();
        if (!$number || $this->errors || !$customer) {
            return $this->errors;
        }

        (new Applications())->submit($customer, $number, $this->entered['company']);

        return [];
    }

    private function newCustomer(): ?\Customer
    {
        $password = (string) \Tools::getValue('password');
        $this->checkPerson();
        if (!\Validate::isAcceptablePasswordLength($password) || !\Validate::isAcceptablePasswordScore($password)) {
            $this->errors['password'] = $this->translator->trans('This password is too easy to guess. Use at least 8 characters, for example three unrelated words.', [], 'Modules.Businessaccounts.Shop');
        }
        if ($this->errors) {
            return null;
        }

        $customer = new \Customer();
        $customer->firstname = $this->entered['firstname'];
        $customer->lastname = $this->entered['lastname'];
        $customer->email = $this->entered['email'];
        $customer->company = $this->entered['company'];
        $persister = new \CustomerPersister($this->context, new Hashing(), $this->translator, true);
        if (!$persister->save($customer, $password)) {
            $this->errors['email'] = implode(' ', array_merge([], ...array_values($persister->getErrors())));

            return null;
        }

        return $customer;
    }

    private function checkPerson(): void
    {
        foreach (['firstname', 'lastname', 'email'] as $field) {
            if ($this->entered[$field] === '') {
                $this->errors[$field] = $this->translator->trans('Fill in this field.', [], 'Modules.Businessaccounts.Shop');
            } elseif ($field !== 'email' && !\Validate::isCustomerName($this->entered[$field])) {
                $this->errors[$field] = $this->translator->trans('Use only letters in a name.', [], 'Modules.Businessaccounts.Shop');
            }
        }
        if (isset($this->errors['email'])) {
            return;
        }
        if (!\Validate::isEmail($this->entered['email'])) {
            $this->errors['email'] = $this->translator->trans('This doesn\'t look like an email address.', [], 'Modules.Businessaccounts.Shop');
        } elseif (\Customer::customerExists($this->entered['email'], false, true)) {
            $this->errors['email'] = $this->translator->trans('There is already an account with this email. Sign in, then apply for a trade account.', [], 'Modules.Businessaccounts.Shop');
        }
    }
}

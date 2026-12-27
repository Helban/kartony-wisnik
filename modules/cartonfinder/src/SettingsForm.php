<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

use Symfony\Contracts\Translation\TranslatorInterface;

/** The page of the module in the panel. */
final class SettingsForm
{
    public const SUBMIT = 'submitCartonfinder';
    public const HELP_ADDRESS = 'CARTONFINDER_HELP_ADDRESS';
    public const INCHES = 'CARTONFINDER_INCHES';

    private readonly TranslatorInterface $translator;

    public function __construct(private readonly \Module $module, private readonly \Context $context)
    {
        $this->translator = $context->getTranslator();
    }

    /** @return list<string> what is wrong; nothing is saved unless the list is empty */
    public function save(): array
    {
        $errors = [];
        $extras = [];
        $helpAddress = trim((string) \Tools::getValue(self::HELP_ADDRESS));
        if ($helpAddress !== '' && !preg_match('#^(/(?!/)|https?://)#', $helpAddress)) {
            $errors[] = $this->translator->trans('The address of the page about measuring starts with "/" or "https://".', [], 'Modules.Cartonfinder.Admin');
        }
        foreach (ExtraProduct::cases() as $extra) {
            $reference = trim((string) \Tools::getValue($extra->productSetting()));
            $holds = (float) strtr((string) \Tools::getValue($extra->contentSetting()), ',', '.');
            $productId = $reference === '' ? 0 : (int) \Product::getIdByReference($reference);
            if ($reference !== '' && !$productId) {
                $errors[] = $this->translator->trans('There is no product with the reference %reference%.', ['%reference%' => $reference], 'Modules.Cartonfinder.Admin');
            }
            if ($productId && $holds <= 0) {
                $errors[] = $this->translator->trans('Say how much one piece of %reference% holds.', ['%reference%' => $reference], 'Modules.Cartonfinder.Admin');
            }
            $extras[] = [$extra, $productId, $holds];
        }
        if ($errors) {
            return $errors;
        }

        foreach ($extras as [$extra, $productId, $holds]) {
            $extra->save($productId, $holds);
        }
        \Configuration::updateValue(self::HELP_ADDRESS, $helpAddress);
        \Configuration::updateValue(self::INCHES, (int) \Tools::getValue(self::INCHES));
        foreach ([CartonFeatures::INSIDE, CartonFeatures::OUTSIDE, CartonFeatures::LOCKER] as $setting) {
            \Configuration::updateValue($setting, (int) \Tools::getValue($setting));
        }

        return [];
    }

    public function render(): string
    {
        $form = new \HelperForm();
        $form->module = $this->module;
        $form->name_controller = $this->module->name;
        $form->token = \Tools::getAdminTokenLite('AdminModules');
        $form->currentIndex = \AdminController::$currentIndex . '&configure=' . $this->module->name;
        $form->default_form_language = (int) $this->context->language->id;
        $form->submit_action = self::SUBMIT;
        $form->fields_value = $this->values();

        return $form->generateForm([['form' => [
            'legend' => ['title' => $this->translator->trans('Settings', [], 'Modules.Cartonfinder.Admin')],
            'input' => [
                $this->featureField(CartonFeatures::INSIDE, $this->translator->trans('Inside size', [], 'Modules.Cartonfinder.Admin'), $this->translator->trans('For example "30 × 20 × 15 cm". Products with both sizes filled in are cartons.', [], 'Modules.Cartonfinder.Admin')),
                $this->featureField(CartonFeatures::OUTSIDE, $this->translator->trans('Outside size', [], 'Modules.Cartonfinder.Admin'), $this->translator->trans('The parcel locker is chosen by this one.', [], 'Modules.Cartonfinder.Admin')),
                $this->featureField(CartonFeatures::LOCKER, $this->translator->trans('Smallest parcel locker', [], 'Modules.Cartonfinder.Admin'), $this->translator->trans('The module fills it in whenever a carton is saved.', [], 'Modules.Cartonfinder.Admin')),
                $this->textField(ExtraProduct::Tape->productSetting(), $this->translator->trans('Tape offered with cartons', [], 'Modules.Cartonfinder.Admin'), $this->translator->trans('Reference of the product. Leave empty to offer none.', [], 'Modules.Cartonfinder.Admin')),
                $this->textField(ExtraProduct::Tape->contentSetting(), $this->translator->trans('Metres on a roll', [], 'Modules.Cartonfinder.Admin'), ''),
                $this->textField(ExtraProduct::Filler->productSetting(), $this->translator->trans('Filling offered with cartons', [], 'Modules.Cartonfinder.Admin'), $this->translator->trans('Reference of the product. Leave empty to offer none.', [], 'Modules.Cartonfinder.Admin')),
                $this->textField(ExtraProduct::Filler->contentSetting(), $this->translator->trans('Litres in a bag', [], 'Modules.Cartonfinder.Admin'), ''),
                $this->textField(self::HELP_ADDRESS, $this->translator->trans('Page about measuring', [], 'Modules.Cartonfinder.Admin'), $this->translator->trans('Address of the page linked under the three sides. Leave empty for no link.', [], 'Modules.Cartonfinder.Admin')),
                $this->switchField(self::INCHES, $this->translator->trans('Visitors may switch to inches', [], 'Modules.Cartonfinder.Admin')),
            ],
            'submit' => ['title' => $this->translator->trans('Save', [], 'Modules.Cartonfinder.Admin')],
        ]]]);
    }

    /** @return array<string, string|int> */
    private function values(): array
    {
        $values = [
            self::HELP_ADDRESS => (string) \Tools::getValue(self::HELP_ADDRESS, \Configuration::get(self::HELP_ADDRESS)),
            self::INCHES => (int) \Tools::getValue(self::INCHES, \Configuration::get(self::INCHES)),
        ];
        foreach ([CartonFeatures::INSIDE, CartonFeatures::OUTSIDE, CartonFeatures::LOCKER] as $setting) {
            $values[$setting] = (int) \Tools::getValue($setting, \Configuration::get($setting));
        }
        foreach (ExtraProduct::cases() as $extra) {
            $product = new \Product((int) \Configuration::get($extra->productSetting()));
            $values[$extra->productSetting()] = (string) \Tools::getValue($extra->productSetting(), $product->reference);
            $values[$extra->contentSetting()] = (string) \Tools::getValue($extra->contentSetting(), \Configuration::get($extra->contentSetting()));
        }

        return $values;
    }

    /** @return array<string, mixed> */
    private function featureField(string $name, string $label, string $hint): array
    {
        return [
            'type' => 'select',
            'name' => $name,
            'label' => $label,
            'desc' => $hint,
            'options' => ['query' => \Feature::getFeatures((int) $this->context->language->id), 'id' => 'id_feature', 'name' => 'name'],
        ];
    }

    /** @return array<string, mixed> */
    private function switchField(string $name, string $label): array
    {
        return [
            'type' => 'switch',
            'name' => $name,
            'label' => $label,
            'is_bool' => true,
            'values' => [
                ['id' => $name . '_on', 'value' => 1, 'label' => $this->translator->trans('Yes', [], 'Admin.Global')],
                ['id' => $name . '_off', 'value' => 0, 'label' => $this->translator->trans('No', [], 'Admin.Global')],
            ],
        ];
    }

    /** @return array<string, string> */
    private function textField(string $name, string $label, string $hint): array
    {
        return ['type' => 'text', 'name' => $name, 'label' => $label, 'desc' => $hint, 'class' => 'fixed-width-lg'];
    }
}

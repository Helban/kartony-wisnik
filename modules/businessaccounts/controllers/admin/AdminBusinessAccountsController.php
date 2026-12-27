<?php

declare(strict_types=1);

use KartonyWisnik\BusinessAccounts\Applications;
use KartonyWisnik\BusinessAccounts\ApplicationStatus;
use KartonyWisnik\BusinessAccounts\TaxSystem;

/** The list of applications in the panel, with approval and refusal. */
class AdminBusinessAccountsController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = Applications::TABLE;
        $this->identifier = 'id_application';
        $this->list_no_link = true;
        $this->_defaultOrderBy = 'date_add';
        $this->_defaultOrderWay = 'DESC';

        parent::__construct();

        $this->_select = 'CONCAT(c.firstname, " ", c.lastname) AS person, c.email';
        $this->_join = 'INNER JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = a.id_customer';
        $this->fields_list = [
            'date_add' => ['title' => $this->trans('Sent', [], 'Modules.Businessaccounts.Admin'), 'type' => 'datetime', 'filter_key' => 'a!date_add'],
            'company' => ['title' => $this->trans('Company', [], 'Modules.Businessaccounts.Admin'), 'filter_key' => 'a!company'],
            'tax_number' => ['title' => $this->trans('Tax number', [], 'Modules.Businessaccounts.Admin'), 'callback' => 'formatTaxNumber'],
            'person' => ['title' => $this->trans('Customer', [], 'Modules.Businessaccounts.Admin'), 'havingFilter' => true],
            'email' => ['title' => $this->trans('E-mail', [], 'Modules.Businessaccounts.Admin'), 'filter_key' => 'c!email'],
            'status' => [
                'title' => $this->trans('Status', [], 'Modules.Businessaccounts.Admin'),
                'type' => 'select',
                'list' => $this->statusNames(),
                'filter_key' => 'a!status',
                'callback' => 'nameStatus',
            ],
        ];
        $this->addRowAction('approve');
        $this->addRowAction('reject');
    }

    public function initToolbar(): void
    {
        parent::initToolbar();
        // Applications come from the shop, nobody adds them here.
        unset($this->toolbar_btn['new']);
    }

    public function postProcess(): bool
    {
        foreach (['approve' => ApplicationStatus::Approved, 'reject' => ApplicationStatus::Rejected] as $action => $decision) {
            if (Tools::isSubmit($action . Applications::TABLE)) {
                return $this->decide((int) Tools::getValue($this->identifier), $decision);
            }
        }

        return (bool) parent::postProcess();
    }

    /**
     * An application cannot be decided the way it already is.
     *
     * @param int $id_lang
     * @param string|null $order_by
     * @param string|null $order_way
     * @param int $start
     * @param int|null $limit
     * @param int|bool $id_lang_shop
     */
    public function getList($id_lang, $order_by = null, $order_way = null, $start = 0, $limit = null, $id_lang_shop = false): void
    {
        parent::getList($id_lang, $order_by, $order_way, $start, $limit, $id_lang_shop);
        foreach (['approve' => ApplicationStatus::Approved, 'reject' => ApplicationStatus::Rejected] as $action => $status) {
            $decided = array_filter($this->_list ?: [], static fn (array $row): bool => $row['status'] === $status->value);
            $this->list_skip_actions[$action] = array_column($decided, $this->identifier);
        }
    }

    public function formatTaxNumber(string $digits): string
    {
        return TaxSystem::ofShop()->read($digits)?->formatted() ?? $digits;
    }

    public function nameStatus(string $status): string
    {
        return $this->statusNames()[$status] ?? $status;
    }

    public function displayApproveLink(?string $token, string $id): string
    {
        return $this->actionLink('approve', 'icon-check', $id, $this->trans('Approve', [], 'Modules.Businessaccounts.Admin'));
    }

    public function displayRejectLink(?string $token, string $id): string
    {
        return $this->actionLink('reject', 'icon-remove', $id, $this->trans('Refuse', [], 'Modules.Businessaccounts.Admin'));
    }

    private function decide(int $applicationId, ApplicationStatus $decision): bool
    {
        if (!$this->access('edit')) {
            $this->errors[] = $this->trans('You do not have permission to edit this.', [], 'Admin.Notifications.Error');

            return false;
        }
        try {
            (new Applications())->decide($applicationId, $decision);
        } catch (OutOfBoundsException $exception) {
            $this->errors[] = $exception->getMessage();

            return false;
        }
        $this->confirmations[] = $decision === ApplicationStatus::Approved
            ? $this->trans('Approved. The customer sees net prices from the next page on.', [], 'Modules.Businessaccounts.Admin')
            : $this->trans('Refused. The customer keeps an ordinary account.', [], 'Modules.Businessaccounts.Admin');

        return true;
    }

    private function actionLink(string $action, string $icon, string $id, string $label): string
    {
        $this->context->smarty->assign([
            'href' => self::$currentIndex . '&' . http_build_query([$this->identifier => $id, $action . Applications::TABLE => 1, 'token' => $this->token]),
            'action' => $action,
            'icon' => $icon,
            'label' => $label,
        ]);

        return $this->context->smarty->fetch(_PS_MODULE_DIR_ . 'businessaccounts/views/templates/admin/action.tpl');
    }

    /** @return array<string, string> */
    private function statusNames(): array
    {
        return [
            ApplicationStatus::Waiting->value => $this->trans('waiting', [], 'Modules.Businessaccounts.Admin'),
            ApplicationStatus::Approved->value => $this->trans('approved', [], 'Modules.Businessaccounts.Admin'),
            ApplicationStatus::Rejected->value => $this->trans('refused', [], 'Modules.Businessaccounts.Admin'),
        ];
    }
}

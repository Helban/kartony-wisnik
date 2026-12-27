<?php

declare(strict_types=1);

use KartonyWisnik\BusinessAccounts\ApplicationStatus;
use KartonyWisnik\BusinessAccounts\OrderList;
use KartonyWisnik\BusinessAccounts\OrderProblem;
use KartonyWisnik\BusinessAccounts\QuickOrder;

/** @property BusinessAccounts $module */
class BusinessaccountsOrderModuleFrontController extends ModuleFrontController
{
    private const LARGEST_FILE_BYTES = 200 * 1024;
    private const LARGEST_TEXT_BYTES = 200 * 1024;
    private const EXAMPLE_ROWS = 4;

    private string $entered = '';
    private ?OrderList $list = null;
    /** @var list<string> */
    private array $leftOut = [];

    public function postProcess(): void
    {
        if ($this->module->customerStatus() !== ApplicationStatus::Approved) {
            return;
        }
        if (Tools::isSubmit('example')) {
            $this->entered = $this->exampleList();

            return;
        }
        if (!Tools::isSubmit('submitCheck') && !Tools::isSubmit('submitAdd')) {
            return;
        }
        if (!$this->isTokenValid()) {
            $this->errors[] = $this->trans('This form was open for too long. Please send it again.', [], 'Modules.Businessaccounts.Shop');

            return;
        }
        $this->entered = $this->uploadedList() ?? substr((string) Tools::getValue('list'), 0, self::LARGEST_TEXT_BYTES);
        $this->list = OrderList::fromText($this->entered);
        if (!Tools::isSubmit('submitAdd')) {
            return;
        }
        $this->leftOut = (new QuickOrder($this->context))->addToCart($this->list->quantities);
        if (!$this->leftOut) {
            Tools::redirect($this->context->link->getPageLink('cart', null, null, ['action' => 'show']));
        }
        // What went in is in the cart now: only the refused rows stay on the list.
        $this->list = OrderList::fromText(implode("\n", array_map(
            fn (string $reference): string => $reference . ';' . $this->list->quantities[$reference],
            $this->leftOut,
        )));
    }

    public function initContent(): void
    {
        parent::initContent();
        $this->module->assignLinks();
        $rows = $this->list ? (new QuickOrder($this->context))->match($this->list->quantities) : [];
        $good = array_filter($rows, static fn (array $row): bool => $row['problem'] === null);
        $this->context->smarty->assign([
            'entered' => $this->entered,
            'is_checked' => $this->list !== null,
            'is_cut' => (bool) $this->list?->isCut,
            'most_rows' => OrderList::MOST_ROWS,
            'left_out' => $this->leftOut,
            'unreadable' => $this->list->unreadable ?? [],
            'rows' => array_map($this->presentRow(...), $rows),
            'good_rows' => count($good),
            'total' => $this->money(array_sum(array_map(static fn (array $row): float => round($row['product']['price'] * $row['quantity'], 2), $good))),
            'order_placeholder' => implode('', $this->references('p.id_product', 1)) . '; 100',
            'order_example_url' => $this->context->link->getModuleLink('businessaccounts', 'order', ['example' => 1]),
        ]);
        $this->setTemplate('module:businessaccounts/views/templates/front/order.tpl');
    }

    /** @return array<string, mixed> */
    public function getTemplateVarPage(): array
    {
        $page = parent::getTemplateVarPage();
        $page['meta']['title'] = $this->trans('Order from a list', [], 'Modules.Businessaccounts.Shop');
        $page['meta']['robots'] = 'noindex';

        return $page;
    }

    /** @return array<string, mixed> */
    public function getBreadcrumbLinks(): array
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = [
            'title' => $this->trans('Order from a list', [], 'Modules.Businessaccounts.Shop'),
            'url' => $this->context->link->getModuleLink('businessaccounts', 'order'),
        ];

        return $breadcrumb;
    }

    /**
     * @param array{reference: string, quantity: int, problem: ?OrderProblem, product: ?array{name: string, url: string, price: float, in_stock: int}} $row
     *
     * @return array<string, mixed>
     */
    private function presentRow(array $row): array
    {
        $product = $row['product'];

        return [
            'reference' => $row['reference'],
            'quantity' => $row['quantity'],
            'name' => $product['name'] ?? null,
            'url' => $product['url'] ?? null,
            'price' => $product ? $this->money($product['price']) : null,
            'total' => $product ? $this->money(round($product['price'] * $row['quantity'], 2)) : null,
            'problem' => match ($row['problem']) {
                OrderProblem::Unknown => $this->trans('We have no product with this code.', [], 'Modules.Businessaccounts.Shop'),
                OrderProblem::TooFew => $this->trans('Only %quantity% left to order.', ['%quantity%' => max(0, (int) ($product['in_stock'] ?? 0))], 'Modules.Businessaccounts.Shop'),
                null => null,
            },
        ];
    }

    private function uploadedList(): ?string
    {
        $file = $_FILES['file'] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > self::LARGEST_FILE_BYTES || !is_uploaded_file($file['tmp_name'])) {
            $this->errors[] = $this->trans('We could not read this file. Send a CSV file of up to 200 KB.', [], 'Modules.Businessaccounts.Shop');

            return '';
        }

        return (string) file_get_contents($file['tmp_name']);
    }

    /** A few real codes of this shop and one mistake, so that the customer sees both answers. */
    private function exampleList(): string
    {
        $rows = array_map(static fn (string $reference): string => $reference . '; ' . random_int(1, 20) * 10, $this->references('RAND()', self::EXAMPLE_ROWS));
        $rows[] = 'XX-000000; 5';

        return implode("\n", $rows);
    }

    /** @return list<string> */
    private function references(string $order, int $limit): array
    {
        $query = (new DbQuery())
            ->select('p.reference')
            ->from('product', 'p')
            ->innerJoin('product_shop', 's', 's.id_product = p.id_product AND s.active = 1 AND s.id_shop = ' . (int) $this->context->shop->id)
            ->where("p.reference != ''")
            ->orderBy($order)
            ->limit($limit);

        return array_column(Db::getInstance()->executeS($query) ?: [], 'reference');
    }

    private function money(float $amount): string
    {
        return $this->context->getCurrentLocale()->formatPrice($amount, $this->context->currency->iso_code);
    }
}

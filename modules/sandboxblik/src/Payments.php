<?php

declare(strict_types=1);

namespace KartonyWisnik\SandboxBlik;

/** Payments of orders. The bank answers some seconds after the order is placed, so each one waits here first. */
final class Payments
{
    public const TABLE = 'sandboxblik_payment';
    private const ORDER_STATE = 'SANDBOXBLIK_WAITING_STATE';

    public static function createTable(): bool
    {
        return \Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_order` INT UNSIGNED NOT NULL,
                `stripe_id` VARCHAR(64) NOT NULL,
                `state` VARCHAR(10) NOT NULL,
                PRIMARY KEY (`id_order`),
                KEY `state` (`state`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    public static function dropTable(): bool
    {
        return \Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    /** @param array<int, string> $names by language */
    public static function createOrderState(string $moduleName, array $names): bool
    {
        if (\Validate::isLoadedObject(new \OrderState(self::waitingOrderState()))) {
            return true;
        }
        $state = new \OrderState();
        $state->name = $names;
        $state->module_name = $moduleName;
        $state->color = '#7d1029';
        $state->unremovable = true;
        $state->logable = false;
        $state->paid = false;

        return $state->add() && \Configuration::updateValue(self::ORDER_STATE, (int) $state->id);
    }

    public static function waitingOrderState(): int
    {
        return (int) \Configuration::get(self::ORDER_STATE);
    }

    public function remember(int $orderId, string $stripeId): void
    {
        \Db::getInstance()->insert(self::TABLE, [
            'id_order' => $orderId,
            'stripe_id' => pSQL($stripeId),
            'state' => PaymentState::Waiting->value,
        ]);
    }

    public function stateOf(int $orderId): ?PaymentState
    {
        $row = $this->row($orderId);

        return $row ? PaymentState::from($row['state']) : null;
    }

    /** Asks the bank about a waiting payment and moves the order on once the answer is there. */
    public function refresh(int $orderId, StripeClient $stripe): ?PaymentState
    {
        $row = $this->row($orderId);
        if (!$row || $row['state'] !== PaymentState::Waiting->value) {
            return $row ? PaymentState::from($row['state']) : null;
        }
        $payment = $stripe->read($row['stripe_id']);
        $order = new \Order($orderId);
        $answer = PaymentState::fromStripe($payment['status']);
        if ($answer === PaymentState::Paid && $payment['amount'] !== StripeClient::inGrosze((float) $order->total_paid)) {
            \PrestaShopLogger::addLog("BLIK: the amount of the payment differs from the order $orderId", 3, null, 'Order', $orderId, true);
            $answer = PaymentState::Failed;
        }
        if ($answer !== PaymentState::Waiting && $this->claim($orderId, $answer)) {
            $this->moveOn($order, $answer, $row['stripe_id']);
        }

        return $answer;
    }

    private function moveOn(\Order $order, PaymentState $answer, string $stripeId): void
    {
        try {
            $order->setCurrentState((int) \Configuration::get($answer === PaymentState::Paid ? 'PS_OS_PAYMENT' : 'PS_OS_ERROR'));
        } catch (\Throwable $problem) {
            // The next question to the bank has to find the payment as it was.
            \Db::getInstance()->update(self::TABLE, ['state' => PaymentState::Waiting->value], 'id_order = ' . (int) $order->id);

            throw $problem;
        }
        /** @var \OrderPayment $payment */
        foreach ($order->getOrderPaymentCollection() as $payment) {
            $payment->transaction_id = $stripeId;
            $payment->update();
        }
    }

    /** @return list<int> orders whose bank has not answered yet */
    public function waiting(): array
    {
        $query = (new \DbQuery())->select('id_order')->from(self::TABLE)->where("state = '" . PaymentState::Waiting->value . "'");

        return array_map(intval(...), array_column(\Db::getInstance()->executeS($query) ?: [], 'id_order'));
    }

    /** Two tabs may ask at the same time. Only the one that changes the row changes the order. */
    private function claim(int $orderId, PaymentState $state): bool
    {
        $db = \Db::getInstance();
        $db->update(self::TABLE, ['state' => $state->value], "id_order = $orderId AND state = '" . PaymentState::Waiting->value . "'");

        return $db->Affected_Rows() === 1;
    }

    /** @return array{stripe_id: string, state: string}|null */
    private function row(int $orderId): ?array
    {
        $query = (new \DbQuery())->select('stripe_id, state')->from(self::TABLE)->where('id_order = ' . $orderId);

        // Without the cache: another request may have changed the row a moment ago.
        return \Db::getInstance()->getRow($query, false) ?: null;
    }
}

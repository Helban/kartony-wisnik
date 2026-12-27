<?php

declare(strict_types=1);

namespace KartonyWisnik\DemoGuard;

/**
 * Deletes everything visitors left more than a day ago. Tables are found by the names of their columns, so the tables of
 * other modules and of later versions of PrestaShop are swept as well.
 */
final class Sweeper
{
    private const HOURS_KEPT = 24;
    private const BATCH = 500;
    /** What belongs to a row, besides the rows that carry its own number. */
    private const PARTS = [
        'id_customer' => ['orders' => 'id_order', 'cart' => 'id_cart', 'address' => 'id_address', 'customer_thread' => 'id_customer_thread', 'guest' => 'id_guest', 'message' => 'id_message'],
        'id_cart' => ['orders' => 'id_order', 'message' => 'id_message'],
        'id_order' => ['order_detail' => 'id_order_detail', 'order_invoice' => 'id_order_invoice', 'order_slip' => 'id_order_slip', 'order_return' => 'id_order_return', 'customer_thread' => 'id_customer_thread', 'message' => 'id_message', 'shipment' => 'id_shipment'],
        'id_customer_thread' => ['customer_message' => 'id_customer_message'],
        'id_guest' => ['connections' => 'id_connections'],
    ];

    private readonly \Db $db;

    /** @var array<string, list<string>> */
    private array $tablesByColumn = [];

    public function __construct()
    {
        $this->db = \Db::getInstance();
        $rows = $this->db->executeS(
            "SELECT TABLE_NAME AS name, COLUMN_NAME AS col FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE '" . pSQL(str_replace('_', '\_', _DB_PREFIX_)) . "%'",
            true,
            false,
        ) ?: [];
        foreach ($rows as $row) {
            $this->tablesByColumn[$row['col']][] = substr($row['name'], strlen(_DB_PREFIX_));
        }
    }

    /** @return array{customers: int, orders: int, carts: int} */
    public function sweep(): array
    {
        $limit = "date_add < '" . date('Y-m-d H:i:s', time() - self::HOURS_KEPT * 3600) . "'";
        $orders = $this->count('orders', $limit);
        $customers = $this->deleteAll('customer', 'id_customer', $limit);
        $this->deleteAll('orders', 'id_order', $limit);
        $carts = $this->deleteAll('cart', 'id_cart', $limit . ' AND ' . str_replace('date_add', 'date_upd', $limit));
        $this->deleteAll('customer_thread', 'id_customer_thread', $limit);
        $this->deleteAll('guest', 'id_guest', 'id_customer = 0 AND id_guest NOT IN (SELECT id_guest FROM `' . _DB_PREFIX_ . 'cart`)');

        return ['customers' => $customers, 'orders' => $orders, 'carts' => $carts];
    }

    public function restock(int $pieces): void
    {
        $this->db->execute('UPDATE `' . _DB_PREFIX_ . "stock_available` SET quantity = $pieces, physical_quantity = $pieces, reserved_quantity = 0");
    }

    private function count(string $table, string $where): int
    {
        return (int) $this->db->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . "$table` WHERE $where", false);
    }

    private function deleteAll(string $table, string $key, string $where): int
    {
        $deleted = 0;
        while ($ids = $this->ids($table, $key, "$where LIMIT " . self::BATCH)) {
            $this->delete($key, $ids);
            $deleted += count($ids);
        }

        return $deleted;
    }

    /** @param list<int> $ids */
    private function delete(string $key, array $ids): void
    {
        $list = implode(', ', $ids);
        foreach (self::PARTS[$key] ?? [] as $table => $partKey) {
            if (!in_array($table, $this->tablesByColumn[$key] ?? [], true)) {
                continue;
            }
            $parts = $this->ids($table, $partKey, "`$key` IN ($list)");
            if ($parts) {
                $this->delete($partKey, $parts);
            }
        }
        if ($key === 'id_order') {
            // Payments know the order only by its reference.
            $this->db->execute('DELETE FROM `' . _DB_PREFIX_ . 'order_payment` WHERE order_reference IN (SELECT reference FROM `' . _DB_PREFIX_ . "orders` WHERE id_order IN ($list))");
        }
        foreach ($this->tablesByColumn[$key] ?? [] as $table) {
            $this->db->execute('DELETE FROM `' . _DB_PREFIX_ . "$table` WHERE `$key` IN ($list)");
        }
    }

    /** @return list<int> */
    private function ids(string $table, string $key, string $where): array
    {
        $rows = $this->db->executeS("SELECT `$key` AS id FROM `" . _DB_PREFIX_ . "$table` WHERE $where", true, false);
        if (!is_array($rows)) {
            throw new \PrestaShopDatabaseException("Cannot read $table: " . $this->db->getMsgError());
        }

        // Zero stands for "nobody's" in many tables, for example in prices for every customer.
        return array_values(array_filter(array_map(intval(...), array_column($rows, 'id'))));
    }
}

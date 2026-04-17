<?php

namespace App\Models;

class Order {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    private function ensureOrderPricingColumns() {
        $columns = [
            'pricePerLiter' => 'DECIMAL(10,3) NOT NULL DEFAULT 0',
            'totalPrice' => 'DECIMAL(10,2) NOT NULL DEFAULT 0'
        ];

        foreach ($columns as $columnName => $definition) {
            $sql = "SELECT COUNT(*) AS cnt
                    FROM information_schema.columns
                    WHERE table_schema = DATABASE()
                      AND table_name = 'orders'
                      AND column_name = :columnName";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':columnName' => $columnName]);
            $exists = (int)$stmt->fetchColumn() > 0;

            if (!$exists) {
                $this->db->exec("ALTER TABLE orders ADD COLUMN {$columnName} {$definition}");
            }
        }
    }

    public function create($gasStationID, $username, $fuelTypeID, $fuelSubTypeID, $quantity) {
        $this->ensureOrderPricingColumns();

        $sql = "SELECT fuelName, fuelPrice FROM pricedata 
                WHERE gasStationID = :stationID AND fuelTypeID = :fuelTypeID AND fuelSubTypeID = :subTypeID";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':stationID' => $gasStationID,
            ':fuelTypeID' => $fuelTypeID,
            ':subTypeID' => $fuelSubTypeID
        ]);
        $price = $stmt->fetch();

        if (!$price) {
            return false;
        }

        $pricePerLiter = $price['fuelPrice'];
        $totalPrice = round($quantity * $pricePerLiter, 2);

        $sql = "INSERT INTO orders (gasStationID, username, fuelTypeID, fuelSubTypeID, fuelName, quantity, pricePerLiter, totalPrice)
                VALUES (:stationID, :username, :fuelTypeID, :subTypeID, :fuelName, :quantity, :pricePerLiter, :totalPrice)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':stationID' => $gasStationID,
            ':username' => $username,
            ':fuelTypeID' => $fuelTypeID,
            ':subTypeID' => $fuelSubTypeID,
            ':fuelName' => $price['fuelName'],
            ':quantity' => $quantity,
            ':pricePerLiter' => $pricePerLiter,
            ':totalPrice' => $totalPrice
        ]);

        return $this->db->lastInsertId();
    }

    public function getByStation($gasStationID) {
        $this->ensureOrderPricingColumns();

        $sql = "SELECT o.*, g.gasStationOwner, g.gasStationAddress, g.fuelCompNormalName
                FROM orders o
                INNER JOIN gasstations g ON o.gasStationID = g.gasStationID
                WHERE o.gasStationID = :stationID
                ORDER BY o.orderDate DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':stationID' => $gasStationID]);
        return $stmt->fetchAll();
    }

    public function getByOwner($username) {
        $this->ensureOrderPricingColumns();

        $sql = "SELECT o.*, g.gasStationOwner, g.gasStationAddress, g.fuelCompNormalName
                FROM orders o
                INNER JOIN gasstations g ON o.gasStationID = g.gasStationID
                WHERE g.username = :username
                ORDER BY o.status ASC, o.orderDate DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':username' => $username]);
        return $stmt->fetchAll();
    }

    /**
     * Get orders placed by a specific consumer.
     */
    public function getByConsumer($username) {
        $this->ensureOrderPricingColumns();

        $sql = "SELECT o.*, g.gasStationOwner, g.gasStationAddress, g.fuelCompNormalName
                FROM orders o
                INNER JOIN gasstations g ON o.gasStationID = g.gasStationID
                WHERE o.username = :username
                ORDER BY o.status ASC, o.orderDate DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':username' => $username]);
        return $stmt->fetchAll();
    }

    /**
     * Get a single order by ID.
     */
    public function getById($orderID) {
        $this->ensureOrderPricingColumns();

        $sql = "SELECT o.*, g.username as ownerUsername, g.gasStationOwner, g.gasStationAddress
                FROM orders o
                INNER JOIN gasstations g ON o.gasStationID = g.gasStationID
                WHERE o.orderID = :orderID";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':orderID' => $orderID]);
        return $stmt->fetch();
    }

    /**
     * Execute an order (mark as executed).
     */
    public function execute($orderID) {
        $sql = "UPDATE orders SET status = 'executed' WHERE orderID = :orderID AND status = 'pending'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':orderID' => $orderID]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Delete an order (only if pending).
     */
    public function delete($orderID) {
        $sql = "DELETE FROM orders WHERE orderID = :orderID AND status = 'pending'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':orderID' => $orderID]);
        return $stmt->rowCount() > 0;
    }
}

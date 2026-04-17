<?php

namespace App\Models;

class Price {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function updatePrice($gasStationID, $fuelTypeID, $fuelSubTypeID, $newPrice) {
        $sql = "UPDATE pricedata 
                SET fuelPrice = :newPrice, dateUpdated = NOW() 
                WHERE gasStationID = :stationID AND fuelTypeID = :fuelTypeID AND fuelSubTypeID = :subTypeID";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':newPrice' => $newPrice,
            ':stationID' => $gasStationID,
            ':fuelTypeID' => $fuelTypeID,
            ':subTypeID' => $fuelSubTypeID
        ]);
        return $stmt->rowCount() > 0;
    }

    public function getPricesByOwner($username): array {
        $sql = "SELECT p.*, g.gasStationID, g.gasStationOwner, g.fuelCompNormalName, g.gasStationAddress
                FROM pricedata p
                INNER JOIN gasstations g ON p.gasStationID = g.gasStationID
                WHERE g.username = :username
                ORDER BY g.gasStationID, p.fuelTypeID, p.isPremium";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':username' => $username]);
        return $stmt->fetchAll();
    }

    public function getFuelTypes(): array {
        $sql = "SELECT DISTINCT fuelTypeID, fuelNormalName 
                FROM pricedata 
                GROUP BY fuelTypeID, fuelNormalName
                ORDER BY fuelTypeID";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

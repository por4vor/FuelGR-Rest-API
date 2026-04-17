<?php

namespace App\Models;

class Station {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getStationsWithFuel($fuelTypeID = null, $minPrice = null, $maxPrice = null) {
        $sql = "SELECT g.gasStationID, g.gasStationLat, g.gasStationLong, 
                       g.fuelCompID, g.fuelCompNormalName, g.gasStationOwner,
                       g.gasStationAddress, g.phone1, g.username,
                       g.municipalityNormalName, g.countyName,
                       p.fuelTypeID, p.fuelSubTypeID, p.fuelNormalName, p.fuelName, 
                       p.fuelPrice, p.dateUpdated, p.isPremium
                FROM gasstations g
                INNER JOIN pricedata p ON g.gasStationID = p.gasStationID
                WHERE 1=1";

        $params = [];

        if ($fuelTypeID !== null) {
            $sql .= " AND p.fuelTypeID = :fuelTypeID";
            $params[':fuelTypeID'] = $fuelTypeID;
        }

        if ($minPrice !== null) {
            $sql .= " AND p.fuelPrice >= :minPrice";
            $params[':minPrice'] = $minPrice;
        }
        if ($maxPrice !== null) {
            $sql .= " AND p.fuelPrice <= :maxPrice";
            $params[':maxPrice'] = $maxPrice;
        }

        $sql .= " ORDER BY p.fuelPrice ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getStats($fuelTypeID = null, $minPrice = null, $maxPrice = null) {
        $sql = "SELECT COUNT(DISTINCT g.gasStationID) as stationCount,
                       ROUND(MIN(p.fuelPrice), 3) as minPrice,
                       ROUND(MAX(p.fuelPrice), 3) as maxPrice,
                       ROUND(AVG(p.fuelPrice), 3) as avgPrice
                FROM gasstations g
                INNER JOIN pricedata p ON g.gasStationID = p.gasStationID
                WHERE 1=1";

        $params = [];
        if ($fuelTypeID !== null) {
            $sql .= " AND p.fuelTypeID = :fuelTypeID";
            $params[':fuelTypeID'] = $fuelTypeID;
        }
        if ($minPrice !== null) {
            $sql .= " AND p.fuelPrice >= :minPrice";
            $params[':minPrice'] = $minPrice;
        }
        if ($maxPrice !== null) {
            $sql .= " AND p.fuelPrice <= :maxPrice";
            $params[':maxPrice'] = $maxPrice;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    public function getPrices($gasStationID) {
        $sql = "SELECT p.fuelTypeID, p.fuelSubTypeID, p.fuelNormalName, 
                       p.fuelName, p.fuelPrice, p.dateUpdated, p.isPremium
                FROM pricedata p
                WHERE p.gasStationID = :gasStationID
                ORDER BY p.fuelTypeID ASC, p.isPremium ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':gasStationID' => $gasStationID]);
        return $stmt->fetchAll();
    }

    public function getStationById($gasStationID) {
        $sql = "SELECT * FROM gasstations WHERE gasStationID = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $gasStationID]);
        return $stmt->fetch();
    }

    /**
     * Get station(s) owned by a specific user.
     */
    public function getStationsByOwner($username) {
        $sql = "SELECT * FROM gasstations WHERE username = :username";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':username' => $username]);
        return $stmt->fetchAll();
    }
}

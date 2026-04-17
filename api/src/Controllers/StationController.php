<?php

namespace App\Controllers;

use App\Models\Station;
use App\Models\Price;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class StationController {

    public function getStations(Request $request, Response $response) {
        $params = $request->getQueryParams();
        $fuelTypeParam = isset($params['fuelType']) ? trim((string)$params['fuelType']) : '';
        $fuelTypeID = null;
        if ($fuelTypeParam !== '' && strtolower($fuelTypeParam) !== 'all') {
            $parsedFuelType = (int)$fuelTypeParam;
            $fuelTypeID = $parsedFuelType > 0 ? $parsedFuelType : null;
        }
        $minPrice = (isset($params['minPrice']) && $params['minPrice'] !== '') ? (float)$params['minPrice'] : null;
        $maxPrice = (isset($params['maxPrice']) && $params['maxPrice'] !== '') ? (float)$params['maxPrice'] : null;

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            $temp = $minPrice;
            $minPrice = $maxPrice;
            $maxPrice = $temp;
        }

        $stationModel = new Station();
        $stations = $stationModel->getStationsWithFuel($fuelTypeID, $minPrice, $maxPrice);

        $response->getBody()->write(json_encode([
            'status' => 'success',
            'data' => $stations
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }

    public function getStats(Request $request, Response $response) {
        $params = $request->getQueryParams();
        $fuelTypeParam = isset($params['fuelType']) ? trim((string)$params['fuelType']) : '';
        $fuelTypeID = null;
        if ($fuelTypeParam !== '' && strtolower($fuelTypeParam) !== 'all') {
            $parsedFuelType = (int)$fuelTypeParam;
            $fuelTypeID = $parsedFuelType > 0 ? $parsedFuelType : null;
        }
        $minPrice = (isset($params['minPrice']) && $params['minPrice'] !== '') ? (float)$params['minPrice'] : null;
        $maxPrice = (isset($params['maxPrice']) && $params['maxPrice'] !== '') ? (float)$params['maxPrice'] : null;

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            $temp = $minPrice;
            $minPrice = $maxPrice;
            $maxPrice = $temp;
        }

        $stationModel = new Station();
        $stats = $stationModel->getStats($fuelTypeID, $minPrice, $maxPrice);

        $response->getBody()->write(json_encode([
            'status' => 'success',
            'data' => $stats
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }

    public function getPrices(Request $request, Response $response, array $args) {
        $gasStationID = (int)$args['id'];

        $stationModel = new Station();
        $station = $stationModel->getStationById($gasStationID);

        if (!$station) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Το πρατήριο δεν βρέθηκε'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(404);
        }

        $prices = $stationModel->getPrices($gasStationID);

        $response->getBody()->write(json_encode([
            'status' => 'success',
            'data' => [
                'station' => $station,
                'prices' => $prices
            ]
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }

    public function getFuelTypes(Request $request, Response $response) {
        $priceModel = new Price();
        $types = $priceModel->getFuelTypes();

        $response->getBody()->write(json_encode([
            'status' => 'success',
            'data' => $types
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}

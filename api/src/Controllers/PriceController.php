<?php

namespace App\Controllers;

use App\Auth\JwtService;
use App\Models\Price;
use App\Models\Station;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class PriceController {

    public function update(Request $request, Response $response) {
        $user = JwtService::getUserFromRequest($request);
        if (!$user) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Απαιτείται σύνδεση'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(401);
        }

        if (!$user['isOwner']) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Μόνο οι ιδιοκτήτες πρατηρίων μπορούν να ενημερώνουν τιμές'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(403);
        }

        $body = json_decode($request->getBody()->getContents(), true);

        if (!$body || !isset($body['gasStationID']) || !isset($body['fuelTypeID']) 
            || !isset($body['fuelSubTypeID']) || !isset($body['newPrice'])) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Λείπουν υποχρεωτικά πεδία: gasStationID, fuelTypeID, fuelSubTypeID, newPrice'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(400);
        }

        $stationModel = new Station();
        $station = $stationModel->getStationById((int)$body['gasStationID']);

        if (!$station || $station['username'] !== $user['username']) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Το πρατήριο δεν βρέθηκε ή δεν σας ανήκει'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(403);
        }

        $newPrice = (float)$body['newPrice'];
        if ($newPrice <= 0) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Η τιμή πρέπει να είναι μεγαλύτερη από 0'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(400);
        }

        $priceModel = new Price();
        $success = $priceModel->updatePrice(
            (int)$body['gasStationID'],
            (int)$body['fuelTypeID'],
            (int)$body['fuelSubTypeID'],
            $newPrice
        );

        if (!$success) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Το προϊόν καυσίμου δεν βρέθηκε'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(404);
        }

        $response->getBody()->write(json_encode([
            'status' => 'success',
            'message' => 'Η τιμή ενημερώθηκε επιτυχώς'
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }

    public function getMyPrices(Request $request, Response $response) {
        $user = JwtService::getUserFromRequest($request);
        if (!$user) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Απαιτείται σύνδεση'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(401);
        }

        if (!$user['isOwner']) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Μόνο οι ιδιοκτήτες πρατηρίων έχουν πρόσβαση στις ρυθμίσεις τιμών'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(403);
        }

        $priceModel = new Price();
        $prices = $priceModel->getPricesByOwner($user['username']);

        $response->getBody()->write(json_encode([
            'status' => 'success',
            'data' => $prices
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}

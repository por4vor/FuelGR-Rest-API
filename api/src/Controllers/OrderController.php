<?php

namespace App\Controllers;

use App\Auth\JwtService;
use App\Models\Order;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class OrderController {

    private function requireAuth(Request $request, Response $response, &$user) {
        $user = JwtService::getUserFromRequest($request);
        if (!$user) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Απαιτείται σύνδεση'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(401);
        }
        return null;
    }

    public function create(Request $request, Response $response) {
        $authError = $this->requireAuth($request, $response, $user);
        if ($authError) return $authError;

        if ($user['isOwner']) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Οι ιδιοκτήτες πρατηρίων δεν μπορούν να δημιουργούν παραγγελίες ως καταναλωτές'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(403);
        }

        $body = json_decode($request->getBody()->getContents(), true);

        if (!$body || !isset($body['gasStationID']) || !isset($body['fuelTypeID']) 
            || !isset($body['fuelSubTypeID']) || !isset($body['quantity'])) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Λείπουν υποχρεωτικά πεδία: gasStationID, fuelTypeID, fuelSubTypeID, quantity'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(400);
        }

        $quantity = (float)$body['quantity'];
        if ($quantity <= 0) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Η ποσότητα πρέπει να είναι μεγαλύτερη από 0'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(400);
        }

        $orderModel = new Order();
        $orderID = $orderModel->create(
            (int)$body['gasStationID'],
            $user['username'],
            (int)$body['fuelTypeID'],
            (int)$body['fuelSubTypeID'],
            $quantity
        );

        if (!$orderID) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Αποτυχία δημιουργίας παραγγελίας. Το προϊόν καυσίμου δεν βρέθηκε.'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(400);
        }

        $response->getBody()->write(json_encode([
            'status' => 'success',
            'data' => ['orderID' => $orderID]
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(201);
    }

    public function getOrders(Request $request, Response $response) {
        $authError = $this->requireAuth($request, $response, $user);
        if ($authError) return $authError;

        $orderModel = new Order();

        $orders = $user['isOwner']
            ? $orderModel->getByOwner($user['username'])
            : $orderModel->getByConsumer($user['username']);

        // Separate into pending and executed
        $pending = [];
        $executed = [];
        foreach ($orders as $order) {
            if ($order['status'] === 'pending') {
                $pending[] = $order;
            } else {
                $executed[] = $order;
            }
        }

        $response->getBody()->write(json_encode([
            'status' => 'success',
            'data' => [
                'pending' => $pending,
                'executed' => $executed
            ]
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }

    public function execute(Request $request, Response $response, array $args) {
        $authError = $this->requireAuth($request, $response, $user);
        if ($authError) return $authError;

        if (!$user['isOwner']) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Μόνο οι ιδιοκτήτες πρατηρίων μπορούν να εκτελέσουν παραγγελίες'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(403);
        }

        $orderID = (int)$args['id'];
        $orderModel = new Order();

        $order = $orderModel->getById($orderID);
        if (!$order || $order['ownerUsername'] !== $user['username']) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Η παραγγελία δεν βρέθηκε ή δεν έχετε δικαίωμα πρόσβασης'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(404);
        }

        $success = $orderModel->execute($orderID);

        if (!$success) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Η παραγγελία δεν ήταν δυνατό να εκτελεστεί (ίσως έχει ήδη εκτελεστεί)'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(400);
        }

        $response->getBody()->write(json_encode([
            'status' => 'success',
            'message' => 'Η παραγγελία εκτελέστηκε επιτυχώς'
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }

    public function delete(Request $request, Response $response, array $args) {
        $authError = $this->requireAuth($request, $response, $user);
        if ($authError) return $authError;

        $orderID = (int)$args['id'];
        $orderModel = new Order();

        $order = $orderModel->getById($orderID);
        if (!$order) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Η παραγγελία δεν βρέθηκε'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(404);
        }

        $isOrderOwner = $order['ownerUsername'] === $user['username'];
        $isOrderConsumer = $order['username'] === $user['username'];

        if (!$isOrderOwner && !$isOrderConsumer) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Δεν έχετε δικαίωμα διαγραφής αυτής της παραγγελίας'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(403);
        }

        if ($order['status'] === 'executed') {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Δεν μπορείτε να διαγράψετε εκτελεσμένη παραγγελία'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(400);
        }

        $success = $orderModel->delete($orderID);

        if (!$success) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Η παραγγελία δεν ήταν δυνατό να διαγραφεί (ίσως διαγράφηκε ή εκτελέστηκε ήδη)'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(409);
        }

        $response->getBody()->write(json_encode([
            'status' => 'success',
            'message' => 'Η παραγγελία διαγράφηκε επιτυχώς'
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}

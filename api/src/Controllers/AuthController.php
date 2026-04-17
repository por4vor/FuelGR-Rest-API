<?php

namespace App\Controllers;

use App\Auth\JwtService;
use App\Models\User;
use App\Models\Station;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController {

    public function login(Request $request, Response $response) {
        $body = json_decode($request->getBody()->getContents(), true);

        if (!$body || !isset($body['username']) || !isset($body['password'])) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Απαιτούνται όνομα χρήστη και κωδικός'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(400);
        }

        $userModel = new User();
        $user = $userModel->authenticate($body['username'], $body['password']);

        if (!$user) {
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Μη έγκυρα στοιχεία σύνδεσης'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus(401);
        }

        $isOwner = $userModel->isOwner($user['username']);
        $stations = [];
        if ($isOwner) {
            $stationModel = new Station();
            $stations = $stationModel->getStationsByOwner($user['username']);
        }

        $userData = [
            'username' => $user['username'],
            'email' => $user['email'],
            'isOwner' => $isOwner
        ];
        
        $token = JwtService::createToken($userData);

        $response->getBody()->write(json_encode([
            'status' => 'success',
            'data' => [
                'username' => $user['username'],
                'email' => $user['email'],
                'isOwner' => $isOwner,
                'stations' => $stations
            ],
            'token' => $token
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }

    public function logout(Request $request, Response $response) {
        $response->getBody()->write(json_encode([
            'status' => 'success',
            'message' => 'Η αποσύνδεση ολοκληρώθηκε επιτυχώς'
        ], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }

    public function getSession(Request $request, Response $response) {
        $user = JwtService::getUserFromRequest($request);
        
        if ($user) {
            $isOwner = $user['isOwner'];
            $stations = [];
            if ($isOwner) {
                $stationModel = new Station();
                $stations = $stationModel->getStationsByOwner($user['username']);
            }
            $response->getBody()->write(json_encode([
                'status' => 'success',
                'data' => [
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'isOwner' => $isOwner,
                    'stations' => $stations
                ]
            ], JSON_UNESCAPED_UNICODE));
        } else {
            $response->getBody()->write(json_encode([
                'status' => 'success',
                'data' => null
            ], JSON_UNESCAPED_UNICODE));
        }

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}

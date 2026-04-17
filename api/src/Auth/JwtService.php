<?php

namespace App\Auth;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ServerRequestInterface as Request;

class JwtService {

    private const DEFAULT_SECRET = 'fuel-gr-api-super-secret-key-site-sto-telos';
    private const DEFAULT_EXPIRATION_SECONDS = 86400; // 24 hours

    public static function createToken(array $user): string {
        $secret = self::getSecret();
        $now = time();
        
        $payload = [
            'sub' => $user['username'],
            'email' => $user['email'],
            'isOwner' => (bool)$user['isOwner'],
            'iat' => $now,
            'exp' => $now + self::getExpirationSeconds()
        ];

        return JWT::encode($payload, $secret, 'HS256');
    }

    public static function getUserFromRequest(Request $request): ?array {
        $token = self::extractBearerToken($request);
        
        if (!$token) {
            return null;
        }

        try {
            $decoded = JWT::decode($token, new Key(self::getSecret(), 'HS256'));
            
            if (!isset($decoded->sub) || !isset($decoded->email) || !isset($decoded->isOwner)) {
                return null;
            }

            return [
                'username' => (string)$decoded->sub,
                'email' => (string)$decoded->email,
                'isOwner' => (bool)$decoded->isOwner
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function extractBearerToken(Request $request): ?string {
        $header = $request->getHeaderLine('Authorization');
        
        if (!$header) {
            return null;
        }

        if (preg_match('/^Bearer\s+(.+)$/i', $header, $matches) !== 1) {
            return null;
        }

        $token = trim($matches[1]);
        return $token === '' ? null : $token;
    }

    private static function getSecret(): string {
        $secret = getenv('JWT_SECRET');
        return ($secret === false || trim($secret) === '') ? self::DEFAULT_SECRET : $secret;
    }

    private static function getExpirationSeconds(): int {
        $configured = getenv('JWT_EXP_SECONDS');
        if ($configured === false || trim($configured) === '') {
            return self::DEFAULT_EXPIRATION_SECONDS;
        }

        $value = (int)$configured;
        return $value > 0 ? $value : self::DEFAULT_EXPIRATION_SECONDS;
    }
}

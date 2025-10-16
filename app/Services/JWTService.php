<?php

namespace App\Services;

use Firebase\JWT\JWT;

class JWTService{

    private string $secretKey;
    private string $refreshSecretKey;
    private string $algorithm = 'HS256';

    public function __construct()
    {
        $this->secretKey = config('app.key');
        $this->refreshSecretKey = config('app.key') . '_refresh';
    }

    /* Generar access_token */
    public function generateAccessToken(array $payload, int $expiresIn = 3600): string{
        $issuedAt = time();
        $expire = $issuedAt + $expiresIn;

        $tokenPayload = array_merge($payload, [
            'iat'=> $issuedAt,
            'exp'=> $expire,
            'type'=> 'access_token'
        ]);
        
        return JWT::encode($tokenPayload, $this->secretKey, $this->algorithm);
    }

    /* Generar Refresh toke */
    public function generateRefreshToken(array $payload, int $expiresIn=604800): string{
        $issuedAt = time();
        $expire = $issuedAt + $expiresIn; // El token expira en 7 dias

        $tokenPayload = array_merge($payload, [
            'iat'=> $issuedAt,
            'exp'=> $expire,
            'type'=> 'refresh_token'
        ]);

        return JWT::encode($tokenPayload, $this->secretKey, $this->algorithm);
    }

    /* Generate ambos tipos de token */
    public function generateTokenPair(array $payload): array{
        return [
            'access_token' => $this->generateAccessToken($payload),
            'refresh_token' => $this->generateRefreshToken($payload),
        ];
    }
}
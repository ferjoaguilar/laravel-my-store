<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Exception;
use Firebase\JWT\Key;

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
    public function generateAccessToken(array $payload, int $expiresIn = 300): string{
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

    public function decodeAccessToken(string $token){
        try{
            return JWT::decode($token, new Key($this->secretKey, $this->algorithm));
        }
        catch(Exception $e){
            throw new Exception('Invalid or expired access token '. $e->getMessage());
        }
    }

    public function decodeRefreshToken(string $token){
        try{
            return JWT::decode($token, new Key($this->refreshSecretKey, $this->algorithm));
        }
        catch(Exception $e){
            throw new Exception('Invalid or expired refresh token '. $e->getMessage());
        }
    }
}
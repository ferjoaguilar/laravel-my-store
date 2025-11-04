<?php

namespace App\Http\Middleware;

use App\Services\JWTService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JWTAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */


    protected $jwtService;

    public function __construct(JWTService $jwtService)
    {
        $this->jwtService = $jwtService;
    }


     
    public function handle(Request $request, Closure $next): Response
    {
        // Obteener el token del header authorization
        $authHeader = $request->header('Authorization');

        if(!$authHeader || !str_starts_with($authHeader, 'Bearer ')){
            return response()->json([
                'status' => 'not_authenticated',
                'message' => 'Missing or invalid Authorization header'
            ], 401);
        }

        // Extraer el token (Remover Bearer del inicio)
        $token = substr($authHeader, strlen('Bearer '));

        try{
            // Decodificar y validar el access token
            $decoded = $this->jwtService->decodeAccessToken($token);

            // Verificar que se aun token de access
            if($decoded->type !== 'access_token'){
                return response()->json([
                    'status' => 'unauthorized',
                    'message' => 'Invalida token type'
                ], 401);
            }

            // AGREGAR LOS DATOS DEL USUARIO AL REQUEST
            $request->merge([
                'auth_user_id' => $decoded->user_id,
                'auth_email' => $decoded->email,
                'auth_role' => $decoded->role
            ]);
            

            return $next($request);
        }
        catch(\Exception $e){
            return response()->json([
                'status' => 'unauthorized',
                'message' => 'Invalid or expired token' . $e->getMessage()
            ], 401);
        }

    }
}

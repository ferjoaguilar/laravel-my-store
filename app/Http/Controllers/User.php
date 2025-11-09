<?php

namespace App\Http\Controllers;

use App\Models\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\User as UserModel;
use Illuminate\Support\Facades\Hash;
use App\Services\JWTService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\WebHookService;

class User extends Controller
{

    private function getGeolocation($ipAddress){
        try{
           $response = Http::timeout(5)->get("https://api.ipquery.io/{$ipAddress}");

           if($response->successful()){
            $data = $response->json();
            return [
                'country' => $data['location']['country'] ?? null,
                'city' => $data['location']['city'] ?? null,
                'latitude' => $data['location']['latitude'] ?? null,
                'longitude' => $data['location']['longitude'] ?? null
            ];
           }
        }
        catch(\Exception $e){
            Log::warning('Error al obtener la geolocalizacion: ' . $e->getMessage());
        }

        /* return [
            'country' => null,
            'city' => null,
            'latitude' => null,
            'longitude' => null
        ]; */
    }
    
    public function register(Request $request){
        // Validar los datos de entrada
        $validator = Validator::make($request->all(),[
            'name' => 'required|string|max:100|min:3',
            'lastname' => 'required|string|max:100|min:3',
            'email' => 'required|email|max:100|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role'=>'sometimes|in:manager,user'
        ]);

        if ($validator->fails()){
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()
            ], 422);
        }

        try{
            $user = UserModel::create([
                'name' => $request->name,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $request->role ?? 'user',
                'is_active' => true,
                'login_attempts' => 0,
            ]);

            // ENVIAR WEBHOOK
            $webHookService = new WebHookService();
            $webHookService->sendWelcomeEmail([
                'type' => 'welcome_new_user',
                'user' => [
                    'name' => $request->name,
                    'lastname' => $request->lastname,
                    'email' => $request->email
                ]
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'User created successfully',
                'data' => $user
            ], 201);

        } catch (\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function login(Request $request, JWTService $jwtService){

        // VALIDAR DATOS DE ENTRADA
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email|max:100',
            'password' => 'required|string|min:8',
            'ip_public' => 'required|ip'
        ]);


        if ($validator->fails()){
            return response()->json([
                'status' => 'validation_error',
                'errors' => $validator->errors()
            ], 422);
        }

        try{
            // Buscar al usuario por Email
            $user = UserModel::where('email', $request->email)->first();

            if (!$user){
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'Invalid credentials'
                ],401);
            }

            // Verificar si el usuario esta activo
            if(!$user->is_active){
                return response()->json([
                    'status' => 'user_not_active',
                    'message' => 'Account is inactive. Please contact support.'
                ], 401);
            }

            // Verificar si la cuenta esta bloquedada por intentos fallidos
            if($user->login_attempts >= 5){
                return response()->json([
                    'status' => 'account_locked',
                    'message' => 'Account locked due to multiple failed login attempts. Please try again later.'
                ], 401);
            }

            // Verificar la contraseña
            if (!Hash::check($request->password, $user->password)){
                $user->increment('login_attempts');
                return response()->json([
                    'status' => 'invalid_credentials',
                    'message' => 'Invalid credentials',
                    /* 'attempts_remaining' => max(0, 5 - $user->login_attempts) */
                ], 401);
            }

            // RESETAR INTENTOS DE INICIO DE SESION
            $user->login_attempts = 0;
            $user->last_login = now();
            $user->save();

            /* REGISTRAR SESSION CON LOCALIZACION */
            $ipAddress = $request->ip_public;

            $geoData = $this->getGeolocation($ipAddress);

            // REGISTRAR EN LA BASE DE DATOS (TABLA SESSIONS)
            Session::create([
                'user_id' => $user->id,
                'ip_address' => $ipAddress,
                'country' => $geoData['country'],
                'city' => $geoData['city'],
                'latitude' => $geoData['latitude'],
                'longitude' => $geoData['longitude']
            ]);
            

            // GENERAR TOKENS JWT
            $tokenPayload = [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role
            ];
            
            $tokens = $jwtService->generateTokenPair($tokenPayload);

            // ENVIAR WEBHOOK
            $webHookService = new WebHookService();
            $webHookService->sendLoginSession([
                'user' => [
                    'name' => $user->name,
                    'lastname' => $user->lastname,
                    'email' => $user->email
                ],
                'geolocation' => [
                    'country' => $geoData['country'] ?? 'Unknown',
                    'city' => $geoData['city'] ?? 'Unknown'
                ]
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Login successful',
                'data' => $tokens
            ], 200);


        }catch(\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getUserById(Request $request, $id){
        try{
            // Buscar el usuario por ID
            $user = UserModel::with('sessions')->find($id);

            // Verificamos si existe el usuario
            if(!$user){
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'User not found'
                ], 404);
            }

            // Retornar la informacion del usuario
            return response()->json([
                'status' => 'success',
                'data' => [
                    'user' => $user,
                    'name' => $user->name,
                    'lastname' => $user->lastname,
                    'email' => $user->email,
                    'role' => $user->role,
                    'is_active' => $user->is_active,
                    'login_attempts' => $user->login_attempts,
                    'last_login' => $user->last_login,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                    'sessions' => $user->sessions->map(function ($session){
                        return [
                            'id' => $session->id,
                            'ip_address' => $session->ip_address,
                            'country' => $session->country,
                            'city' => $session->city,
                            'latitude' => $session->latitude,
                            'longitude' => $session->longitude,
                           /*  'created_at' => $session->created_at,
                            'updated_at' => $session->updated_at */
                        ];
                    })
                ]
            ], 200);
        }
        catch(\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function refreshToken(Request $request, JWTService $jwtService){
        // Validar que exista el refresh token
        $validator = Validator::make($request->all(), [
            'refresh_token' => 'required|string'
        ]);

        if ($validator->fails()){
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()
            ],422);
        }

        try{
            // Decodificar el refresh token
            $decoded = $jwtService->decodeRefreshToken($request->refresh_token);

            // Verifica que sea un refresh token
            if($decoded->type !== 'refresh_token'){
                return response()->json([
                    'status' => 'invalid_token',
                    'message' => 'Invalid token type'
                ], 401);
            }

            // Verificar que el usuario exista y que este activo
            $user = UserModel::find($decoded->user_id);

            if (!$user || !$user->is_active){
                return response()->json([
                    'status' => 'user_not_active',
                    'message' => 'Account is inactive. Please contact support.'
                ], 401);
            }

            // Generar nuevos tokens
            $tokenPayload = [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role
            ];

            // Generar un nuevo access_token
            $accessToken = $jwtService->generateAccessToken($tokenPayload);

            return response()->json([
                'status' => 'success',
                'message' => 'Refresh token successful',
                'access_token' => $accessToken
            ], 200);
        }
        catch(\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function validateAccessToken(Request $request, JWTService $jwtService){
        // Validar que exista el access token
        $validator = Validator::make($request->all(), [
            'access_token' => 'required|string'
        ]);

        if ($validator->fails()){
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()
            ],422);
        }

        try{
             // Decodificar el refresh token
            $decoded = $jwtService->decodeAccessToken($request->access_token);

            // Verifica que sea un refresh token
            if($decoded->type !== 'access_token'){
                return response()->json([
                    'status' => 'invalid_token',
                    'message' => 'Invalid token type'
                ], 401);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Access token is valid',
                'data' => $decoded
            ],200);
        }
        catch(\Exception $e){
            return response()->json([
                'status' => 'access_token_invalid',
                'message' => 'Access token is invalid or expired'
            ], 401);
        }
    }
}


<?php

namespace App\Http\Controllers;

use Cloudinary\Cloudinary;
use Exception;
use Illuminate\Http\Request;

use function Pest\Laravel\json;

class ImageController extends Controller
{
    public function upload(Request $request){
        // Validar que se envie una imagen
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg|max:10240' // 10MB
        ]);

        try{
            // Configurar instancia de cloudinary
            $cloudinary = new Cloudinary([
                'cloud' => [
                    'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
                    'api_key' => env('CLOUDINARY_API_KEY'),
                    'api_secret' => env('CLOUDINARY_API_SECRET')
                ]
            ]);

            // Subir la imagen
            $uploadedFile = $request->file('image');
            $result = $cloudinary->uploadApi()->upload($uploadedFile->getRealPath());

            return response()->json([
                'status' => 'success',
                'message' => 'Imagen subida correctamente',
                'data' => $result
            ], 200);
        }
        catch(Exception $e){
            return response()->json([
                'status' => 'error',
                'message' => 'Error al subir la imagen',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

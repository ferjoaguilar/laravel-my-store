<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Product extends Model
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'sku',
        'price',
        'stock',
        'images',
        'is_active'
    ];

    protected $casts = [
        'images' => 'array',
        'price' => 'decimal:2'
    ];

    public function user(){
        return $this->belongsTo(User::class);
    }
}
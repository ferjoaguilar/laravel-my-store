<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Session extends Model
{

    protected $table = 'user_sessions';

    /* PROPIEDADES */
    protected $fillable = [
        'user_id',
        'ip_address',
        'country',
        'city',
        'latitude',
        'longitude'
    ];

    /* Obtener el usuario y sus sessiones */
    /* UN USUARIO TENDRA MUCHAS SESSIONES */
    public function user(): BelongsTo{
        return $this->belongsTo(User::class);
    }
}

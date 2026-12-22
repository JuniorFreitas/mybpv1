<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsuarioWhatsappPreferencia extends Model
{
    protected $table = 'usuario_whatsapp_preferencias';

    protected $fillable = [
        'user_id',
        'modulo',
        'receber',
    ];

    protected $casts = [
        'user_id' => 'int',
        'receber' => 'boolean',
    ];

    /** @return BelongsTo<User, $this> */
    public function User()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

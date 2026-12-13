<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Detalle de un radio (Rabbit) registrado como tecnologia. */
class Radio extends Model
{
    protected $table = 'radios';

    protected $fillable = ['tecnologia_id', 'imei_radio', 'telefono'];

    public function tecnologia(): BelongsTo
    {
        return $this->belongsTo(Tecnologia::class);
    }
}

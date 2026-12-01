<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAddress extends Model
{
    protected $fillable = [
        'type', 'name', 'phone', 'postal_code', 'state', 'city', 'address', 'locality', 'landmark',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

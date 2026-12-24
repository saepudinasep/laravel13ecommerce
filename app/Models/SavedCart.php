<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavedCart extends Model
{
    protected $fillable = ['user_id', 'instance', 'content'];

    protected function casts(): array
    {
        return ['content' => 'array'];
    }
}

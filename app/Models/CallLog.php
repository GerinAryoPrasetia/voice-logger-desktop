<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallLog extends Model
{
    protected $fillable = [
        'called_at',
        'number',
        'name',
        'filename',
        'drive_path',
    ];

    protected $casts = [
        'called_at' => 'datetime',
    ];
}

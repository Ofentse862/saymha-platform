<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Record extends Model
{
    protected $fillable = ['type', 'title', 'status', 'data', 'created_by'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['application_id', 'actor_id', 'event', 'note', 'internal'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'internal' => 'boolean'];
    }
}

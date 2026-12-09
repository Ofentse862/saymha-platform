<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibraryItem extends Model
{
    protected $fillable = ['title', 'authors', 'type', 'doi', 'url', 'is_published'];

    protected function casts(): array
    {
        return ['authors' => 'array', 'is_published' => 'boolean'];
    }

    public function link(): ?string
    {
        return $this->url ?: ($this->doi ? 'https://doi.org/'.$this->doi : null);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = ['slug', 'title', 'summary', 'audience', 'hours', 'fee_cents', 'passing_mark', 'is_active'];

    public function isFree(): bool
    {
        return $this->fee_cents === 0;
    }

    public function fee(): string
    {
        return $this->isFree() ? 'Free' : 'R'.number_format($this->fee_cents / 100, 0, '.', ',');
    }
}

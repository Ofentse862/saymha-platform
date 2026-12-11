<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VolunteerRole extends Model
{
    protected $fillable = ['title', 'department', 'summary', 'requirements', 'commitment', 'mode', 'province', 'status', 'closes_on', 'created_by'];

    protected function casts(): array
    {
        return ['closes_on' => 'date'];
    }

    /** Open, and not past its closing date. Closed roles are never listed publicly. */
    public function scopeListed($q)
    {
        return $q->where('status', 'open')->where(fn ($w) => $w->whereNull('closes_on')->orWhere('closes_on', '>=', now()->toDateString()));
    }

    public function departmentName(): string
    {
        return config('volunteering.departments.'.$this->department.'.name', $this->department);
    }
}

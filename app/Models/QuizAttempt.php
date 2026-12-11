<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    public $timestamps = false;

    protected $fillable = ['enrolment_id', 'score', 'passed', 'answers'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'passed' => 'boolean', 'created_at' => 'datetime'];
    }
}

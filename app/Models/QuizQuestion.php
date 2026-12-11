<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizQuestion extends Model
{
    protected $fillable = ['course_id', 'position', 'prompt', 'options', 'correct', 'explanation', 'is_published'];

    protected function casts(): array
    {
        return ['options' => 'array', 'correct' => 'array', 'is_published' => 'boolean'];
    }

    public function multiple(): bool
    {
        return count($this->correct ?? []) > 1;
    }

    /** A question is answered correctly only when exactly the correct options are chosen. */
    public function isCorrect(array $chosen): bool
    {
        $a = array_map('intval', $chosen);
        $b = array_map('intval', $this->correct ?? []);
        sort($a);
        sort($b);

        return $a === $b && $b !== [];
    }
}

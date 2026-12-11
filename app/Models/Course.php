<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = ['slug', 'code', 'availability', 'objectives', 'syllabus', 'collection', 'level', 'title', 'summary', 'audience', 'hours', 'fee_cents', 'passing_mark', 'is_active', 'max_attempts_per_day'];

    protected function casts(): array
    {
        return ['objectives' => 'array', 'syllabus' => 'array'];
    }

    /** Enrolment opens when the course is marked open or its first lesson has been published. Nobody pays for an unwritten course. */
    public function enrolmentOpen(): bool
    {
        return $this->is_active && ($this->availability === 'open' || $this->hasContent());
    }

    /** Public page for a course: the hand-built page where one exists, otherwise the catalogue page. */
    public function url(): string
    {
        return str_starts_with($this->slug, 'course-') ? '/'.$this->slug : '/courses/'.$this->slug;
    }

    public function lessons(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position')->orderBy('id');
    }

    public function questions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position')->orderBy('id');
    }

    /** True once at least one lesson has been published for self-paced study. */
    public function hasContent(): bool
    {
        return $this->lessons()->where('is_published', true)->exists();
    }

    public function isFree(): bool
    {
        return $this->fee_cents === 0;
    }

    public function fee(): string
    {
        return $this->isFree() ? 'Free' : 'R'.number_format($this->fee_cents / 100, 0, '.', ',');
    }

    /** @var array<string, self>|null Active courses by slug, loaded once per request. */
    protected static ?array $activeCache = null;

    protected static function active(): array
    {
        return static::$activeCache ??= static::where('is_active', true)->get()->keyBy('slug')->all();
    }

    public static function flushActiveCache(): void
    {
        static::$activeCache = null;
    }

    /** Fee text for public pages, read from the database (administrators edit it). */
    public static function feeLabel(string $slug): string
    {
        return (static::active()[$slug] ?? null)?->fee() ?? '';
    }

    public static function feeClass(string $slug): string
    {
        $c = static::active()[$slug] ?? null;

        return $c && $c->isFree() ? ' free' : '';
    }

    public static function feeNote(string $slug): string
    {
        $c = static::active()[$slug] ?? null;

        return $c && $c->isFree() ? 'No fee' : 'One payment';
    }

    /** For example "Free to R650"; empty when no courses are loaded. */
    public static function feeRange(): string
    {
        $fees = collect(static::active())->pluck('fee_cents');
        if ($fees->isEmpty()) {
            return '';
        }
        $max = 'R'.number_format($fees->max() / 100, 0, '.', ',');

        return $fees->min() === 0 ? 'Free to '.$max : 'R'.number_format($fees->min() / 100, 0, '.', ',').' to '.$max;
    }
}

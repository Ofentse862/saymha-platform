<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    public const OPEN = ['draft', 'submitted', 'under_review', 'info_required'];

    protected $fillable = ['user_id', 'kind', 'category', 'status', 'data'];

    protected function casts(): array
    {
        return ['data' => 'array', 'submitted_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ApplicationEvent::class);
    }

    public function log(string $event, ?int $actorId, ?string $note = null, bool $internal = false): void
    {
        $this->events()->create(['event' => $event, 'actor_id' => $actorId, 'note' => $note, 'internal' => $internal]);
    }

    /** Plain-language status. An approved volunteer application is a conditional acceptance. */
    public function statusLabel(): string
    {
        if ($this->kind === 'volunteer' && $this->status === 'approved') {
            return 'Conditionally accepted';
        }

        return ucwords(str_replace('_', ' ', $this->status));
    }

    public function kindLabel(): string
    {
        return ['membership' => 'Membership', 'volunteer' => 'Volunteering', 'research' => 'Research'][$this->kind] ?? ucfirst($this->kind);
    }

    public function isEditableByApplicant(): bool
    {
        return in_array($this->status, ['draft', 'info_required'], true);
    }

    public function missingRequired(): array
    {
        $cfg = config('applications.'.$this->kind.'.sections');
        $missing = [];
        foreach ($cfg as $key => $sec) {
            foreach ($sec['fields'] as $name => $f) {
                if (! empty($f['required']) && empty(($this->data ?? [])[$name])) {
                    $missing[] = $sec['title'].': '.$f['label'];
                }
            }
        }

        return $missing;
    }
}

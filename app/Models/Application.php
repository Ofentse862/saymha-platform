<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    public const OPEN = ['draft', 'submitted', 'under_review', 'info_required'];

    /** Kinds whose approval is an acceptance of a piece of work or a place, not a membership or volunteer relationship. */
    public const SUBMISSIONS = ['research', 'editorial', 'fellowship'];

    public const KINDS = ['membership', 'volunteer', 'research', 'editorial', 'fellowship'];

    public const KIND_LABELS = ['membership' => 'Membership', 'volunteer' => 'Volunteering', 'research' => 'Research', 'editorial' => 'Editorial Office', 'fellowship' => 'Fellowship and cohort'];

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

        if (in_array($this->kind, ['editorial', 'fellowship'], true) && $this->status === 'approved') {
            return 'Accepted';
        }

        return ucwords(str_replace('_', ' ', $this->status));
    }

    /** The published opportunity, cohort or publication call this application was made for, if any. */
    public function target(): ?Record
    {
        $id = ($this->data ?? [])['for'] ?? null;

        return $id ? Record::whereKey($id)->whereIn('type', ['opportunity', 'cohort', 'publication'])->first() : null;
    }

    public function kindLabel(): string
    {
        return self::KIND_LABELS[$this->kind] ?? ucfirst($this->kind);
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

    /** What each status means to the applicant. Only real backend states are described. */
    public function statusMeaning(): string
    {
        return match ($this->status) {
            'draft' => 'You have started this application but not yet submitted it. Nothing is reviewed until you submit.',
            'submitted' => 'SAYMHA has received your application. A reviewer will open it in due course.',
            'under_review' => 'A reviewer is assessing your application. You do not need to do anything.',
            'info_required' => 'The reviewer needs more from you. Read the note below, update your application and submit it again.',
            'approved' => match ($this->kind) {
                'volunteer' => 'You are accepted on conditions. You must complete the compulsory induction and any role training before you start.',
                'membership' => 'Your application is approved. Membership becomes active once the annual fee is paid.',
                default => 'Your submission has been accepted. Any next step is in the note below.',
            },
            'declined' => 'The application was not successful this time. The note below explains the decision where one was given.',
            'withdrawn' => 'You withdrew this application. It is no longer being considered.',
            default => '',
        };
    }
}

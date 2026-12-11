<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ApplicationController extends Controller
{
    private function cfg(string $kind): array
    {
        $c = config('applications.'.$kind);
        abort_unless($c, 404);

        return $c;
    }

    private function own(Application $a, Request $r): Application
    {
        abort_unless($a->user_id === $r->user()->id, 404);

        return $a;
    }

    public function start(Request $r, string $kind)
    {
        $this->cfg($kind);
        $submission = in_array($kind, Application::SUBMISSIONS, true);
        $rel = $kind === 'volunteer' ? 'volunteer' : 'membership';
        if (! $submission && ($kind === 'volunteer' ? $r->user()->involved($rel) : $r->user()->holds($rel))) {
            return redirect('/my-saymha/applications')->with('status', 'You already hold this relationship with SAYMHA.');
        }
        // An application may be made for a published opportunity, cohort or call; the link is kept so reviewers see what it was for.
        $for = null;
        if ($r->filled('for')) {
            $target = \App\Models\Record::where('status', 'published')->whereIn('type', ['opportunity', 'cohort', 'publication'])->find((int) $r->query('for'));
            abort_unless($target, 404);
            $for = $target->id;
        }
        if (! $submission && Application::where('user_id', $r->user()->id)->where('kind', $kind)->where('status', 'declined')->where('decided_at', '>', now()->subDays(30))->exists()
            && ! Application::where('user_id', $r->user()->id)->where('kind', $kind)->whereIn('status', Application::OPEN)->exists()) {
            return redirect('/my-saymha/applications')->with('status', 'A decision was made on your last application recently. You may apply again 30 days after that decision.');
        }
        $app = \Illuminate\Support\Facades\DB::transaction(function () use ($r, $kind, $for, $submission) {
            \App\Models\User::whereKey($r->user()->id)->lockForUpdate()->first();   // two tabs cannot create two drafts
            $open = Application::where('user_id', $r->user()->id)->where('kind', $kind)->whereIn('status', Application::OPEN)->get();
            // Membership and volunteering allow one open application. Editorial and fellowship allow one per call or cohort.
            $app = $submission && $for ? $open->first(fn ($a) => (int) (($a->data ?? [])['for'] ?? 0) === $for) : $open->first();
            if (! $app) {
                $app = Application::create(['user_id' => $r->user()->id, 'kind' => $kind, 'status' => 'draft', 'data' => $for ? ['for' => $for] : []]);
                $app->log('draft_created', $r->user()->id);
            }

            return $app;
        });

        if ($kind === 'volunteer' && $app->status === 'draft' && ($dept = config('volunteering.departments.'.(string) $r->query('department').'.name')) && empty(($app->data ?? [])['interests'])) {
            $app->update(['data' => ['interests' => [$dept]] + ($app->data ?? [])]);
        }

        return $app->isEditableByApplicant() ? redirect("/my-saymha/applications/{$app->id}/edit/1") : redirect("/my-saymha/applications/{$app->id}");
    }

    public function edit(Request $r, Application $application, int $step)
    {
        $a = $this->own($application, $r);
        abort_unless($a->isEditableByApplicant(), 403);
        $cfg = $this->cfg($a->kind);
        $keys = array_keys($cfg['sections']);
        abort_if($step < 1 || $step > count($keys) + 1, 404);

        if ($step === count($keys) + 1) {
            return view('portal.application-review', ['a' => $a, 'cfg' => $cfg, 'missing' => $a->missingRequired(), 'total' => count($keys)]);
        }

        return view('portal.application-step', ['a' => $a, 'cfg' => $cfg, 'step' => $step, 'total' => count($keys), 'key' => $keys[$step - 1], 'sec' => $cfg['sections'][$keys[$step - 1]]]);
    }

    public function save(Request $r, Application $application, int $step)
    {
        $a = $this->own($application, $r);
        abort_unless($a->isEditableByApplicant(), 403);
        $cfg = $this->cfg($a->kind);
        $keys = array_keys($cfg['sections']);
        abort_if($step < 1 || $step > count($keys), 404);
        $sec = $cfg['sections'][$keys[$step - 1]];

        $data = $a->data ?? [];
        $exit = $r->has('save_exit');
        foreach ($sec['fields'] as $name => $f) {
            $type = $f['type'];
            if ($type === 'file') {
                if ($r->hasFile($name)) {
                    $r->validate([$name => ['file', 'mimes:pdf', 'max:5120']]);
                    if (! empty($data[$name]) && str_starts_with((string) $data[$name], 'applications/'.$a->id.'/')) {
                        Storage::disk('local')->delete($data[$name]);
                    }
                    $path = $r->file($name)->storeAs('applications/'.$a->id, Str::random(24).'.pdf', 'local');
                    $data[$name] = $path;
                }
            } elseif ($type === 'checkbox') {
                $data[$name] = $r->boolean($name) ? '1' : '';
            } elseif ($type === 'checkboxes') {
                $allowed = $f['options'];
                $data[$name] = array_values(array_intersect((array) $r->input($name, []), $allowed));
            } elseif ($type === 'select') {
                $v = (string) $r->input($name, '');
                $data[$name] = in_array($v, $f['options'], true) ? $v : '';
            } else {
                $data[$name] = Str::limit(trim((string) $r->input($name, '')), $type === 'textarea' ? 4000 : 255, '');
            }
        }
        // Required checks apply when moving forward, not when saving a draft to return later.
        if (! $exit) {
            $errors = [];
            foreach ($sec['fields'] as $name => $f) {
                if (! empty($f['required']) && empty($data[$name])) {
                    $errors[$name] = 'This is required: '.$f['label'];
                }
            }
            if ($errors) {
                return back()->withInput()->withErrors($errors);
            }
        }
        $a->data = $data;
        if (! empty($data['category'])) {
            $a->category = $data['category'];
        }
        $a->save();

        if ($exit) {
            return redirect('/my-saymha/applications')->with('status', 'Your draft has been saved. You can return to it at any time.');
        }

        return redirect("/my-saymha/applications/{$a->id}/edit/".($step + 1));
    }

    public function submit(Request $r, Application $application)
    {
        $a = $this->own($application, $r);
        abort_unless($a->isEditableByApplicant(), 403);
        if ($a->missingRequired()) {
            return redirect("/my-saymha/applications/{$a->id}/edit/".(count(config('applications.'.$a->kind.'.sections')) + 1));
        }
        $resubmission = $a->status === 'info_required';
        $a->status = 'submitted';
        $a->submitted_at = now();
        $a->reference ??= 'SAY-'.strtoupper(substr($a->kind, 0, 1)).'-'.now()->format('Y').'-'.str_pad((string) $a->id, 5, '0', STR_PAD_LEFT);
        $a->save();
        $a->log($resubmission ? 'resubmitted' : 'submitted', $r->user()->id);

        return redirect("/my-saymha/applications/{$a->id}")->with('status', 'Your application has been submitted. Reference: '.$a->reference);
    }

    public function withdraw(Request $r, Application $application)
    {
        $a = $this->own($application, $r);
        abort_unless(in_array($a->status, ['draft', 'submitted', 'under_review', 'info_required'], true), 403);
        $a->update(['status' => 'withdrawn']);
        $a->log('withdrawn', $r->user()->id);

        return redirect('/my-saymha/applications')->with('status', 'Your application has been withdrawn.');
    }

    public function show(Request $r, Application $application)
    {
        $a = $this->own($application, $r);

        return view('portal.application-show', ['a' => $a, 'cfg' => $this->cfg($a->kind), 'events' => $a->events()->where('internal', false)->orderBy('id')->get()]);
    }

    public function index(Request $r)
    {
        return view('portal.applications', ['apps' => Application::where('user_id', $r->user()->id)->latest()->get()]);
    }
}

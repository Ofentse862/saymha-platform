<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Record;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecordController extends Controller
{
    private function cfg(Request $r, string $type): array
    {
        abort_unless($r->user()->hasRole('super_admin') || $r->user()->hasRole('content_editor'), 404);

        return config('records.'.$type) ?? abort(404);
    }

    public function index(Request $r, string $type)
    {
        $cfg = $this->cfg($r, $type);

        return view('admin.records', ['type' => $type, 'cfg' => $cfg, 'rows' => Record::where('type', $type)->latest()->get()]);
    }

    public function form(Request $r, string $type, ?Record $record = null)
    {
        $cfg = $this->cfg($r, $type);
        abort_if($record && $record->type !== $type, 404);

        return view('admin.record-form', ['type' => $type, 'cfg' => $cfg, 'rec' => $record]);
    }

    public function save(Request $r, string $type, ?Record $record = null)
    {
        $cfg = $this->cfg($r, $type);
        abort_if($record && $record->type !== $type, 404);
        $rules = ['title' => 'required|max:255', 'status' => 'required|in:draft,published,archived'];
        foreach ($cfg['fields'] as $k => $f) {
            $rules['data.'.$k] = match ($f[1]) {
                'number' => 'nullable|integer|min:0|max:1000000000', 'date' => 'nullable|date', 'datetime-local' => 'nullable|date',
                'select' => ['nullable', 'in:'.implode(',', $f[2])], default => 'nullable|string|max:4000',
            };
        }
        $d = $r->validate($rules);
        $payload = ['type' => $type, 'title' => $d['title'], 'status' => $d['status'], 'data' => array_filter($d['data'] ?? [], fn ($v) => $v !== null && $v !== '')];
        $rec = $record ?? new Record(['created_by' => $r->user()->id]);
        $rec->fill($payload)->save();
        DB::table('audit_logs')->insert(['actor_id' => $r->user()->id, 'action' => 'record.'.($record ? 'updated' : 'created'), 'subject_type' => $type, 'subject_id' => $rec->id, 'ip' => $r->ip(), 'created_at' => now()]);

        return redirect("/admin/records/$type")->with('status', 'Saved.');
    }

    /** Public listing: published records only. Nothing is shown that an editor has not published. */
    public static function published(string $type)
    {
        return Record::where('type', $type)->where('status', 'published')->orderBy('title')->get();
    }
}

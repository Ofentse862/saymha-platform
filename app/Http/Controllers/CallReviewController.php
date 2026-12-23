<?php

namespace App\Http\Controllers;

use App\Models\CallEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CallReviewController extends Controller
{
    public function index(Request $r,string $kind)
    {
        abort_unless($r->user()->canReview($kind),403);
        $rows = CallEntry::eligible()->where('kind',$kind)->where('user_id','!=',$r->user()->id)
            ->select(['id','reference','submitted_at'])
            ->selectSub(DB::table('call_reviews')->selectRaw('avg(total)')->whereColumn('entry_id','call_entries.id'),'average')
            ->selectSub(DB::table('call_reviews')->selectRaw('count(*)')->whereColumn('entry_id','call_entries.id'),'reviews')
            ->orderByDesc('average')->orderBy('id')->paginate(30);
        return view('calls.queue',compact('kind','rows'));
    }

    private function access(Request $r,CallEntry $entry): void
    {
        abort_unless($r->user()->canReview($entry->kind) && $entry->user_id != $r->user()->id
            && CallEntry::eligible()->whereKey($entry->id)->exists(),403);
    }

    public function file(Request $r,CallEntry $entry)
    {
        $this->access($r,$entry);
        return Storage::disk('local')->download($entry->document,$entry->reference.'.'.pathinfo($entry->document,PATHINFO_EXTENSION));
    }

    public function show(Request $r,CallEntry $entry)
    {
        $this->access($r,$entry);
        $review = DB::table('call_reviews')->where(['entry_id'=>$entry->id,'reviewer_id'=>$r->user()->id])->first();
        return view('calls.review',compact('entry','review'));
    }

    public function score(Request $r,CallEntry $entry)
    {
        $this->access($r,$entry);
        $criteria = config("calls.$entry->kind.criteria");
        $data = $r->validate(['notes'=>'required|string|max:2000'] + array_fill_keys(array_keys($criteria),'required|integer|between:0,5'));
        $total = 0;
        foreach ($criteria as $key=>$rule) {
            $total += $data[$key]*$rule[1]/5;
        }
        $notes = $data['notes'];
        unset($data['notes']);
        DB::table('call_reviews')->upsert([['entry_id'=>$entry->id,'reviewer_id'=>$r->user()->id,
            'notes'=>$notes,'scores'=>json_encode($data),'total'=>$total,'created_at'=>now(),'updated_at'=>now()]],
            ['entry_id','reviewer_id'],['notes','scores','total','updated_at']);
        return back()->with('status','Review saved. Your score is '.$total.'/100.');
    }
}

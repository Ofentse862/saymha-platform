<?php

namespace App\Http\Controllers;

use App\Models\CallEntry;
use App\Models\Payment;
use App\Services\Paystack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CallController extends Controller
{
    private function entry(Request $request, string $kind)
    {
        return CallEntry::firstOrCreate(['user_id'=>$request->user()->id,'kind'=>$kind],
            ['reference'=>'SA27-'.strtoupper(Str::random(12)), 'answers'=>[]])->refresh();
    }

    public function form(Request $request, string $kind)
    {
        $entry = $this->entry($request,$kind);
        $steps = config("calls.$kind.steps");
        $step = min($entry->step,max(0,$request->integer('step',$entry->step)));
        if ($entry->submitted_at) {
            $step = count($steps);
        }
        return view('calls.form', compact('kind','entry','steps','step'));
    }

    private function validateWord($file): void
    {
        $zip = new \ZipArchive();
        $invalid = fn () => throw ValidationException::withMessages(['document'=>'Upload a standard, unencrypted Word .docx without macros or embedded objects.']);
        if ($zip->open($file->getRealPath()) !== true) {
            $invalid();
        }
        try {
            $size = 0;
            for ($i=0; $i<$zip->numFiles; $i++) {
                $info = $zip->statIndex($i);
                $size += $info['size'];
                if ($size > 40000000 || preg_match('~vbaProject|embeddings/|activeX/|\.\./~i',$info['name'])) {
                    $invalid();
                }
            }
            if (!str_contains((string)$zip->getFromName('[Content_Types].xml'),'wordprocessingml.document.main+xml')
                || !str_contains((string)$zip->getFromName('word/document.xml'),'<w:body')) {
                $invalid();
            }
        } finally {
            $zip->close();
        }
    }

    public function download(Request $request, string $kind)
    {
        $entry = CallEntry::where('kind',$kind)->where('user_id',$request->user()->id)->whereNotNull('document')->firstOrFail();
        return Storage::disk('local')->download($entry->document,$entry->reference.'.'.pathinfo($entry->document,PATHINFO_EXTENSION));
    }

    public function save(Request $request, string $kind)
    {
        $entry = $this->entry($request,$kind);
        $steps = array_values(config("calls.$kind.steps"));
        $step = $request->integer('step',-1);
        $target = "/apply/$kind";
        if ($entry->submitted_at || CallEntry::deadline($kind)->isPast()) {
            return redirect($target);
        }
        abort_unless($step>=0 && $step<=$entry->step,422);
        $final = $step === count($steps);
        $draft = !$final && $request->input('action') === 'draft';
        $fields = $steps[$step] ?? [];
        $rules = [];
        foreach ($fields as $key=>[$label,$type]) {
            $rules[$key] = match ($type) {
                'check' => $draft ? 'sometimes|accepted' : 'accepted',
                'email' => 'string|email|max:190',
                'text' => 'string|max:200',
                'number' => 'integer|between:1200,1800',
                'pdf' => 'file|max:5120|extensions:pdf|mimetypes:application/pdf',
                'docx' => 'file|max:5120|extensions:docx|mimetypes:application/zip,application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                default => ['string','max:6000', function ($attr,$value,$fail) use ($type) {
                    if (is_string($value) && count(preg_split('/\s+/u',$value,-1,PREG_SPLIT_NO_EMPTY))>$type) {
                        $fail("Use at most $type words.");
                    }
                }],
            };
            $rules[$key] = (array) $rules[$key];
            if (count($rules[$key])===1) {
                $rules[$key] = explode('|',$rules[$key][0]);
            }
            array_unshift($rules[$key],$draft || ($key==='document' && $entry->document) ? 'nullable' : 'required');
        }
        if ($final) {
            $rules = ['confirm'=>'accepted'];
            abort_unless($entry->document && Storage::disk('local')->exists($entry->document),422);
            if ($kind==='essay' && !CallEntry::payable()) {
                return back()->withErrors(['confirm'=>'Payment is unavailable. Your draft is safe.']);
            }
        }
        $data = $request->validate($rules);
        if (!empty($data['ref_email']) && strcasecmp($data['ref_email'],$request->user()->email)===0) {
            return back()->withInput()->withErrors(['ref_email'=>'Use your referee’s email address.']);
        }
        $upload = $data['document'] ?? null;
        unset($data['document']);
        if ($upload && $kind==='essay') {
            $this->validateWord($upload);
        }
        $path = $upload?->storeAs('calls/'.$kind,Str::uuid().($kind==='essay'?'.docx':'.pdf'),'local');
        if ($upload && !$path) {
            return back()->withInput()->withErrors(['document'=>'Upload failed. Please select your file again.']);
        }
        $old = null;
        try {
            $saved = DB::transaction(function () use ($request,$entry,$kind,$fields,$step,$data,$final,$draft,$path,&$old) {
                $row = CallEntry::lockForUpdate()->findOrFail($entry->id);
                if ($row->submitted_at || $row->revision != $request->integer('revision',-1) || CallEntry::deadline($kind)->isPast()) {
                    return false;
                }
                if ($path) {
                    $old = $row->document;
                    $row->document = $path;
                }
                $row->answers = array_replace(array_diff_key($row->answers,$fields),$data);
                $row->revision++;
                // Saving an incomplete edit invalidates later review until the steps are complete again.
                $row->step = $draft ? $step : ($final ? $step : $step+1);
                if ($final) {
                    $row->submitted_at = now();
                    $row->answers = $row->answers + ['email'=>$request->user()->email,'edition'=>'2027'];
                    if ($kind==='essay') {
                        $row->payment_id = Payment::create(['purpose'=>'essay','purpose_id'=>$row->id,
                            'user_id'=>$row->user_id,'amount_cents'=>5000,'currency'=>'ZAR','status'=>'pending'])->id;
                    }
                }
                $row->save();
                return true;
            });
        } catch (\Throwable $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw $e;
        }
        if (!$saved) {
            if ($path) Storage::disk('local')->delete($path);
            return redirect($target)->with('status','This form changed or closed. Review the latest saved version.');
        }
        if ($old) Storage::disk('local')->delete($old);
        return redirect($target)->with('status',$draft?'Draft saved. Return here to continue.':'');
    }

    public function checkout(Request $request, Paystack $ps)
    {
        $row = CallEntry::where('user_id',$request->user()->id)->where('kind','essay')->whereNotNull('submitted_at')->firstOrFail();
        abort_unless(CallEntry::payable() && CallEntry::deadline('essay')->isFuture(),403);
        $lock = \Illuminate\Support\Facades\Cache::lock('essay-checkout:'.$row->id,60);
        if (!$lock->get()) return back()->with('status','Checkout is starting. Check your entry in a moment.');
        try {
            $row->refresh();
            $payment = $row->payment;
            if ($payment->status==='failed') {
                $payment->update(['provider_reference'=>null,'status'=>'pending','failure_note'=>null]);
                $row->update(['checkout'=>null]);
            }
            if ($payment->status!=='pending') return redirect('/apply/essay');
            if (!$payment->provider_reference) {
                $url = $ps->initialize($payment,$request->user()->email,url('/payments/callback'));
                abort_unless(str_starts_with($url,'https://checkout.paystack.com/'),502);
                $row->update(['checkout'=>$url]);
            }
            if (!$row->checkout) {
                return back()->with('status','We could not confirm checkout. Contact SAYMHA with your entry reference before trying again.');
            }
            return redirect()->away($row->checkout);
        } catch (\Throwable $e) {
            report($e);
            return back()->with('status','Payment could not be started. Check your status or contact SAYMHA with your reference.');
        } finally {
            $lock->release();
        }
    }

    public function check(Request $request, Paystack $ps)
    {
        $entry = CallEntry::where('user_id',$request->user()->id)->where('kind','essay')->whereNotNull('payment_id')->firstOrFail();
        if (Paystack::enabled() && $entry->payment->status==='pending') {
            try {
                $ps->recheck($entry->payment);
            } catch (\Throwable $e) {
                report($e);
                return back()->with('status','Verification is unavailable. Check again later before paying.');
            }
        }
        return redirect('/apply/essay');
    }
}

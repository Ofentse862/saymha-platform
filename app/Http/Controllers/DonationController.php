<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Setting;
use App\Services\Paystack;
use Illuminate\Http\Request;

class DonationController extends Controller
{
    public function start(Request $r, Paystack $ps)
    {
        $d = $r->validate([
            'amount' => 'nullable|integer', 'other_rands' => 'nullable|integer|min:20|max:100000',
            'payer_name' => 'required|max:150', 'payer_email' => 'required|email|max:190',
        ]);
        $allowed = Setting::get('sponsor.amounts', [5000, 10000, 25000, 50000, 100000]);
        if (! empty($d['other_rands'])) {
            $cents = $d['other_rands'] * 100;
        } elseif (isset($d['amount']) && in_array((int) $d['amount'], $allowed, true)) {
            $cents = (int) $d['amount'];   // only configured amounts are accepted from the form
        } else {
            return back()->withInput()->withErrors(['amount' => 'Please choose an amount.']);
        }
        if (! Paystack::enabled()) {
            return back()->withInput()->with('status', 'Online contributions are not open yet. Thank you for your interest.');
        }
        $p = Payment::create(['purpose' => 'sponsorship', 'amount_cents' => $cents, 'status' => 'pending', 'payer_name' => $d['payer_name'], 'payer_email' => $d['payer_email'], 'user_id' => $r->user()?->id]);

        return redirect()->away($ps->initialize($p, $d['payer_email'], url('/thank-you')));
    }

    public function thanks(Request $r, Paystack $ps)
    {
        if ($r->filled('reference') && Paystack::enabled()) {
            $ps->settle((string) $r->query('reference'));
        }

        return view('thank-you');
    }
}
